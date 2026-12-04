<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        ResetPassword::createUrlUsing(static function ($notifiable, string $token): string {
            return rtrim((string) config('app.url'), '/')
                .route('password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ], false);
        });

        RateLimiter::for('contact-submissions', static fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip()));

        RateLimiter::for('review-submissions', static fn (Request $request) => Limit::perMinute(5)
            ->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('review-reports', static fn (Request $request) => Limit::perMinute(5)
            ->by($request->user()?->id ?? $request->ip()));
        foreach (['customer-sign-in' => 'email', 'admin-sign-in' => 'username'] as $name => $field) {
            RateLimiter::for($name, static fn (Request $request) => [
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by(hash('sha256', Str::lower($request->string($field)->toString()).'|'.$request->ip())),
            ]);
        }
        RateLimiter::for('account-password-change', static fn (Request $request) => Limit::perMinute(5)
            ->by($request->user()?->id ?? $request->ip()));

        // Semua model kini pakai PK 'id' standar Laravel.
        // Route model binding otomatis bekerja tanpa konfigurasi tambahan.
    }
}
