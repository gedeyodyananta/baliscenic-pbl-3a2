<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: ['127.0.0.1', '::1'],
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->trustHosts(
            at: static fn (): array => config('app.trusted_hosts'),
            subdomains: false,
        );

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
            SetLocale::class,
            \App\Http\Middleware\AuthenticateAccountSession::class,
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
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('admin', 'admin/*') || ! in_array($request->method(), ['GET', 'HEAD'], true)) {
                return null;
            }

            $renderPage = static fn () => response()->view('errors.public-not-found', [], 404, [
                'Cache-Control' => 'private, no-store',
            ] + $exception->getHeaders());

            if ($request->hasSession()) {
                return $renderPage();
            }

            // Unmatched URLs bypass the web route middleware that resolves locale.
            return app(Pipeline::class)->send($request)
                ->through([EncryptCookies::class, StartSession::class, SetLocale::class])
                ->then($renderPage);
        });
    })->create();
