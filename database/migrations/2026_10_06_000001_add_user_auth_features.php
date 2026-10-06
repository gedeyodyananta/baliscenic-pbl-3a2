<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add user_id to bookings so logged-in users can see their history
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        // Add user_id + photo to reviews so logged-in users can submit reviews
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('customer_photo')->nullable()->after('customer_country');
        });

        // Add phone + photo to users for profile page
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('photo')->nullable()->after('phone');
        });

        // Wishlists table
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tour_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('day_tour_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'tour_id']);
            $table->unique(['user_id', 'day_tour_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'photo']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['user_id', 'customer_photo']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
    }
};
