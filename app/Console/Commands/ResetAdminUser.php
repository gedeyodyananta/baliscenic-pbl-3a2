<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetAdminUser extends Command
{
    protected $signature = 'admin:reset-user';

    protected $description = 'Create or reset the default Avondora admin login user';

    public function handle(): int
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

        $this->info('Admin user ready.');
        $this->line('Email: admin@avondoratravels.com');
        $this->line('Password: Avondora@2026');
        $this->line('Login URL: ' . url('/admin/login'));

        return self::SUCCESS;
    }
}
