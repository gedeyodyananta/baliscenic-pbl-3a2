<?php

use App\Support\NotificationText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_notifications', function (Blueprint $table): void {
            $table->json('translation')->nullable();
            $table->unsignedBigInteger('completion_booking_id')->nullable()->unique();
            $table->boolean('is_duplicate')->default(false);
        });

        Schema::table('review_notification_outbox', function (Blueprint $table): void {
            $table->json('translation')->nullable();
        });

        $notifications = DB::table('user_notifications')->whereNotNull('booking_id')->lazyById();
        foreach ($notifications as $notification) {
            $text = NotificationText::fromLegacy($notification->title, $notification->message);
            if (($text['message'] ?? null) !== 'app.booking_completed_notif_body') {
                continue;
            }

            $existing = DB::table('user_notifications')
                ->where('completion_booking_id', $notification->booking_id);
            $original = $existing->first(['id', 'is_read']);
            if ($original && (! $original->is_read || $notification->is_read)) {
                DB::table('user_notifications')->where('id', $notification->id)->update(['is_duplicate' => true]);

                continue;
            }
            if ($original) {
                $existing->update(['completion_booking_id' => null, 'is_duplicate' => true]);
            }
            DB::table('user_notifications')->where('id', $notification->id)
                ->update(['completion_booking_id' => $notification->booking_id]);
        }
    }

    public function down(): void
    {
        Schema::table('review_notification_outbox', fn (Blueprint $table) => $table->dropColumn('translation'));
        Schema::table('user_notifications', function (Blueprint $table): void {
            $table->dropUnique(['completion_booking_id']);
            $table->dropColumn(['translation', 'completion_booking_id', 'is_duplicate']);
        });
    }
};
