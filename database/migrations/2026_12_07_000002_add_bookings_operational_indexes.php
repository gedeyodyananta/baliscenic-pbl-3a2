<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['status', 'visit_date'], 'bookings_status_visit_date_index');
            $table->index(['created_at', 'status', 'destination_id'], 'bookings_created_status_dest_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_status_visit_date_index');
            $table->dropIndex('bookings_created_status_dest_index');
        });
    }
};
