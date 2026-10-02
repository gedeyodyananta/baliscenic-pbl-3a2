<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('overview');
            $table->integer('duration_days');
            $table->integer('duration_nights');
            $table->text('highlights'); // Stored as JSON or text
            $table->text('inclusions'); // Stored as JSON or text
            $table->string('image_path')->nullable();
            $table->decimal('rating', 3, 1)->default(4.9);
            $table->integer('reviews_count')->default(100);
            $table->integer('price')->default(1490);
            $table->string('category')->default('Culture');
            $table->string('travel_style')->default('Luxury');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tours');
    }
};
