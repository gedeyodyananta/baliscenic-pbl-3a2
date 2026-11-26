<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['user', 'destination'])->latest();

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

        $bookings = $query->paginate(20)->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'statuses' => Booking::allStatuses(),
        ]);
    }

    public function show(Booking $booking)
    {
        $booking->load(['user', 'destination', 'paymentAttempts', 'payments.paymentAccount', 'review.destination']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        if ($request->input('status') === Booking::STATUS_PAID) {
            return back()->with('error', 'Status dibayar hanya dapat ditetapkan oleh notifikasi Midtrans terverifikasi.');
        }

        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', Booking::allStatuses()),
            'reason' => 'nullable|string|max:1000',
            'refund_issued' => 'nullable|boolean',
        ]);

        $booking->status = $validated['status'];
        if (!empty($validated['reason'])) {
            $booking->reason = $validated['reason'];
        }
        if ($booking->status === Booking::STATUS_CANCELLED && $request->boolean('refund_issued')) {
            $booking->refund_issued = true;
            $booking->refunded_at = now();
        }
        $booking->save();

        $messages = [
            Booking::STATUS_COMPLETED => "Pemesanan #{$booking->booking_code} selesai. Terima kasih!",
            Booking::STATUS_CANCELLED => "Pemesanan #{$booking->booking_code} dibatalkan. " . ($booking->reason ?? ''),
            Booking::STATUS_EXPIRED => "Pemesanan #{$booking->booking_code} kedaluwarsa.",
        ];

        if (isset($messages[$booking->status])) {
            UserNotification::send(
                $booking->user_id,
                'Update Pemesanan #' . $booking->booking_code,
                $messages[$booking->status],
                $booking->id
            );
        }

        return back()->with('success', 'Status pemesanan diperbarui.');
    }

    public function export()
    {
        $filename = 'bookings-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['Code', 'Name', 'Email', 'Phone', 'Destination', 'Visit Date', 'Tickets', 'Total', 'Status', 'Created']);

            Booking::with('destination')->orderBy('id')->chunk(100, function ($bookings) use ($handle): void {
                foreach ($bookings as $booking) {
                    fputcsv($handle, [
                        $booking->booking_code,
                        $booking->customer_name,
                        $booking->email,
                        $booking->phone,
                        $booking->destination?->name ?? '-',
                        $booking->visit_date->format('d/m/Y'),
                        $booking->ticket_quantity,
                        number_format($booking->total_amount, 0, ',', '.'),
                        Booking::statusLabel($booking->status),
                        $booking->created_at->format('d/m/Y H:i'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
