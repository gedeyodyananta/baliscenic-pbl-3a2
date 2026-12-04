<?php

namespace App\Services\Moderation;

use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\Review;
use App\Models\SystemFeedback;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReviewRewards
{
    public function __construct(private readonly ReviewAudit $audit, private readonly ReviewNotifications $notifications) {}

    public function issueForApproval(Review $review, Booking $booking, string $source, ?int $actor): ?Voucher
    {
        if ($review->is_demo || $booking->is_demo
            || DB::table('review_reward_issuances')->where('booking_id', $booking->id)->exists()) {
            return null;
        }
        $legacy = $booking->earnedVoucher()->first();
        if ($legacy !== null) {
            $this->recordIssuance($legacy, 'legacy');

            return null;
        }
        if (DB::table('review_moderation_events')->where('booking_id', $booking->id)
            ->where(fn ($events) => $events->whereIn('action', ['review_approved', 'review_reapproved', 'review_unpublished'])
                ->orWhere(fn ($history) => $history->whereIn('action', ['review_removed', 'review_rejected'])
                    ->whereIn('previous_state', ['approved', 'unpublished'])))
            ->exists()
            || $booking->user_id === null || $booking->reviewVisitState() !== Booking::REVIEW_STATE_ELIGIBLE
            || ! SystemFeedback::where('booking_id', $booking->id)->exists()) {
            return null;
        }
        $voucher = Voucher::create([
            'user_id' => $booking->user_id, 'review_id' => $review->id, 'source_booking_id' => $booking->id,
            'code' => Voucher::generateCode(), 'discount_basis_points' => Voucher::DISCOUNT_BASIS_POINTS,
            'expires_at' => now()->addDays(30),
        ]);
        $this->recordIssuance($voucher, $source);
        $this->audit->record($review, 'reward_issued', $source, $actor, voucherId: $voucher->id);

        return $voucher;
    }

    public function revoke(Voucher $voucher, int $actor, string $category, string $reason): void
    {
        DB::transaction(function () use ($voucher, $actor, $category, $reason): void {
            $locked = Voucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();
            if ($locked->isRevoked()) {
                return;
            }
            if ($locked->redeemed_at !== null || $locked->current_booking_id !== null || $locked->reserved_at !== null
                || PaymentAttempt::where('status', 'pending')
                    ->whereHas('booking', fn ($booking) => $booking->where('voucher_id', $locked->id))->exists()) {
                throw ValidationException::withMessages(['voucher' => __('review.reward_revoke_unavailable')]);
            }

            $query = DB::table('review_reward_issuances')->where('booking_id', $locked->source_booking_id);
            if (! $query->exists()) {
                $this->recordIssuance($locked, 'legacy');
            }
            $query->update(['revoked_at' => now(), 'revoked_by' => $actor, 'revocation_reason' => $reason]);
            $review = Review::withTrashed()->findOrFail($locked->review_id);
            $event = $this->audit->record($review, 'reward_revoked', 'manual', $actor, reason: $category.': '.$reason, voucherId: $locked->id);
            $this->notifications->queue($event, $locked->sourceBooking, $review, 'reward_revoked', 'reward_revoked_notice', ['reason' => $reason]);
        }, 3);
    }

    private function recordIssuance(Voucher $voucher, string $source): void
    {
        DB::table('review_reward_issuances')->insert([
            'booking_id' => $voucher->source_booking_id, 'voucher_id' => $voucher->id,
            'review_id' => $voucher->review_id, 'decision_source' => $source,
            'issued_at' => $voucher->created_at, 'expires_at' => $voucher->expires_at,
        ]);
    }
}
