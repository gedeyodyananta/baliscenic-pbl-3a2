<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CompleteEligibleBookings;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\UserNotification;
use App\Services\MidtransPaymentStatus;
use App\Services\ReconcileMidtransPayment;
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
            ->paginate(20)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'statuses' => Booking::allStatuses(),
        ]);
    }

    public function show(Booking $booking)
    {
        $booking->load(['user', 'destination', 'voucher', 'paymentAttempts', 'payments.paymentAccount', 'review.destination']);

        // Close verified visits after the Bali visit date ends.
        if ($booking->status === Booking::STATUS_PAID) {
            $booking = app(CompleteEligibleBookings::class)->completeIfEligible($booking);
            $booking->load(['user', 'destination', 'voucher', 'paymentAttempts', 'payments.paymentAccount', 'review.destination']);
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
            $status = $gateway->fetch($freshAttempt);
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

            if ($status['attempt_status'] === 'pending') {
                return back()->with('success', 'Midtrans masih mencatat pembayaran ini sebagai menunggu ('.PaymentAttempt::adminStatusLabel($status['transaction_status'] ?? null).').');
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

            return back()->with('error', 'Verifikasi Midtrans gagal (HTTP '.$exception->getStatusCode().'). Status pembayaran tidak berubah.');
        } finally {
            $lock->release();
        }
    }

    public function resolveAttempt(Booking $booking, PaymentAttempt $attempt)
    {
        abort_unless($attempt->booking_id === $booking->id, 404);

        $lock = Cache::lock("midtrans_attempt_reconcile:{$attempt->id}", 30);
        if (! $lock->get()) {
            return back()->with('error', 'Pemeriksaan pembayaran ini sedang berlangsung. Coba lagi sebentar.');
        }

        try {
            $resolution = DB::transaction(function () use ($booking, $attempt): ?array {
                $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                $lockedAttempt = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();

                $eligible = $lockedAttempt->booking_id === $lockedBooking->id
                    && $lockedAttempt->status === 'pending'
                    && $lockedAttempt->snap_token === null
                    && $lockedAttempt->transaction_id === null
                    && ($lockedAttempt->reconciliation_issue !== null
                        || $lockedBooking->status !== Booking::STATUS_AWAITING_PAYMENT
                        || $lockedAttempt->created_at->lt(now()->subHours(24)));

                if (! $eligible) {
                    return null;
                }

                $lockedAttempt->update([
                    'status' => 'failed',
                    'reconciliation_issue' => null,
                ]);

                if ($lockedBooking->isExpired()) {
                    $lockedBooking->update(['status' => Booking::STATUS_EXPIRED]);
                }

                return [
                    'booking_status' => $lockedBooking->status,
                    'voucher_released' => in_array($lockedBooking->status, [Booking::STATUS_EXPIRED, Booking::STATUS_CANCELLED], true)
                        && $lockedBooking->releaseVoucherReservation(),
                ];
            }, 3);

            if ($resolution === null) {
                Log::info('Admin resolve attempt rejected: ineligible.', [
                    'admin_user_id' => auth()->id(),
                    'booking_id' => $booking->id,
                    'payment_attempt_id' => $attempt->id,
                    'action' => 'resolve',
                    'reason' => 'not_eligible',
                    'attempt_status' => $attempt->status,
                    'has_snap_token' => $attempt->snap_token !== null,
                    'has_transaction_id' => $attempt->transaction_id !== null,
                ]);

                return back()->with('error', 'Percobaan pembayaran ini tidak dapat diselesaikan secara manual karena statusnya sudah berubah.');
            }

            Log::info('Admin manually resolved unverified tokenless payment attempt.', [
                'admin_user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'payment_attempt_id' => $attempt->id,
                'action' => 'resolve',
                'reason' => 'manual_operator_decision',
                'attempt_status_before' => 'pending',
                'attempt_status_after' => 'failed',
            ] + $resolution);

            return back()->with('success', 'Percobaan pembayaran ditandai gagal dan reservasi voucher pemesanan yang berakhir telah dilepas.');
        } finally {
            $lock->release();
        }
    }

    public function export(Request $request)
    {
        $filename = 'pemesanan-'.now()->format('Y-m-d').'.csv';
        $bookings = $this->filteredBookings($request)
            ->with('destination')
            ->orderBy('id');

        return response()->streamDownload(function () use ($bookings): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, ['Kode', 'Nama', 'Email', 'Telepon', 'Destinasi', 'Tanggal kunjungan', 'Jumlah tiket', 'Subtotal', 'Potongan', 'Pendapatan destinasi', 'Komisi Bali Scenic', 'Total pembayaran', 'Status', 'Tanggal dibuat'], escape: '');

            $bookings->chunk(100, function ($chunk) use ($handle): void {
                foreach ($chunk as $booking) {
                    fputcsv($handle, [
                        \App\Support\CsvCell::sanitize($booking->booking_code),
                        \App\Support\CsvCell::sanitize($booking->customer_name),
                        \App\Support\CsvCell::sanitize($booking->email),
                        \App\Support\CsvCell::sanitize($booking->phone),
                        \App\Support\CsvCell::sanitize($booking->destination?->name ?? '-'),
                        $booking->visit_date->format('d/m/Y'),
                        $booking->ticket_quantity,
                        number_format($booking->subtotal_amount, 0, ',', '.'),
                        number_format($booking->discount_amount, 0, ',', '.'),
                        number_format($booking->destination_revenue_amount, 0, ',', '.'),
                        number_format($booking->commission_amount, 0, ',', '.'),
                        number_format($booking->total_amount, 0, ',', '.'),
                        \App\Support\CsvCell::sanitize(Booking::statusLabel($booking->status)),
                        $booking->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->format('d/m/Y H:i'),
                    ], escape: '');
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredBookings(Request $request): Builder
    {
        $query = Booking::query();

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
