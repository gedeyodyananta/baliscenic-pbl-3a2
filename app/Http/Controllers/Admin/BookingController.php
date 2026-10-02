<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['tour', 'dayTour'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
        if ($request->filled('type')) {
            $query->where('booking_type', $request->type);
        }

        $bookings = $query->paginate(20)->withQueryString();

        return view('admin.bookings.index', compact('bookings'));
    }

    public function show(Booking $booking)
    {
        $booking->load(['tour', 'dayTour']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled,completed',
            'payment_status' => 'nullable|in:pending,paid,refunded',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $booking->status = $request->status;
        if ($request->filled('payment_status')) {
            $booking->payment_status = $request->payment_status;
        }
        if ($request->has('admin_notes')) {
            $booking->admin_notes = $request->admin_notes;
        }
        $booking->save();

        return back()->with('success', 'Booking updated successfully.');
    }

    public function export(): StreamedResponse
    {
        $filename = 'avondora-bookings-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Name', 'Email', 'Phone', 'Type', 'Tour', 'Travel Date', 'Guests', 'Status', 'Payment', 'Created']);

            Booking::with(['tour', 'dayTour'])->orderBy('id')->chunk(100, function ($rows) use ($handle) {
                foreach ($rows as $b) {
                    fputcsv($handle, [
                        $b->id,
                        $b->customer_name,
                        $b->customer_email,
                        $b->customer_phone,
                        $b->booking_type,
                        $b->tour?->title ?? $b->dayTour?->title ?? 'Custom',
                        $b->travel_date?->format('Y-m-d') ?? '',
                        $b->guests_count,
                        $b->status,
                        $b->payment_status,
                        $b->created_at->format('Y-m-d H:i'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
