<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Voucher;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function create(Request $request)
    {
        $booking = null;
        $requestedBooking = null;
        if ($request->filled('booking_code')) {
            $requestedBooking = Booking::where('booking_code', $request->input('booking_code'))
                ->where('user_id', auth()->id())
                ->with(['destination', 'review'])
                ->first();

            if ($requestedBooking?->canReview()) {
                $booking = $requestedBooking;
            }
        }

        $todayInJakarta = CarbonImmutable::now('Asia/Jakarta')->toDateString();
        $reviewableBookings = Booking::where('user_id', auth()->id())
            ->where('status', Booking::STATUS_COMPLETED)
            ->where(function ($query): void {
                $query->where('refund_issued', false)
                    ->orWhereNull('refund_issued');
            })
            ->whereNull('refunded_at')
            ->whereDate('visit_date', '<=', $todayInJakarta)
            ->whereDoesntHave('review')
            ->with('destination')
            ->latest()
            ->get();

        return view('user.reviews.create', compact('booking', 'requestedBooking', 'reviewableBookings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $result = DB::transaction(function () use ($validated) {
            $booking = Booking::whereKey($validated['booking_id'])
                ->where('user_id', auth()->id())
                ->with('review')
                ->lockForUpdate()
                ->firstOrFail();

            if (! $booking->canReview()) {
                return $booking->reviewEligibilityState();
            }

            $review = Review::create([
                'booking_id' => $booking->id,
                'destination_id' => $booking->destination_id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'status' => Review::STATUS_PENDING,
            ]);

            Voucher::create([
                'user_id' => $booking->user_id,
                'review_id' => $review->id,
                'source_booking_id' => $booking->id,
                'code' => Voucher::generateCode(),
                'discount_basis_points' => Voucher::DISCOUNT_BASIS_POINTS,
                'expires_at' => now()->addDays(30),
            ]);

            return Booking::REVIEW_STATE_ELIGIBLE;
        });

        if ($result !== Booking::REVIEW_STATE_ELIGIBLE) {
            $message = match ($result) {
                Booking::REVIEW_STATE_UPCOMING => __('app.review_unavailable_until_visit'),
                Booking::REVIEW_STATE_SUBMITTED => __('app.review_already_submitted'),
                default => __('app.review_unavailable_error'),
            };

            return back()->with('error', $message);
        }

        return redirect()->route('profile.bookings')
            ->with('success', __('app.review_reward_success'));
    }
}
