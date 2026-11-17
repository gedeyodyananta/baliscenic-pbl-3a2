<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Semua model kini pakai PK 'id' standar Laravel.
        // Route model binding otomatis bekerja tanpa konfigurasi tambahan.
    }
}
