<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('destinations')) {
            return;
        }

        DB::table('destinations')
            ->where('description', 'like', '%menuju location%')
            ->update([
                'description' => DB::raw("REPLACE(description, 'menuju location', 'menuju lokasi')"),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('destinations')) {
            return;
        }

        DB::table('destinations')
            ->where('description', 'like', '%menuju lokasi%')
            ->update([
                'description' => DB::raw("REPLACE(description, 'menuju lokasi', 'menuju location')"),
            ]);
    }
};
