<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AccountSession;
use App\Support\CustomerAuthenticationRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class LoginController extends Controller
{
    public function showForm(Request $request, CustomerAuthenticationRedirect $redirect)
    {
        if (auth()->check()) {
            return redirect()->route('profile.index');
        }

        $redirect->remember($request);

        return view('auth.login');
    }

    public function login(Request $request, CustomerAuthenticationRedirect $redirect)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials)) {
            $user = auth()->user();

            if (! $user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->with('error', __('app.auth_account_disabled'));
            }

            AccountSession::refresh($request, $request->boolean('remember'));
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            return $redirect->redirectAfterAuthentication($request, 'profile.index');
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->with('error', __('app.auth_invalid_credentials'));
    }

    public function logout(Request $request)
    {
        // Read locale before the session is destroyed so the cookie can be
        // refreshed on the redirect response (session::invalidate wipes all
        // session data including 'locale', but the browser cookie must survive).
        $locale = $request->cookie('app_locale');
        if (! in_array($locale, ['id', 'en'], true)) {
            $locale = Session::get('locale', config('app.locale', 'id'));
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $response = redirect('/')
            ->with('success', __('app.auth_logged_out'))
            ->with('logout_notice', true);

        // Re-issue the locale cookie so the preference survives the new session.
        $response->cookie('app_locale', $locale, 525600, '/', null, false, false);

        return $response;
    }
}
