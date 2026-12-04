<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

final class AccountSession
{
    public const KEY = 'account_session';

    public static function refresh(Request $request, bool $remember = false): void
    {
        $user = $request->user();
        $initialized = self::initializeVersion($user);
        if ($remember && $initialized) {
            Auth::login($user, true);
        }

        $request->session()->regenerate(true);
        $request->session()->put(self::KEY, self::snapshot($user));
    }

    public static function snapshot(User $user): string
    {
        return Auth::guard()->hashPasswordForCookie(json_encode([
            $user->id, $user->getAuthPassword(), $user->auth_version, $user->role, $user->is_active,
        ], JSON_THROW_ON_ERROR));
    }

    private static function initializeVersion(User $user): bool
    {
        if ($user->auth_version !== null) {
            return true;
        }

        // Rotate pre-rollout remember tokens before enabling session restoration.
        $version = (string) Str::uuid();
        $token = Str::random(60);
        if (User::whereKey($user->id)->whereNull('auth_version')
            ->update(['auth_version' => $version, 'remember_token' => $token]) !== 1) {
            return false;
        }

        $user->forceFill(['auth_version' => $version, 'remember_token' => $token]);

        return true;
    }
}
