@extends('layouts.app')

@section('title', 'Sign In | Avondora Travels')
@section('meta_description', 'Sign in to your Avondora Travels account to manage bookings, wishlist, and reviews.')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endsection

@section('content')
<section class="auth-section">
    <div class="auth-card">

        {{-- Logo --}}
        <div class="auth-logo">
            <img src="{{ asset('images/logo.png') }}" alt="Avondora Travels" width="52" height="52">
            <div class="auth-logo-text">
                <span class="auth-brand">Bali</span>
                <span class="auth-tagline">Scenic</span>
            </div>
        </div>

        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-subtitle">Sign in to manage your bookings & wishlist</p>

        @if(session('error'))
            <div class="auth-alert auth-alert-error">
                <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="auth-form">
            @csrf

            <div class="auth-field">
                <label for="email">Email address</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                        placeholder="you@example.com" autocomplete="email" required>
                </div>
                @error('email')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password"
                        placeholder="••••••••" autocomplete="current-password" required>
                </div>
                @error('password')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-row">
                <label class="auth-checkbox">
                    <input type="checkbox" name="remember"> Remember me
                </label>
            </div>

            <button type="submit" class="btn btn-gold auth-btn">
                Sign In <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="{{ route('register') }}">Create one</a>
        </p>

    </div>
</section>
@endsection
