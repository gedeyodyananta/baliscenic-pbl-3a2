<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CompleteEligibleBookings;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\UserNotification;
use App\Services\CloseMidtransPayment;
use App\Services\MidtransPaymentStatus;
use App\Services\ReconcileMidtransPayment;
use App\Support\BaliTime;
use App\Support\CsvCell;
use App\Support\CsvExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = $this->filteredBookings($request)
            ->with(['user', 'destination'])
            ->withExists(['paymentAttempts as needs_reconciliation' => fn ($attempts) => $attempts->needsReconciliation()])
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'statuses' => Booking::allStatuses(),
        ]);
    }

    public function show(Booking $booking)
    {
        $relations = ['user', 'destination', 'voucher', 'paymentAttempts.transactions', 'payments.paymentAccount', 'review.destination'];
        $booking->load($relations);

        // Close verified visits after the Bali visit date ends.
        if ($booking->status === Booking::STATUS_PAID) {
            $booking = app(CompleteEligibleBookings::class)->completeIfEligible($booking);
            $booking->load($relations);
        }

        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'status' => 'required|in:'.implode(',', Booking::allStatuses()),
            'reason' => 'nullable|string|max:1000',
            'refund_issued' => 'nullable|boolean',
        ]);

        $result = DB::transaction(function () use ($booking, $validated, $request): array {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($validated['status'] === Booking::STATUS_PAID && $booking->status !== Booking::STATUS_PAID) {
                return ['error' => 'paid'];
            }

            if ($validated['status'] === Booking::STATUS_COMPLETED
                && $booking->status !== Booking::STATUS_COMPLETED
                && ($booking->status !== Booking::STATUS_PAID || ! $booking->hasReviewPaymentEvidence()
                    || $booking->refund_issued || $booking->refunded_at !== null)) {
                return ['error' => 'completed'];
            }

            if (in_array($validated['status'], $booking->allowedAdminStatuses(), true) === false) {
                return ['error' => 'transition'];
            }

            $wasRefundEligible = $booking->isRefundEligible();
            $booking->status = $validated['status'];
            if ($request->exists('reason')) {
                $booking->reason = $validated['reason'] ?: null;
            }
            if ($booking->status === Booking::STATUS_CANCELLED
                && $wasRefundEligible
                && $request->boolean('refund_issued')) {
                if (! $booking->refund_issued) {
                    $booking->refunded_at = now();
                }
                $booking->refund_issued = true;
            }
            $booking->save();

            if ($booking->wasChanged('status') || ($booking->status === Booking::STATUS_CANCELLED
                && $booking->wasChanged(['reason', 'refund_issued']))) {
                match ($booking->status) {
                    Booking::STATUS_EXPIRED => UserNotification::forBooking($booking, 'expired'),
                    Booking::STATUS_CANCELLED => UserNotification::forBooking($booking, 'cancelled_admin', [
                        'details' => $booking->reason ?? '',
                        'refunded' => $booking->refund_issued,
                    ]),
                    default => null,
                };
            }

            if (in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED], true)) {
                $booking->releaseVoucherReservation();
            }

            return ['booking' => $booking];
        });

        if (isset($result['error'])) {
            $message = match ($result['error']) {
                'paid' => 'Status dibayar hanya dapat ditetapkan oleh notifikasi Midtrans terverifikasi.',
                'completed' => 'Pemesanan hanya dapat diselesaikan setelah pembayaran terverifikasi.',
                default => 'Transisi status pemesanan tidak valid.',
            };

            return back()->with('error', $message);
        }

        return back()->with('success', 'Status pemesanan diperbarui.');
    }

    public function verifyAttempt(
        Booking $booking,
        PaymentAttempt $attempt,
        MidtransPaymentStatus $gateway,
        ReconcileMidtransPayment $reconciler,
    ) {
        abort_unless($attempt->booking_id === $booking->id, 404);

        $lock = Cache::lock("midtrans_attempt_reconcile:{$attempt->id}", 30);
        if (! $lock->get()) {
            return back()->with('error', 'Verifikasi pembayaran ini sedang berlangsung. Coba lagi sebentar.');
        }

        try {
            $freshAttempt = PaymentAttempt::findOrFail($attempt->id);
            $transactionId = $freshAttempt->payment_type === 'seabank_va' ? $freshAttempt->transaction_id : null;
            $status = $gateway->fetch($freshAttempt, $transactionId);
            $reconciler->apply($freshAttempt, $status);
            $freshAttempt->refresh();

            Log::info('Admin verified payment attempt with Midtrans.', [
                'admin_user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'payment_attempt_id' => $attempt->id,
                'action' => 'verify',
                'gateway_status' => $status['transaction_status'] ?? 'unknown',
                'attempt_status_before' => $attempt->status,
                'attempt_status_after' => $freshAttempt->status,
                'reconciliation_issue' => $freshAttempt->reconciliation_issue,
            ]);

            if ($freshAttempt->reconciliation_issue !== null || $freshAttempt->transactions()->whereNotNull('reconciliation_issue')->exists()) {
                return back()->with('warning', 'Status Midtrans sudah diperiksa. Pembayaran masih perlu direkonsiliasi. Lihat catatan pada riwayat pembayaran.');
            }

            if ($status['attempt_status'] === 'pending') {
                return back()->with('status', 'Midtrans masih mencatat pembayaran ini sebagai menunggu ('.PaymentAttempt::adminStatusLabel($status['transaction_status'] ?? null).').');
            }

            return back()->with('success', 'Status pembayaran berhasil diperiksa melalui Midtrans: '.PaymentAttempt::adminStatusLabel($freshAttempt->transaction_status ?? $freshAttempt->status).'.');
        } catch (HttpException $exception) {
            Log::warning('Admin verification failed: Midtrans error.', [
                'admin_user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'payment_attempt_id' => $attempt->id,
                'action' => 'verify',
                'http_status' => $exception->getStatusCode(),
                'error' => $exception->getMessage(),
            ]);

            if ($exception->getStatusCode() === 404) {
                return back()->with('error', 'Transaksi tidak ditemukan di Midtrans (404). Pembayaran tetap menunggu verifikasi atau penyelesaian.');
            }

            return back()->with('error', 'Verifikasi Midtrans gagal (HTTP '.$exception->getStatusCode().'). Coba lagi atau periksa pesanan di Dasbor Midtrans.');
        } finally {
            $lock->release();
        }
    }

    public function resolveAttempt(Booking $booking, PaymentAttempt $attempt, CloseMidtransPayment $payments)
    {
        abort_unless($attempt->booking_id === $booking->id, 404);

        $payments->reconcile($attempt, close: $booking->payment_cancel_requested_at !== null
            || $booking->payment_deadline?->lte(now())
            || in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED], true));
        $attempt->refresh();

        Log::info('Admin checked Midtrans payment closure.', [
            'admin_user_id' => auth()->id(),
            'booking_id' => $booking->id,
            'payment_attempt_id' => $attempt->id,
            'closed' => $attempt->closed_at !== null,
            'attempt_status' => $attempt->status,
            'reconciliation_issue' => $attempt->reconciliation_issue,
        ]);

        if ($attempt->closed_at !== null) {
            return back()->with('success', 'Penutupan percobaan pembayaran telah dikonfirmasi.');
        }

        if ($attempt->status === 'paid' && $attempt->reconciliation_issue === null) {
            return back()->with('success', 'Midtrans mengonfirmasi pembayaran telah diterima.');
        }

        return back()->with('error', 'Penutupan pembayaran belum terkonfirmasi. Periksa pesanan di Dasbor Midtrans atau coba lagi.');
    }

    public function export(Request $request)
    {
        $filename = 'pemesanan-'.now()->format('Y-m-d').'.csv';
        $bookings = $this->filteredBookings($request)
            ->with('destination')
            ->orderBy('id');

        return CsvExport::download($filename, function (callable $row) use ($bookings): void {
            $row(['Kode', 'Nama', 'Email', 'Telepon', 'Destinasi', 'Tanggal kunjungan', 'Jumlah tiket', 'Subtotal (Rp)', 'Potongan voucher (Rp)', 'Bagian destinasi (Rp)', 'Komisi Bali Scenic (Rp)', 'Total pembayaran (Rp)', 'Status', 'Tanggal dibuat (WITA)']);

            foreach ($bookings->lazyById(100) as $booking) {
                $row([
                    CsvCell::sanitize($booking->booking_code),
                    CsvCell::sanitize($booking->customer_name),
                    CsvCell::sanitize($booking->email),
                    filled($booking->phone) ? "'".$booking->phone : '',
                    CsvCell::sanitize($booking->destination?->name ?? '-'),
                    $booking->visit_date->toDateString(),
                    $booking->ticket_quantity,
                    (int) round((float) $booking->subtotal_amount),
                    (int) round((float) $booking->discount_amount),
                    (int) round((float) $booking->destination_revenue_amount),
                    (int) round((float) $booking->commission_amount),
                    (int) round((float) $booking->total_amount),
                    CsvCell::sanitize(Booking::statusLabel($booking->status)),
                    $booking->created_at->timezone(BaliTime::TIMEZONE)->format('Y-m-d H:i:s'),
                ]);
            }
        }, ['Cache-Control' => 'private, no-store']);
    }

    private function filteredBookings(Request $request): Builder
    {
        $query = Booking::query()->when($request->boolean('recent'), fn (Builder $query) => $query->recentActivity());

        if ($request->input('status') === 'payment_reconciliation') {
            $query->whereHas('paymentAttempts', fn ($attempts) => $attempts->needsReconciliation());
        } elseif ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
