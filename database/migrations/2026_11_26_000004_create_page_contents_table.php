<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_contents', function (Blueprint $table) {
            $table->id();
            $table->string('page', 50);
            $table->string('section', 80);
            $table->json('content_en')->nullable();
            $table->json('content_id')->nullable();
            $table->timestamps();

            $table->unique(['page', 'section']);
            $table->index('page');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_contents');
    }
};
