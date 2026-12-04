<?php

namespace App\Http\Middleware;

use App\Support\AccountSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateAccountSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $snapshot = $request->session()->get(AccountSession::KEY);
        if ($user->is_active && is_string($snapshot) && hash_equals(AccountSession::snapshot($user), $snapshot)) {
            return $next($request);
        }
        if ($user->is_active && $snapshot === null && Auth::viaRemember() && $user->auth_version !== null) {
            AccountSession::refresh($request);

            return $next($request);
        }

        Auth::logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if (! $user->is_active) {
            $request->session()->flash('error', __('app.auth_account_disabled'));
        }

        return $next($request);
    }
}
