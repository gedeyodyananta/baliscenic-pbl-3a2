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
        
        // Also store in cookie for 1 year (backup persistence)
        Cookie::queue('app_locale', $locale, 525600); // 365 days

        // AJAX request → return JSON
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'locale' => $locale,
                'ok' => true,
                'message' => 'Language switched successfully'
            ]);
        }

        // Fallback: standard redirect
        return redirect()->back();
    }
}
