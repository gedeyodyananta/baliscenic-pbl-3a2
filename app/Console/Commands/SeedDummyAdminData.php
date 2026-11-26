<?php

namespace App\Console\Commands;

use Database\Seeders\DummyAdminDataSeeder;
use Illuminate\Console\Command;

class SeedDummyAdminData extends Command
{
    protected $signature = 'dummy:admin';

    protected $description = 'Create dummy bookings, inquiries, reviews, and informations for admin testing';

    public function handle(): int
    {
        $this->call(DummyAdminDataSeeder::class);

        $this->newLine();
        $this->info('Dummy data is ready for admin testing.');
        $this->line('Open /admin/dashboard to review the generated records.');

        return self::SUCCESS;
    }
}
