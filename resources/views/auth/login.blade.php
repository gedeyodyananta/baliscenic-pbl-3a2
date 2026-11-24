@extends('layouts.app')

@section('title', __('app.login_title') . ' — Bali Scenic')
@section('meta_description', __('app.about_subtitle'))

@section('styles')
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endsection

@section('content')
<section class="auth-section">
    <div class="auth-card">

        {{-- Logo --}}
        <div class="auth-logo">
            <div class="auth-logo-text">
                <span class="auth-brand">BALI</span>
                <span class="auth-tagline">SCENIC</span>
            </div>
        </div>

        <h1 class="auth-title">{{ __('app.login_title') }}</h1>
        <p class="auth-subtitle">{{ __('app.login_subtitle') }}</p>

        @if(session('error'))
            <div class="auth-alert auth-alert-error">
                <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="auth-form">
            @csrf

            <div class="auth-field">
                <label for="email">{{ __('app.login_email') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        placeholder="email@contoh.com" autocomplete="email" required>
                </div>
                @error('email')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-field">
                <label for="password">{{ __('app.login_password') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password"
                        placeholder="••••••••" autocomplete="current-password" required>
                </div>
                @error('password')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-row">
                <label class="auth-checkbox">
                    <input type="checkbox" name="remember"> {{ __('app.login_remember') }}
                </label>
            </div>

            <button type="submit" class="btn btn-gold auth-btn">
                {{ __('app.login_btn') }} <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <p class="auth-switch">
            {{ __('app.login_no_account') }}
            <a href="{{ route('register') }}">{{ __('app.login_register') }}</a>
        </p>

    </div>
</section>
@endsection
