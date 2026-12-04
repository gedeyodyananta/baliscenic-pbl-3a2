<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

final class ReviewAuditText
{
    public static function state(?string $state): string
    {
        return $state === null ? '—' : self::label('audit_state', $state);
    }

    public static function label(string $group, string $value): string
    {
        $key = 'review.'.$group.'.'.$value;

        return Lang::has($key) ? __($key) : $value;
    }

    public static function reason(object $event): string
    {
        $reason = $event->reason;
        if (in_array($event->action, ['moderation_decision_approve', 'moderation_decision_flag', 'moderation_settings_updated'], true)) {
            return self::label('audit_reason', $reason);
        }
        if ($event->action === 'reward_revoked') {
            [$code, $text] = array_pad(explode(': ', $reason, 2), 2, null);
            if ($text !== null && in_array($code, ['spam', 'fraud'], true)) {
                return __('review.'.$code.'_confirmed').': '.$text;
            }
        }

        return $reason;
    }
}
