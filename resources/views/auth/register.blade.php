@extends('layouts.auth')

@section('title', __('app.register_title') . ' | Bali Scenic')
@section('meta_description', 'Create your Bali Scenic account to book tickets for Bali\'s natural sanctuaries.')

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
            <h1 class="auth-title">{{ __('app.register_title') }}</h1>
            <p class="auth-subtitle">
                {{ app()->getLocale() === 'id'
                    ? 'Daftarkan akun untuk memesan tiket destinasi alam Bali.'
                    : 'Create your account to book Bali\'s natural sanctuaries.' }}
            </p>
        </div>

        {{-- Flash / validation alerts --}}
        @if(session('error'))
            <div class="auth-alert auth-alert-error" role="alert">
                <i class="fa-solid fa-circle-xmark" aria-hidden="true" style="flex-shrink:0;margin-top:1px;"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="auth-alert auth-alert-error" role="alert">
                <i class="fa-solid fa-circle-xmark" aria-hidden="true" style="flex-shrink:0;margin-top:1px;"></i>
                <ul style="margin:0;padding-left:14px;list-style:disc;">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ── Form (all name/action/csrf preserved) ── --}}
        <form method="POST" action="{{ route('register.submit') }}" class="auth-form" novalidate>
            @csrf

            {{-- Full name --}}
            <div class="auth-field">
                <label for="name">{{ __('app.register_name') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-user auth-input-icon" aria-hidden="true"></i>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name') }}"
                           placeholder="{{ app()->getLocale() === 'id' ? 'Nama lengkap Anda' : 'Your full name' }}"
                           autocomplete="name"
                           aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                           @if($errors->has('name')) aria-describedby="name-error" @endif
                           required
                           autofocus>
                </div>
                @error('name')
                    <span id="name-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            {{-- Email --}}
            <div class="auth-field">
                <label for="email">{{ __('app.register_email') }}</label>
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
                           required>
                </div>
                @error('email')
                    <span id="email-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            {{-- Password --}}
            <div class="auth-field">
                <label for="password">{{ __('app.register_password') }}</label>
                <div class="auth-input-wrap auth-input-wrap--password">
                    <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="{{ app()->getLocale() === 'id' ? 'Min. 8 karakter' : 'Min. 8 characters' }}"
                           autocomplete="new-password"
                           aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                           @if($errors->has('password')) aria-describedby="password-error" @endif
                           required>
                    <x-password-visibility target="password" />
                </div>
                @error('password')
                    <span id="password-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            {{-- Confirm password --}}
            <div class="auth-field">
                <label for="password_confirmation">{{ __('app.register_confirm') }}</label>
                <div class="auth-input-wrap auth-input-wrap--password">
                    <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
                    <input type="password"
                           id="password_confirmation"
                           name="password_confirmation"
                           autocomplete="new-password"
                           aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                           @if($errors->has('password_confirmation')) aria-describedby="password_confirmation-error" @endif
                           required>
                    <x-password-visibility target="password_confirmation" />
                </div>
                @error('password_confirmation')
                    <span id="password_confirmation-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            {{-- Submit --}}
            <button type="submit" class="auth-btn">
                {{ __('app.register_btn') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        {{-- Switch --}}
        <p class="auth-switch">
            {{ __('app.register_has_account') }}
            <a href="{{ route('login') }}">{{ __('app.register_login') }}</a>
        </p>

    </div>{{-- /.auth-card --}}
</div>{{-- /.auth-page --}}
@endsection
