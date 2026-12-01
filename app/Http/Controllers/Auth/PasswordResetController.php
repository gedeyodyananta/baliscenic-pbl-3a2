<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $credentials = $request->validate(
            ['email' => ['required', 'email', 'max:100']],
            ['email.email' => __('app.password_reset_email_invalid')],
            ['email' => __('app.login_email')]
        );

        $status = Password::sendResetLink($credentials);

        if (\in_array($status, [
            Password::RESET_LINK_SENT,
            Password::RESET_THROTTLED,
            Password::INVALID_USER,
        ], true)) {
            return back()
                ->withInput($request->only('email'))
                ->with('status', __('app.password_reset_request_status'));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __('app.password_reset_request_failed')]);
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $credentials = $request->validate(
            [
                'token' => ['required', 'string'],
                'email' => ['required', 'email', 'max:100'],
                'password' => ['required', 'string', 'min:8'],
                'password_confirmation' => ['required', 'same:password'],
            ],
            [
                'email.email' => __('app.password_reset_email_invalid'),
                'password_confirmation.same' => __('app.password_reset_confirmation_error'),
                'token.required' => __('app.password_reset_invalid_link'),
                'token.string' => __('app.password_reset_invalid_link'),
            ],
            [
                'email' => __('app.login_email'),
                'password' => __('app.password_reset_new_password'),
                'password_confirmation' => __('app.password_reset_confirm_password'),
            ]
        );

        $status = Password::reset($credentials, function (Authenticatable $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('success', __('app.password_reset_success'));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __('app.password_reset_invalid_link')]);
    }
}
