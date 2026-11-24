<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cookie;

class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        // Priority: 1. Session, 2. Cookie, 3. Config default
        $locale = Session::get('locale') 
                  ?? $request->cookie('app_locale')
                  ?? config('app.locale');

        // Only allow valid locales
        if (! in_array($locale, ['id', 'en'])) {
            $locale = config('app.locale');
        }

        // Set application locale
        App::setLocale($locale);

        // Ensure session is synced (in case cookie was used)
        if (!Session::has('locale')) {
            Session::put('locale', $locale);
        }

        return $next($request);
    }
}
