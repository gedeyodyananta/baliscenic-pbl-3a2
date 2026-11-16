<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/*
 * Seed akun Admin pertama
 * Login Admin menggunakan username + password (bukan email)
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('users')->updateOrInsert(
            ['username' => 'admin'],
            [
                'nama'       => 'Admin Bali Scenic',
                'username'   => 'admin',
                'email'      => null,
                'password'   => Hash::make('BaliScenic@2026'),
                'role'       => 'admin',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    public function down(): void
    {
        DB::table('users')->where('username', 'admin')->delete();
    }
};
