<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('gallery')->nullable()->after('image_path');
            $table->json('faqs')->nullable()->after('exclusions');
            $table->string('video_url')->nullable()->after('gallery');
        });

        Schema::table('day_tours', function (Blueprint $table) {
            $table->json('gallery')->nullable()->after('image_path');
            $table->json('schedule')->nullable()->after('gallery');
            $table->json('inclusions_list')->nullable()->after('schedule');
            $table->json('exclusions_list')->nullable()->after('inclusions_list');
            $table->json('reviews_data')->nullable()->after('exclusions_list');
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->json('meta')->nullable()->after('highlights');
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');

        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn('meta');
        });

        Schema::table('day_tours', function (Blueprint $table) {
            $table->dropColumn(['gallery', 'schedule', 'inclusions_list', 'exclusions_list', 'reviews_data']);
        });

        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['gallery', 'faqs', 'video_url']);
        });
    }
};
