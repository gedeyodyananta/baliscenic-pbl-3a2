<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dateTime('payment_cancel_requested_at')->nullable();
            $table->string('payment_cancel_locale', 10)->nullable();
        });

        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->boolean('gateway_is_production')->nullable();
            $table->dateTime('snap_expires_at')->nullable();
            $table->dateTime('snap_closed_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->index(['status', 'closed_at']);
        });

        Schema::create('midtrans_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_attempt_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_id', 100)->unique();
            $table->foreignId('accepted_booking_id')->nullable()->unique()->constrained('bookings')->nullOnDelete();
            $table->string('status', 20);
            $table->string('provider_status', 30);
            $table->string('payment_type', 50)->nullable();
            $table->dateTime('settlement_time')->nullable();
            $table->string('reconciliation_issue', 40)->nullable();
            $table->timestamps();
            $table->index(['payment_attempt_id', 'status']);
        });

        DB::table('payment_attempts')->whereNotNull('transaction_id')->chunkById(500, function ($attempts): void {
            foreach ($attempts as $attempt) {
                DB::table('midtrans_transactions')->insert([
                    'payment_attempt_id' => $attempt->id,
                    'transaction_id' => $attempt->transaction_id,
                    'status' => $attempt->reconciliation_issue === 'payment_reversed' ? 'reversed' : $attempt->status,
                    'provider_status' => $attempt->transaction_status ?? $attempt->status,
                    'payment_type' => $attempt->payment_type,
                    'settlement_time' => $attempt->settlement_time,
                    'reconciliation_issue' => $attempt->reconciliation_issue,
                    'created_at' => $attempt->created_at,
                    'updated_at' => $attempt->updated_at,
                ]);

                if ($attempt->status === 'paid' && $attempt->reconciliation_issue === null
                    && DB::table('midtrans_transactions')->where('accepted_booking_id', $attempt->booking_id)->doesntExist()) {
                    DB::table('midtrans_transactions')->where('transaction_id', $attempt->transaction_id)
                        ->update(['accepted_booking_id' => $attempt->booking_id]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('midtrans_transactions');

        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dropIndex(['status', 'closed_at']);
            $table->dropColumn(['gateway_is_production', 'snap_expires_at', 'snap_closed_at', 'closed_at']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_cancel_requested_at', 'payment_cancel_locale']);
        });
    }
};
