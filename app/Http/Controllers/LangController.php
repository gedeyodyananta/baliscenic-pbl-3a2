<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cookie;

class LangController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        // Validate locale
        if (! in_array($locale, ['id', 'en'])) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'error' => 'Invalid locale',
                    'locale' => config('app.locale')
                ], 400);
            }
            return redirect()->back();
        }

        // Store in session (primary) with explicit save
        Session::put('locale', $locale);
        Session::save(); // Force immediate write to storage
        
        // Debug logging
        if (config('app.debug')) {
            \Log::info('LangController: Language switched', [
                'locale' => $locale,
                'session_id' => Session::getId(),
                'session_saved' => Session::get('locale'),
            ]);
        }

        // AJAX request → return JSON with cookie attached
        if ($request->wantsJson() || $request->ajax()) {
            $cookie = cookie('app_locale', $locale, 525600, '/', null, false, false); // 365 days
            
            return response()->json([
                'locale' => $locale,
                'ok' => true,
                'message' => 'Language switched successfully'
            ])->cookie($cookie);
        }

        // Fallback: standard redirect with cookie
        return redirect()->back()
            ->cookie('app_locale', $locale, 525600);
    }
}
