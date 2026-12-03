<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CompleteEligibleBookings;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = $this->filteredBookings($request)
            ->with(['user', 'destination'])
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

        // Auto-complete: if paid and visit_date has arrived, mark as completed.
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
                && in_array($booking->status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED], true) === false) {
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

        $booking = $result['booking'];

        $cancelDetails = trim(($booking->reason ?? '').($booking->refund_issued
            ? ' '.__('app.booking_refund_issued_notif_detail')
            : ''));
        $messages = [
            Booking::STATUS_COMPLETED => __('app.booking_completed_notif_body', ['code' => $booking->booking_code]),
            Booking::STATUS_CANCELLED => trim(
                __('app.booking_cancelled_admin_notif_body', ['code' => $booking->booking_code])
                .' '.$cancelDetails
            ),
            Booking::STATUS_EXPIRED => __('app.booking_expired_notif_body', ['code' => $booking->booking_code]),
        ];

        if (isset($messages[$booking->status])) {
            UserNotification::send(
                $booking->user_id,
                __('app.booking_status_notif_title', ['code' => $booking->booking_code]),
                $messages[$booking->status],
                $booking->id
            );
        }

        return back()->with('success', 'Status pemesanan diperbarui.');
    }

    public function export(Request $request)
    {
        $filename = 'bookings-'.now()->format('Y-m-d').'.csv';
        $bookings = $this->filteredBookings($request)
            ->with('destination')
            ->orderBy('id');

        return response()->streamDownload(function () use ($bookings): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, ['Code', 'Name', 'Email', 'Phone', 'Destination', 'Visit Date', 'Tickets', 'Subtotal', 'Discount', 'Destination Revenue', 'Commission', 'Total', 'Status', 'Created']);

            $bookings->chunk(100, function ($chunk) use ($handle): void {
                foreach ($chunk as $booking) {
                    fputcsv($handle, [
                        $booking->booking_code,
                        $booking->customer_name,
                        $booking->email,
                        $booking->phone,
                        $booking->destination?->name ?? '-',
                        $booking->visit_date->format('d/m/Y'),
                        $booking->ticket_quantity,
                        number_format($booking->subtotal_amount, 0, ',', '.'),
                        number_format($booking->discount_amount, 0, ',', '.'),
                        number_format($booking->destination_revenue_amount, 0, ',', '.'),
                        number_format($booking->commission_amount, 0, ',', '.'),
                        number_format($booking->total_amount, 0, ',', '.'),
                        Booking::statusLabel($booking->status),
                        $booking->created_at->format('d/m/Y H:i'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredBookings(Request $request): Builder
    {
        $query = Booking::query();

        if ($request->filled('status')) {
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
