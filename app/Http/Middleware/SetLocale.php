<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLocale
{
    /** Valid locale values this app supports. */
    private const VALID = ['id', 'en'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->is('admin', 'admin/*')) {
            App::setLocale('id');

            return $next($request);
        }

        $valid = self::VALID;

        // ── Determine authoritative locale ───────────────────────────────────
        // Cookie is the user's explicit, long-lived preference.
        // Session shadows it for the duration of the browser session.
        // The language-switch endpoint writes both simultaneously.
        //
        // Priority:
        //   1. Cookie  (explicit long-lived preference, 365 days)
        //   2. Session (may legitimately differ if cookie is absent)
        //   3. Config  (app default — only used on first-ever visit)
        //
        // We intentionally put cookie FIRST so that it always wins over a
        // stale session value.  After session::invalidate() (logout), the
        // next request rebuilds the session from the cookie automatically.

        $cookieLocale  = $request->cookie('app_locale');
        $sessionLocale = Session::get('locale');
        $configLocale  = config('app.locale', 'id');

        // Sanitise — treat any unexpected value as absent
        if (! in_array($cookieLocale, $valid, true))  { $cookieLocale  = null; }
        if (! in_array($sessionLocale, $valid, true)) { $sessionLocale = null; }
        if (! in_array($configLocale, $valid, true))  { $configLocale  = 'id'; }

        $locale = $cookieLocale ?? $sessionLocale ?? $configLocale;

        // ── Apply locale ──────────────────────────────────────────────────────
        App::setLocale($locale);

        // ── Keep session in sync ──────────────────────────────────────────────
        // Write whenever the session is missing or disagrees with the cookie.
        // StartSession persists the updated session at the end of the request;
        // calling Session::save() early here can collide with remember-me
        // session migration in DatabaseSessionHandler and drop the new session.
        if ($sessionLocale !== $locale) {
            Session::put('locale', $locale);
        }

        return $next($request);
    }
}
