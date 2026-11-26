<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function create(Request $request)
    {
        $booking = null;
        if ($request->filled('booking_code')) {
            $booking = Booking::where('booking_code', $request->input('booking_code'))
                ->where('user_id', auth()->id())
                ->with('destination')
                ->first();

            if ($booking && ! $booking->canReview()) {
                $booking = null;
            }
        }

        $reviewableBookings = Booking::where('user_id', auth()->id())
            ->whereDoesntHave('review')
            ->where(function ($query): void {
                $query->where('status', Booking::STATUS_COMPLETED)
                    ->orWhere(function ($query): void {
                        $query->where('status', Booking::STATUS_PAID)
                            ->whereDate('visit_date', '<=', now()->toDateString());
                    });
            })
            ->with('destination')
            ->latest()
            ->get();

        return view('user.reviews.create', compact('booking', 'reviewableBookings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $booking = Booking::whereKey($validated['booking_id'])
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if (! $booking->canReview()) {
            return back()->with('error', 'Pemesanan ini tidak dapat diberi ulasan.');
        }

        Review::create([
            'booking_id' => $booking->id,
            'destination_id' => $booking->destination_id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'status' => Review::STATUS_PENDING,
        ]);

        return redirect()->route('profile.bookings')
            ->with('success', 'Ulasan berhasil dikirim. Akan tampil setelah disetujui admin.');
    }
}
