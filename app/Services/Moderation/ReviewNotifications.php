<?php

namespace App\Services\Moderation;

use App\Models\Booking;
use App\Models\Review;
use App\Support\NotificationText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class ReviewNotifications
{
    public function queue(int $event, Booking $booking, Review $review, string $title, string $message, array $values = []): void
    {
        if ($review->is_demo || $booking->is_demo || $booking->user_id === null) {
            return;
        }

        $translation = [
            'title' => 'review.'.$title,
            'message' => 'review.'.$message,
            'values' => ['code' => $booking->booking_code] + $values,
        ];
        DB::table('review_notification_outbox')->insert([
            'event_id' => $event, 'user_id' => $booking->user_id, 'booking_id' => $booking->id,
            'translation' => json_encode($translation, JSON_THROW_ON_ERROR),
        ] + NotificationText::render($translation, $review->locale));
        DB::afterCommit(fn () => $this->deliver($event));
    }

    public function deliverPending(): void
    {
        DB::table('review_notification_outbox')->whereNull('delivered_at')->orderBy('event_id')
            ->chunkById(100, fn ($rows) => $rows->each(fn ($row) => $this->deliver($row->event_id)), 'event_id');
    }

    private function deliver(int $event): void
    {
        try {
            DB::transaction(function () use ($event): void {
                $query = DB::table('review_notification_outbox')->where('event_id', $event)->whereNull('delivered_at');
                $row = $query->lockForUpdate()->first();
                if ($row === null) {
                    return;
                }
                $now = now();
                DB::table('user_notifications')->insert([
                    'review_event_id' => $event, 'user_id' => $row->user_id, 'booking_id' => $row->booking_id,
                    'title' => $row->title, 'message' => $row->message, 'is_read' => false,
                    'translation' => $row->translation,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $query->update(['delivered_at' => $now]);
            });
        } catch (Throwable $failure) {
            Log::warning('Review notification pending retry.', ['event_id' => $event, 'exception_type' => $failure::class]);
        }
    }
}
