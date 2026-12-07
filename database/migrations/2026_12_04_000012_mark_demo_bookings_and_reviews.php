<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false);
        });

        Schema::table('reviews', function (Blueprint $table): void {
            $table->boolean('is_demo')->default(false);
            $table->index(['destination_id', 'is_demo', 'status']);
        });
    }

    public function down(): void
    {
        if (DB::table('bookings')->where('is_demo', true)->exists()
            || DB::table('reviews')->where('is_demo', true)->exists()) {
            throw new RuntimeException('Cannot remove demo classification while demo records exist.');
        }

        Schema::table('reviews', function (Blueprint $table): void {
            // Restore simple destination_id index before dropping composite (MQ-01 fix)
            $table->index('destination_id');
            $table->dropIndex(['destination_id', 'is_demo', 'status']);
            $table->dropColumn('is_demo');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('is_demo');
        });
    }
};
