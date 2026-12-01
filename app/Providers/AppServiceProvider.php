<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        RateLimiter::for('contact-submissions', static fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip()));

        // Semua model kini pakai PK 'id' standar Laravel.
        // Route model binding otomatis bekerja tanpa konfigurasi tambahan.
    }
}
