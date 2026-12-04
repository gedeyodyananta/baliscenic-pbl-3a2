<?php

namespace App\Services\Moderation;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Support\Facades\DB;

final class ReviewLifecycle
{
    public function __construct(
        private readonly ReviewAudit $audit,
        private readonly ReviewRewards $rewards,
        private readonly ReviewNotifications $notifications,
    ) {}

    public function moderate(Review $review, int $actor, string $action, ?string $reason = null): string
    {
        return DB::transaction(function () use ($review, $actor, $action, $reason): string {
            $booking = Booking::whereKey($review->booking_id)->lockForUpdate()->firstOrFail();
            $locked = Review::whereKey($review->id)->lockForUpdate()->firstOrFail();
            $previous = $locked->moderationState();

            return match ($action) {
                'approve' => $this->approveLocked($locked, $booking, 'manual', $actor),
                'reject' => $this->reject($locked, $booking, $actor, $previous, $reason),
                'unpublish' => $this->unpublish($locked, $actor, $previous),
                'remove' => $this->remove($locked, $actor, $previous),
            };
        }, 3);
    }

    public function approveLocked(Review $review, Booking $booking, string $source, ?int $actor = null, ?int $version = null): string
    {
        $previous = $review->moderationState();
        if ($previous === 'approved') {
            return 'approved';
        }
        if ($previous === 'rejected') {
            return 'awaiting_resubmission';
        }
        if ($booking->user_id === null || $booking->reviewVisitState() !== Booking::REVIEW_STATE_ELIGIBLE) {
            return 'approval_ineligible';
        }

        $review->update(['status' => Review::STATUS_APPROVED, 'unpublished_at' => null]);
        $voucher = $this->rewards->issueForApproval($review, $booking, $source, $actor);
        $event = $this->audit->record($review, $previous === 'unpublished' ? 'review_reapproved' : 'review_approved',
            $source, $actor, $previous, voucherId: $voucher?->id, ruleVersion: $version);
        $this->notifications->queue($event, $booking, $review, $source === 'automatic' ? 'automatically_approved' : 'approved',
            $voucher ? 'reward_issued' : 'approved_notice');

        return 'approved';
    }

    private function reject(Review $review, Booking $booking, int $actor, string $previous, string $reason): string
    {
        if ($previous !== 'rejected' || $review->rejection_reason !== $reason) {
            $review->update(['status' => Review::STATUS_PENDING, 'unpublished_at' => null, 'rejection_reason' => $reason]);
            $event = $this->audit->record($review, 'review_rejected', 'manual', $actor, $previous, $reason);
            $this->notifications->queue($event, $booking, $review, 'rejected', 'rejected_notice', ['reason' => $reason]);
        }

        return 'rejected';
    }

    private function unpublish(Review $review, int $actor, string $previous): string
    {
        if ($previous === 'approved') {
            $review->update(['status' => Review::STATUS_PENDING, 'unpublished_at' => now()]);
            $this->audit->record($review, 'review_unpublished', 'manual', $actor, $previous);
        }

        return 'unpublished';
    }

    private function remove(Review $review, int $actor, string $previous): string
    {
        $review->delete();
        $this->audit->record($review, 'review_removed', 'manual', $actor, $previous, next: 'removed');

        return 'removed';
    }
}
