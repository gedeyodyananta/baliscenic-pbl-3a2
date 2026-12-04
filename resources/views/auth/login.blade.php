@extends('layouts.auth')

@section('title', __('app.login_title') . ' | Bali Scenic')
@section('meta_description', 'Sign in to manage your Bali Scenic bookings.')

@section('content')

{{-- Full-screen bg wrapper --}}
<div class="auth-page"
     style="background-image: url('{{ asset('images/destinations/rice-terraces-landscape.webp') }}');">

    {{-- Centered card --}}
    <div class="auth-card">

        {{-- Back link (in-flow on mobile, fixed on desktop via CSS) --}}
        <a href="{{ route('home') }}" class="auth-back">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            {{ app()->getLocale() === 'id' ? 'Kembali ke Beranda' : 'Back to Home' }}
        </a>

        {{-- Brand --}}
        <div class="auth-brand auth-brand-prominent">
            <x-brand-logo class="auth-brand-logo" width="128" height="60" />
        </div>

        <div class="auth-divider"></div>

        {{-- Heading --}}
        <div class="auth-heading">
            <h1 class="auth-title">{{ __('app.login_title') }}</h1>
            <p class="auth-subtitle">{{ __('app.login_subtitle') }}</p>
        </div>

        {{-- Flash alerts --}}
        @if(session('error'))
            <div class="auth-alert auth-alert-error" role="alert">
                <i class="fa-solid fa-circle-xmark" aria-hidden="true" style="flex-shrink:0;margin-top:1px;"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(session('success'))
            <div class="auth-alert auth-alert-success" role="alert">
                <i class="fa-solid fa-circle-check" aria-hidden="true" style="flex-shrink:0;margin-top:1px;"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- ── Form (all name/action/csrf preserved) ── --}}
        <form method="POST" action="{{ route('login.submit') }}" class="auth-form" novalidate>
            @csrf

            {{-- Email --}}
            <div class="auth-field">
                <label for="email">{{ __('app.login_email') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-envelope auth-input-icon" aria-hidden="true"></i>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           placeholder="email@example.com"
                           autocomplete="email"
                           aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                           @if($errors->has('email')) aria-describedby="email-error" @endif
                           required
                           autofocus>
                </div>
                @error('email')
                    <span id="email-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            {{-- Password --}}
            <div class="auth-field">
                <label for="password">{{ __('app.login_password') }}</label>
                <div class="auth-input-wrap auth-input-wrap--password">
                    <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="••••••••"
                           autocomplete="current-password"
                           aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                           @if($errors->has('password')) aria-describedby="password-error" @endif
                           required>
                    <x-password-visibility target="password" />
                </div>
                @error('password')
                    <span id="password-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            {{-- Remember me --}}
            <div class="auth-row">
                <label class="auth-checkbox">
                    <input type="checkbox"
                           name="remember"
                           {{ old('remember') ? 'checked' : '' }}>
                    {{ __('app.login_remember') }}
                </label>
                <a class="auth-forgot-link" href="{{ route('password.request') }}">
                    {{ __('app.login_forgot_password') }}
                </a>
            </div>

            {{-- Submit --}}
            <button type="submit" class="auth-btn">
                {{ __('app.login_btn') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        {{-- Switch --}}
        <p class="auth-switch">
            {{ __('app.login_no_account') }}
            <a href="{{ route('register') }}">{{ __('app.login_register') }}</a>
        </p>

    </div>{{-- /.auth-card --}}
</div>{{-- /.auth-page --}}
@endsection
