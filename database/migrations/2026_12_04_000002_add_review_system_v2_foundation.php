<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            if (!Schema::hasColumn('reviews', 'unpublished_at')) {
                $table->timestamp('unpublished_at')->nullable();
            }
        });

        Schema::create('review_moderation_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('mode', 12)->default('hybrid');
            $table->json('rules')->nullable();
            $table->unsignedInteger('rule_version')->default(1);
            $table->timestamps();
        });

        DB::table('review_moderation_settings')->insert(['id' => 1]);

        Schema::create('review_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('review_id')->constrained()->restrictOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 32);
            $table->text('comment')->nullable();
            $table->string('status', 12)->default('pending');
            $table->text('resolution_reason')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->unique(['review_id', 'reporter_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('review_moderation_events', function (Blueprint $table): void {
            $table->id();
            // References remain available if a source record is removed.
            $table->unsignedBigInteger('review_id')->nullable();
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedBigInteger('report_id')->nullable();
            $table->unsignedBigInteger('voucher_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 32);
            $table->string('decision_source', 16);
            $table->string('previous_state', 16)->nullable();
            $table->string('new_state', 16)->nullable();
            $table->text('reason')->nullable();
            $table->json('matched_rules')->nullable();
            $table->unsignedInteger('rule_version')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['review_id', 'created_at']);
            $table->index(['booking_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });

        Schema::create('review_reward_issuances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('voucher_id')->unique();
            $table->unsignedBigInteger('review_id')->nullable();
            $table->string('decision_source', 16);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedBigInteger('revoked_by')->nullable();
            $table->text('revocation_reason')->nullable();
        });

        DB::table('review_reward_issuances')->insertUsing(
            ['booking_id', 'voucher_id', 'review_id', 'decision_source', 'issued_at', 'expires_at'],
            DB::table('vouchers')->select(['source_booking_id', 'id', 'review_id'])
                ->selectRaw('? as decision_source', ['legacy'])
                ->addSelect(['created_at', 'expires_at']),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('review_reward_issuances');
        Schema::dropIfExists('review_moderation_events');
        Schema::dropIfExists('review_reports');
        Schema::dropIfExists('review_moderation_settings');

        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropColumn('unpublished_at');
        });
    }
};
