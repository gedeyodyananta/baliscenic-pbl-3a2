<?php

namespace App\Services\Moderation;

use App\Models\Booking;
use App\Models\Review;
use App\Models\ReviewReport;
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

    public function decideReport(ReviewReport $report, int $actor, string $decision, string $reason): bool
    {
        return DB::transaction(function () use ($report, $actor, $decision, $reason): bool {
            $bookingId = $report->review()->firstOrFail()->booking_id;
            Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail();
            $review = $report->review()->lockForUpdate()->firstOrFail();
            $locked = ReviewReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== ReviewReport::PENDING) {
                return false;
            }

            if ($decision === ReviewReport::ACCEPTED && ! $review->trashed()) {
                $state = $review->moderationState();
                if (in_array($state, ['approved', 'pending'], true)) {
                    $this->unpublish($review, $actor, $state, $reason, $locked->id);
                }
            }

            $locked->update([
                'status' => $decision, 'resolved_by' => $actor,
                'resolution_reason' => $reason, 'resolved_at' => now(),
            ]);
            $this->audit->record($review, 'report_'.$decision, 'manual', $actor,
                ReviewReport::PENDING, $reason, reportId: $locked->id, next: $decision);

            return true;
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

    private function unpublish(Review $review, int $actor, string $previous, ?string $reason = null, ?int $reportId = null): string
    {
        if ($previous === 'approved' || ($previous === 'pending' && $reportId !== null)) {
            $review->update(['status' => Review::STATUS_PENDING, 'unpublished_at' => now()]);
            $this->audit->record($review, 'review_unpublished', 'manual', $actor, $previous, $reason, reportId: $reportId);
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
