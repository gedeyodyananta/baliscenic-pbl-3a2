<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table): void {
            $table->string('opening_hours', 100)->nullable()->after('additional_information_en');
            $table->string('open_days', 100)->nullable()->after('opening_hours');
            $table->string('address', 500)->nullable()->after('open_days');
            $table->string('address_en', 500)->nullable()->after('address');
            $table->string('maps_url', 1000)->nullable()->after('address_en');
            $table->text('facilities')->nullable()->after('maps_url');
            $table->text('facilities_en')->nullable()->after('facilities');
            $table->text('visitor_guidelines')->nullable()->after('facilities_en');
            $table->text('visitor_guidelines_en')->nullable()->after('visitor_guidelines');
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table): void {
            $table->dropColumn([
                'opening_hours',
                'open_days',
                'address',
                'address_en',
                'maps_url',
                'facilities',
                'facilities_en',
                'visitor_guidelines',
                'visitor_guidelines_en',
            ]);
        });
    }
};
