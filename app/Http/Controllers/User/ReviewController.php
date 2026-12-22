<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use App\Models\SystemFeedback;
use App\Services\Moderation\ReviewAudit;
use App\Services\Moderation\ReviewLifecycle;
use App\Services\Moderation\ReviewModeration;
use App\Services\Moderation\ReviewNotifications;
use App\Support\BaliTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function create(Request $request)
    {
        $booking = null;
        $requestedBooking = null;
        if ($request->filled('booking_code')) {
            $requestedBooking = Booking::where('booking_code', $request->input('booking_code'))
                ->where('user_id', auth()->id())
                ->with(['destination', 'review', 'paymentAttempts', 'payments'])
                ->withExists('systemFeedback')
                ->first();

            if ($requestedBooking?->canReview()) {
                $booking = $requestedBooking;
            }
        }

        $todayInBali = BaliTime::today();
        $reviewableBookings = Booking::where('user_id', auth()->id())
            ->where('status', Booking::STATUS_COMPLETED)
            ->where(function ($query): void {
                $query->where('refund_issued', false)
                    ->orWhereNull('refund_issued');
            })
            ->whereNull('refunded_at')
            ->whereDate('visit_date', '<=', $todayInBali)
            ->where(function ($query): void {
                $query->whereDoesntHave('review')
                    ->orWhereHas('review', fn ($review) => $review->whereNotNull('rejection_reason'));
            })
            ->with(['destination', 'review', 'paymentAttempts', 'payments'])
            ->latest()
            ->get()->filter(fn (Booking $candidate) => $candidate->canReview());

        return view('user.reviews.create', compact('booking', 'requestedBooking', 'reviewableBookings'));
    }

    public function store(Request $request, ReviewModeration $moderation, ReviewLifecycle $lifecycle, ReviewAudit $audit, ReviewNotifications $notifications)
    {
        $request->validate(['booking_id' => 'required|integer']);
        if (is_string($request->input('comment'))) {
            $request->merge(['comment' => str_replace(["\r\n", "\r"], "\n", $request->input('comment'))]);
        }

        $result = DB::transaction(function () use ($request, $moderation, $lifecycle, $audit, $notifications) {
            $booking = Booking::whereKey($request->integer('booking_id'))
                ->where('user_id', auth()->id())
                ->with('review')
                ->lockForUpdate()
                ->firstOrFail();

            if (! $booking->canReview()) {
                return $booking->reviewEligibilityState();
            }

            $feedback = $booking->systemFeedback()->lockForUpdate()->first();
            $updateFeedback = $feedback === null || $request->boolean('update_website_feedback');
            $validated = $request->validate([
                'rating' => 'required|integer|min:1|max:5',
                'comment' => ['required', 'string', 'max:'.Review::COMMENT_LIMIT],
                'update_website_feedback' => 'sometimes|boolean',
                'website_rating' => [Rule::excludeIf(! $updateFeedback), 'required', 'integer', 'between:1,5'],
                'website_comment' => [Rule::excludeIf(! $updateFeedback), 'nullable', 'string', 'max:2000'],
            ], attributes: [
                'comment' => __('app.review_form_comment'),
                'website_rating' => __('review.website_rating'),
                'website_comment' => __('review.website_comment'),
            ]);

            $review = Review::withTrashed()->firstOrNew(['booking_id' => $booking->id]);
            $previous = $review->exists ? ($review->trashed() ? 'removed' : $review->moderationState()) : null;
            $review->fill([
                'booking_id' => $booking->id,
                'destination_id' => $booking->destination_id,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
                'status' => Review::STATUS_PENDING,
                'rejection_reason' => null,
                'unpublished_at' => null,
                'locale' => app()->getLocale(),
            ]);
            $review->deleted_at = null;
            $review->save();

            if ($updateFeedback) {
                $feedback ??= new SystemFeedback(['booking_id' => $booking->id]);
                $feedback->rating = $validated['website_rating'];
                if (array_key_exists('website_comment', $validated)) {
                    $feedback->comment = $validated['website_comment'];
                }
                if (! $feedback->exists || $feedback->isDirty(['rating', 'comment'])) {
                    $feedback->status = 'new';
                    $feedback->save();
                }
            }

            $event = $audit->record($review, $previous === null ? 'review_submitted' : 'review_resubmitted',
                'customer', $booking->user_id, $previous);
            $decision = $moderation->decideAndRecord($review);
            if ($decision['decision'] === 'approve'
                && $lifecycle->approveLocked($review, $booking, 'automatic', version: $decision['rule_version']) === 'approved') {
                return 'approved';
            }
            $notifications->queue($event, $booking, $review, $previous === null ? 'submitted' : 'resubmitted', 'pending_notice');

            return $previous === null ? 'pending' : 'resubmitted';
        }, 3);

        if (! in_array($result, ['approved', 'pending', 'resubmitted'], true)) {
            $message = match ($result) {
                Booking::REVIEW_STATE_UPCOMING => __('app.review_unavailable_until_visit'),
                Booking::REVIEW_STATE_SUBMITTED => __('app.review_already_submitted'),
                default => __('app.review_unavailable_error'),
            };

            return back()->with('error', $message);
        }

        return redirect()->route('profile.bookings')
            ->with('success', match ($result) {
                'approved' => __('review.automatically_approved'),
                'resubmitted' => __('review.resubmitted'),
                default => __('app.review_submitted_success'),
            });
    }
}
