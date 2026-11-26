<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'midtrans/notification',
        ]);

        $middleware->alias([
            'admin'      => \App\Http\Middleware\AdminMiddleware::class,
            'admin.role' => \App\Http\Middleware\AdminRoleMiddleware::class,
            'auth.user'  => \App\Http\Middleware\AuthUserMiddleware::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SetPublicCacheHeaders::class,
            \App\Http\Middleware\SetLocale::class,
        ]);

        // Admin → dashboard, regular user → profile
        $middleware->redirectUsersTo(function () {
            if (auth()->check() && auth()->user()->isAdmin()) {
                return route('admin.dashboard');
            }
            return route('profile.index');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
