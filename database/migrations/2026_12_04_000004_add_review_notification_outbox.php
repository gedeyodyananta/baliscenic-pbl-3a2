<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_notifications', function (Blueprint $table): void {
            $table->unsignedBigInteger('review_event_id')->nullable()->unique();
        });

        Schema::create('review_notification_outbox', function (Blueprint $table): void {
            $table->unsignedBigInteger('event_id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('message');
            $table->timestamp('delivered_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_notification_outbox');
        Schema::table('user_notifications', function (Blueprint $table): void {
            $table->dropUnique(['review_event_id']);
            $table->dropColumn('review_event_id');
        });
    }
};
