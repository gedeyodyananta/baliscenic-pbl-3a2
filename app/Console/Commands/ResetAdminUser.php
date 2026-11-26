<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ResetAdminUser extends Command
{
    protected $signature = 'admin:reset-user';

    protected $description = 'Create or reset the default Bali SCENIC admin login user';

    public function handle(): int
    {
        $password = config('services.admin_default_password');
        if (! is_string($password) || $password === '') {
            $this->error('Set ADMIN_DEFAULT_PASSWORD in the environment before resetting the admin user.');

            return self::FAILURE;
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

        // Legacy schemas commonly use an enum('customer','admin'), so use
        // the compatible admin role instead of super_admin in that case.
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

        $this->info('Admin user ready.');
        $this->line('Email: admin@baliscenic.com');
        $this->line('Password: configured via ADMIN_DEFAULT_PASSWORD');
        $this->line('Login URL: ' . url('/admin/login'));

        return self::SUCCESS;
    }
}
