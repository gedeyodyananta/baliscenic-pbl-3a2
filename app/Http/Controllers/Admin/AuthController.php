<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (auth()->check() && auth()->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            if (!auth()->user()->isAdmin() || !auth()->user()->is_active) {
                Auth::logout();
                return back()->with('error', 'You do not have admin access.');
            }

            return $this->sendToDashboard($request);
        }

        // Fallback: direct hash check (fixes legacy double-hashed passwords)
        $user = User::where('email', $credentials['email'])->first();
        if ($user && Hash::check($credentials['password'], $user->getAuthPassword())) {
            if (!$user->isAdmin() || !$user->is_active) {
                return back()->with('error', 'You do not have admin access.');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return $this->sendToDashboard($request);
        }

        return back()->with('error', 'Incorrect username or password. Please check your credentials or contact system administrator.');
    }

    private function sendToDashboard(Request $request)
    {
        $request->session()->forget('url.intended');

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'You have been logged out.');
    }
}
