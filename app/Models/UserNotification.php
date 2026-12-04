<?php

namespace App\Models;

use App\Support\NotificationText;
use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $fillable = [
        'user_id', 'booking_id', 'title', 'message', 'is_read', 'translation', 'completion_booking_id',
        'review_invitation_booking_id',
    ];

    protected $casts = ['is_read' => 'boolean', 'translation' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_duplicate', false);
    }

    public function localizedText(): array
    {
        $translation = $this->translation ?? NotificationText::fromLegacy($this->title, $this->message);

        if ($translation === null) {
            return $this->only(['title', 'message']);
        }

        $text = NotificationText::render($translation);
        $title = match ($translation['message']) {
            'app.booking_created_notif_body' => 'created',
            'app.booking_payment_verified_notif_body' => 'payment_verified',
            'app.booking_cancelled_notif_body', 'app.booking_cancelled_admin_notif_body' =>
                ($translation['values']['refunded'] ?? false) ? 'refunded' : 'cancelled',
            'app.booking_completed_notif_body' => 'completed',
            'app.booking_expired_notif_body' => 'expired',
            'review.pending_notice' => $translation['title'] === 'review.resubmitted' ? 'resubmitted' : 'submitted',
            'review.approved_notice' => 'approved',
            'review.reward_issued' => 'reward_issued',
            'review.rejected_notice' => 'review_changes',
            'review.reward_revoked_notice' => 'reward_revoked',
            default => null,
        };
        if ($title !== null) {
            $text['title'] = __('notification.'.$title);
        }

        return $text;
    }

    public static function forBooking(Booking $booking, string $type, array $values = []): void
    {
        if ($booking->is_demo || $booking->user_id === null) {
            return;
        }

        $translation = [
            'title' => 'app.'.(in_array($type, ['expired', 'cancelled_admin'], true) ? 'booking_status' : 'booking_'.$type).'_notif_title',
            'message' => 'app.booking_'.$type.'_notif_body',
            'values' => ['code' => $booking->booking_code] + $values,
        ];
        $attributes = ['user_id' => $booking->user_id, 'booking_id' => $booking->id, 'translation' => $translation]
            + NotificationText::render($translation);

        if ($type === 'completed') {
            self::firstOrCreate(['completion_booking_id' => $booking->id], $attributes);
        } else {
            self::create($attributes);
        }
    }

    public static function inviteForReview(Booking $booking): void
    {
        if ($booking->is_demo) {
            return;
        }

        $translation = [
            'title' => 'notification.review_invitation_title',
            'message' => 'notification.review_invitation_message',
            'values' => ['destination' => $booking->destination->name],
        ];

        self::firstOrCreate(['review_invitation_booking_id' => $booking->id], [
            'user_id' => $booking->user_id,
            'booking_id' => $booking->id,
            'translation' => $translation,
        ] + NotificationText::render($translation));
    }
}
