<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@avondoratravels.com'],
            [
                'name' => 'Anton Nimesh',
                'password' => Hash::make('Avondora@2026'),
                'role' => 'super_admin',
                'is_active' => 1,
                'email_verified_at' => $now,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
    }

    public function down(): void
    {
        // Keep admin user on rollback
    }
};
