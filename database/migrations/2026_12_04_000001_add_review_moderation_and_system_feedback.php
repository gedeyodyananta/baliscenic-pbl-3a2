<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table): void {
            $table->text('rejection_reason')->nullable();
            $table->string('locale', 2)->nullable();
            $table->softDeletes();
        });

        Schema::create('system_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('status', 16)->default('new')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_feedback');

        Schema::table('reviews', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropColumn(['rejection_reason', 'locale']);
        });
    }
};
