<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountSession;
use App\Support\CustomerAuthenticationRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function showForm(Request $request, CustomerAuthenticationRedirect $redirect)
    {
        if (auth()->check()) {
            return redirect()->route('profile.index');
        }

        $redirect->remember($request);

        return view('auth.register');
    }

    public function register(Request $request, CustomerAuthenticationRedirect $redirect)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'password'  => Hash::make($validated['password']),
            'role'      => 'customer',
            'is_active' => true,
        ]);

        Auth::login($user);
        AccountSession::refresh($request);

        return $redirect->redirectAfterAuthentication($request, 'profile.index')
            ->with('success', __('app.auth_register_success', ['name' => $user->name]));
    }
}
