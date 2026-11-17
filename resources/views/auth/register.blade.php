@extends('layouts.app')

@section('title', __('app.register_title') . ' — Bali Scenic')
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

        <h1 class="auth-title">{{ __('app.register_title') }}</h1>
        <p class="auth-subtitle">{{ __('app.about_subtitle') }}</p>

        @if(session('error'))
            <div class="auth-alert auth-alert-error">
                <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="auth-alert auth-alert-error">
                <ul style="margin:0;padding-left:16px;">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register.submit') }}" class="auth-form">
            @csrf

            <div class="auth-field">
                <label for="nama">{{ __('app.register_name') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="nama" name="nama" value="{{ old('nama') }}"
                        placeholder="{{ app()->getLocale() === 'id' ? 'Nama lengkap Anda' : 'Your full name' }}"
                        autocomplete="name" required>
                </div>
                @error('nama')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-field">
                <label for="email">{{ __('app.register_email') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        placeholder="email@contoh.com" autocomplete="email" required>
                </div>
                @error('email')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-field">
                <label for="password">{{ __('app.register_password') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password"
                        placeholder="{{ app()->getLocale() === 'id' ? 'Min. 8 karakter' : 'Min. 8 characters' }}"
                        autocomplete="new-password" required>
                </div>
                @error('password')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-field">
                <label for="password_confirmation">{{ __('app.register_confirm') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        placeholder="{{ app()->getLocale() === 'id' ? 'Ulangi password' : 'Repeat password' }}"
                        autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-gold auth-btn">
                {{ __('app.register_btn') }}
            </button>
        </form>

        <p class="auth-switch">
            {{ __('app.register_has_account') }}
            <a href="{{ route('login') }}">{{ __('app.register_login') }}</a>
        </p>

    </div>
</section>
@endsection
