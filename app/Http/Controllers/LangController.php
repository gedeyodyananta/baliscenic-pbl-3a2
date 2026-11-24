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
            $locale = config('app.locale');
        }

        // Store in session (primary)
        Session::put('locale', $locale);
        
        // Also store in cookie for 1 year (backup persistence)
        Cookie::queue('app_locale', $locale, 525600); // 365 days

        // AJAX request → return JSON
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'locale' => $locale,
                'ok' => true
            ]);
        }

        // Fallback: standard redirect
        return redirect()->back();
    }
}
