@extends('layouts.auth')

@section('title', __('app.password_reset_request_title') . ' | Bali Scenic')
@section('meta_description', __('app.password_reset_request_subtitle'))

@section('content')
<div class="auth-page"
     style="background-image: url('{{ asset('images/destinations/jatiluwih.webp') }}');">
    <div class="auth-card">
        <a href="{{ route('login') }}" class="auth-back">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            {{ __('app.password_reset_back_to_login') }}
        </a>

        <div class="auth-brand auth-brand-prominent">
            <x-brand-logo class="auth-brand-logo" width="128" height="60" />
        </div>

        <div class="auth-divider"></div>

        <div class="auth-heading">
            <h1 class="auth-title">{{ __('app.password_reset_request_title') }}</h1>
            <p class="auth-subtitle">{{ __('app.password_reset_request_subtitle') }}</p>
        </div>

        @if (session('status'))
            <div class="auth-alert auth-alert-success" role="status" aria-live="polite">
                <i class="fa-solid fa-circle-check" aria-hidden="true" style="flex-shrink:0;margin-top:1px;"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
            @csrf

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
                           @if ($errors->has('email')) aria-describedby="email-error" @endif
                           required
                           autofocus>
                </div>
                @error('email')
                    <span id="email-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="auth-btn">
                {{ __('app.password_reset_send_link') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-switch">
            <a href="{{ route('login') }}">{{ __('app.password_reset_back_to_login') }}</a>
        </p>
    </div>

    <div class="auth-quote">
        <p>"Bali always holds a story for you. Begin with one mindful step."</p>
    </div>
</div>
@endsection
