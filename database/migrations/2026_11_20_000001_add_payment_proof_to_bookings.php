<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // Path to uploaded payment proof image (stored in storage/app/public/payment-proofs/)
            $table->string('payment_proof_path')->nullable()->after('payment_status');
            // When the proof was uploaded
            $table->timestamp('payment_proof_uploaded_at')->nullable()->after('payment_proof_path');
            // Bank name used for transfer (filled by customer or admin)
            $table->string('payment_bank', 60)->nullable()->after('payment_proof_uploaded_at');
            // Transfer reference number
            $table->string('payment_ref', 100)->nullable()->after('payment_bank');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_proof_path', 'payment_proof_uploaded_at', 'payment_bank', 'payment_ref']);
        });
    }
};
