<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class TourPackageSeeder extends Seeder
{
    public function run(): void
    {
        (new DatabaseSeeder())->seedTourPackages();
        $this->command?->info('6 signature journey packages seeded.');
    }
}
