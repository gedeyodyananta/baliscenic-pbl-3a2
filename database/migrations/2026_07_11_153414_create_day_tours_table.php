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
        Schema::create('day_tours', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->decimal('price', 8, 2);
            $table->string('duration')->default('1 Day');
            $table->text('description');
            $table->text('highlights'); // Stored as JSON or text
            $table->string('image_path')->nullable();
            $table->decimal('rating', 3, 1)->default(4.9);
            $table->integer('reviews_count')->default(100);
            $table->string('category')->default('Culture');
            $table->string('destination')->default('Kandy');
            $table->string('duration_hours')->default('8 Hours');
            $table->string('availability')->default('Daily');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('day_tours');
    }
};
