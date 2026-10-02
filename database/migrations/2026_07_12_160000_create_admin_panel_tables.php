<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('editor')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::table('tours', function (Blueprint $table) {
            $table->string('status', 20)->default('published')->after('travel_style');
            $table->string('difficulty', 30)->nullable()->after('status');
            $table->json('exclusions')->nullable()->after('inclusions');
        });

        Schema::table('day_tours', function (Blueprint $table) {
            $table->string('status', 20)->default('published')->after('availability');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('pending')->after('status');
            $table->string('inquiry_status', 20)->default('new')->after('payment_status');
            $table->text('admin_notes')->nullable()->after('special_requirements');
            $table->string('country', 80)->nullable()->after('customer_phone');
            $table->timestamp('replied_at')->nullable()->after('admin_notes');
        });

        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('region')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->text('map_embed')->nullable();
            $table->json('highlights')->nullable();
            $table->json('gallery')->nullable();
            $table->string('status', 20)->default('published');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('path');
            $table->string('category', 60)->default('general');
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('customer_country')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('content');
            $table->foreignId('tour_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('day_tour_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
        });

        Schema::create('blogs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('category', 60)->default('Travel Tips');
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group', 40)->default('general');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('blogs');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('gallery_images');
        Schema::dropIfExists('destinations');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'inquiry_status', 'admin_notes', 'country', 'replied_at']);
        });

        Schema::table('day_tours', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['status', 'difficulty', 'exclusions']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
