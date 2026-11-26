<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemesanan_id')->constrained('pemesanan')->cascadeOnDelete();
            $table->string('order_id', 100)->unique();
            $table->decimal('gross_amount', 12, 2);
            $table->string('snap_token', 255)->nullable();
            $table->string('snap_redirect_url', 255)->nullable();
            $table->string('transaction_id', 100)->nullable()->unique();
            $table->string('transaction_status', 30)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->string('fraud_status', 30)->nullable();
            $table->string('status', 30)->default('pending');
            $table->dateTime('settlement_time')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->json('notification_payload')->nullable();
            $table->timestamps();

            $table->index(['pemesanan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};
