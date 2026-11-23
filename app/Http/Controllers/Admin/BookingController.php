<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['tour', 'dayTour'])->latest();

        // Tab filter
        $tab = $request->input('tab', 'all');
        match ($tab) {
            'awaiting_confirmation' => $query->where('status', 'pending'),
            'awaiting_payment'      => $query->where('payment_status', 'pending')
                                             ->whereNotIn('status', ['cancelled', 'declined', 'expired']),
            'verifying'             => $query->where('payment_status', 'verifying'),
            'confirmed'             => $query->where('status', 'confirmed'),
            'completed'             => $query->where('status', 'completed'),
            default                 => null,
        };

        // Search
        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($sq) use ($q) {
                $sq->where('customer_name', 'like', "%{$q}%")
                   ->orWhere('customer_email', 'like', "%{$q}%")
                   ->orWhere('id', 'like', "%{$q}%");
            });
        }

        // Destination filter (tour title / dayTour title)
        if ($request->filled('destination')) {
            $dest = $request->destination;
            $query->where(function ($sq) use ($dest) {
                $sq->whereHas('tour', fn($t) => $t->where('title', 'like', "%{$dest}%"))
                   ->orWhereHas('dayTour', fn($t) => $t->where('title', 'like', "%{$dest}%"));
            });
        }

        // Date filter
        if ($request->filled('date')) {
            $query->whereDate('travel_date', $request->date);
        }

        $bookings = $query->paginate(5)->withQueryString();

        // Stats
        $totalBookings   = Booking::count();
        $awaitingReview  = Booking::where('status', 'pending')->count();
        $escrowRefund    = Booking::where('payment_status', 'refunded')->count();

        // Tab counts
        $tabCounts = [
            'all'                   => Booking::count(),
            'awaiting_confirmation' => Booking::where('status', 'pending')->count(),
            'awaiting_payment'      => Booking::where('payment_status', 'pending')
                                              ->whereNotIn('status', ['cancelled', 'declined', 'expired'])->count(),
            'verifying'             => Booking::where('payment_status', 'verifying')->count(),
        ];

        // Sidebar badges
        $paymentVerifyCount = Booking::where('payment_status', 'verifying')->count();
        $reviewPendingCount = Review::where('status', 'pending')->count();

        // Selected booking for dossier panel
        $selected = null;
        if ($request->filled('booking')) {
            $selected = Booking::with(['tour', 'dayTour'])->find($request->booking);
        }

        // Destination list for filter dropdown
        $destinations = collect();
        try {
            $destinations = \App\Models\DayTour::select('title')->distinct()->pluck('title')
                ->merge(\App\Models\Tour::select('title')->distinct()->pluck('title'))
                ->sort()->values();
        } catch (\Throwable $e) {
            // graceful fallback if tables missing
        }

        return view('admin.bookings.index', compact(
            'bookings', 'tab', 'tabCounts',
            'totalBookings', 'awaitingReview', 'escrowRefund',
            'paymentVerifyCount', 'reviewPendingCount',
            'selected', 'destinations'
        ));
    }

    public function show(Booking $booking)
    {
        $booking->load(['tour', 'dayTour']);
        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $request->validate([
            'status'         => 'required|in:pending,confirmed,cancelled,completed,declined',
            'payment_status' => 'nullable|in:pending,verifying,paid,refunded',
            'admin_notes'    => 'nullable|string|max:5000',
        ]);

        $booking->status = $request->status;
        if ($request->filled('payment_status')) {
            $booking->payment_status = $request->payment_status;
        }
        if ($request->has('admin_notes')) {
            $booking->admin_notes = $request->admin_notes;
        }
        $booking->save();

        // Redirect back to index with same booking selected in dossier
        return redirect()
            ->route('admin.bookings.index', ['booking' => $booking->id] + request()->only('tab', 'search', 'destination', 'date'))
            ->with('success', 'Booking #' . $booking->id . ' updated.');
    }

    public function export(): StreamedResponse
    {
        $filename = 'bali-scenic-bookings-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Booking Code', 'Name', 'Email', 'Phone', 'Country', 'Tour', 'Visit Date', 'Guests', 'Status', 'Payment', 'Created']);

            Booking::with(['tour', 'dayTour'])->orderBy('id')->chunk(100, function ($rows) use ($handle) {
                foreach ($rows as $b) {
                    fputcsv($handle, [
                        'BS-' . $b->created_at->format('Y') . '-' . str_pad($b->id, 4, '0', STR_PAD_LEFT),
                        $b->customer_name,
                        $b->customer_email,
                        $b->customer_phone,
                        $b->country ?? '',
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
