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
        $sessionLocale = Session::get('locale');
        $cookieLocale = $request->cookie('app_locale');
        $configLocale = config('app.locale');
        
        // Debug logging (only in local environment)
        if (config('app.debug')) {
            \Log::debug('SetLocale Middleware', [
                'url' => $request->fullUrl(),
                'session_locale' => $sessionLocale,
                'cookie_locale' => $cookieLocale,
                'config_locale' => $configLocale,
                'session_id' => Session::getId(),
            ]);
        }
        
        $locale = $sessionLocale ?? $cookieLocale ?? $configLocale;

        // Only allow valid locales
        if (! in_array($locale, ['id', 'en'])) {
            $locale = $configLocale;
        }

        // Set application locale
        App::setLocale($locale);

        // Ensure session is synced (in case cookie was used)
        if (!Session::has('locale')) {
            Session::put('locale', $locale);
            Session::save(); // Force save immediately
        }
        
        // Debug logging
        if (config('app.debug')) {
            \Log::debug('SetLocale Result', [
                'final_locale' => $locale,
                'app_locale' => App::getLocale(),
            ]);
        }

        return $next($request);
    }
}
