@extends('layouts.auth')

@section('title', __('app.login_title') . ' | Bali Scenic')
@section('meta_description', 'Sign in to manage your Bali Scenic bookings.')

@section('content')

<x-auth-shell :back-href="route('home')"
              :back-label="app()->getLocale() === 'id' ? 'Kembali ke Beranda' : 'Back to Home'"
              :title="__('app.login_title')"
              :subtitle="__('app.login_subtitle')">

        {{-- ── Form (all name/action/csrf preserved) ── --}}
        <form method="POST" action="{{ route('login.submit') }}" class="flex flex-col gap-[14px] max-[639px]:gap-3" novalidate>
            @csrf

            {{-- Email --}}
            <x-form.field variant="auth" for="email" :label="__('app.login_email')"
                          :error="$errors->first('email')" error-id="email-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-envelope"
                              type="email" id="email" name="email" :value="old('email')"
                              placeholder="email@example.com" autocomplete="email"
                              aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('email') ? 'email-error' : null"
                              required autofocus />
            </x-form.field>

            {{-- Password --}}
            <x-form.field variant="auth" for="password" :label="__('app.login_password')"
                          :error="$errors->first('password')" error-id="password-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-lock" :password-toggle="true"
                              type="password" id="password" name="password"
                              placeholder="••••••••" autocomplete="current-password"
                              aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('password') ? 'password-error' : null"
                              required />
            </x-form.field>

            {{-- Remember me --}}
            <div class="flex items-center justify-between gap-2 -mt-[2px]">
                <label class="flex items-center gap-[7px] font-sans text-[13px] text-charcoal-muted cursor-pointer select-none">
                    <input type="checkbox"
                           name="remember"
                           class="w-6 h-6 accent-primary cursor-pointer shrink-0"
                           {{ old('remember') ? 'checked' : '' }}>
                    {{ __('app.login_remember') }}
                </label>
                <a class="inline-flex items-center min-h-[44px] text-primary font-sans text-[12px] font-bold no-underline whitespace-nowrap hover:underline focus-visible:outline-2 focus-visible:outline-current focus-visible:outline-offset-2 focus-visible:rounded-[4px]" href="{{ route('password.request') }}">
                    {{ __('app.login_forgot_password') }}
                </a>
            </div>

            {{-- Submit --}}
            <x-button type="submit" variant="auth">
                {{ __('app.login_btn') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </x-button>
        </form>

        {{-- Switch --}}
        <p class="text-center font-sans text-[13px] text-charcoal-muted mt-[18px] max-[639px]:mt-[14px] mb-0">
            {{ __('app.login_no_account') }}
            <a href="{{ route('register') }}" class="inline-flex items-center min-h-[24px] text-primary font-bold no-underline hover:underline">{{ __('app.login_register') }}</a>
        </p>
</x-auth-shell>
@endsection
