<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class LangController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        if (! in_array($locale, ['id', 'en'])) {
            $locale = 'id';
        }

        Session::put('locale', $locale);

        // Kalau request AJAX → kembalikan JSON (reload dilakukan JS)
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['locale' => $locale, 'ok' => true]);
        }

        // Fallback: redirect biasa
        return redirect()->back();
    }
}
