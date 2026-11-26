<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $password = config('services.admin_default_password');
        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set ADMIN_DEFAULT_PASSWORD in the environment before running this migration.');
        }

        $now = now();
        $values = [
            'password' => Hash::make($password),
            'role' => 'super_admin',
            'is_active' => 1,
            'updated_at' => $now,
            'created_at' => $now,
        ];

        if (Schema::hasColumn('users', 'email_verified_at')) {
            $values['email_verified_at'] = $now;
        }

        if (Schema::hasColumn('users', 'name')) {
            $values['name'] = 'Anton Nimesh';
        } elseif (Schema::hasColumn('users', 'nama')) {
            $values['nama'] = 'Anton Nimesh';
        }

        if (Schema::hasColumn('users', 'role') && DB::getDriverName() === 'mysql') {
            $roleColumn = DB::selectOne(
                "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'users'
                   AND COLUMN_NAME = 'role'"
            );

            if ($roleColumn && str_contains(strtolower((string) $roleColumn->COLUMN_TYPE), "'super_admin'") === false) {
                $values['role'] = 'admin';
            }
        }

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@baliscenic.com'],
            $values
        );
    }

    public function down(): void
    {
        // Keep admin user on rollback
    }
};
