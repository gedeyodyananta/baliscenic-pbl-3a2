<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dateTime('replacement_requested_at')->nullable();
            $table->foreignId('replaces_attempt_id')->nullable()->unique()->constrained('payment_attempts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dropForeign(['replaces_attempt_id']);
            $table->dropUnique(['replaces_attempt_id']);
            $table->dropColumn(['replacement_requested_at', 'replaces_attempt_id']);
        });
    }
};
