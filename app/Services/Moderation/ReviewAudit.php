<?php

namespace App\Services\Moderation;

use App\Models\Review;
use Illuminate\Support\Facades\DB;

final class ReviewAudit
{
    public function record(
        Review $review, string $action, string $source, ?int $actorId = null,
        ?string $previous = null, ?string $reason = null, ?int $voucherId = null,
        ?int $reportId = null, ?int $ruleVersion = null, ?string $next = null,
    ): int {
        return DB::table('review_moderation_events')->insertGetId([
            'review_id' => $review->id, 'booking_id' => $review->booking_id, 'actor_id' => $actorId,
            'voucher_id' => $voucherId, 'report_id' => $reportId, 'action' => $action, 'decision_source' => $source,
            'previous_state' => $previous, 'new_state' => $next ?? $review->moderationState(),
            'reason' => $reason, 'rule_version' => $ruleVersion,
        ]);
    }
}
