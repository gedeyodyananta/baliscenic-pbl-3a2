@extends('layouts.app')

@section('title', 'Create Account | Avondora Travels')
@section('meta_description', 'Create your Avondora Travels account to save wishlists, track bookings, and write reviews.')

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

        <h1 class="auth-title">Create your account</h1>
        <p class="auth-subtitle">Save wishlists, track bookings & write reviews</p>

        @if(session('error'))
            <div class="auth-alert auth-alert-error">
                <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('register.submit') }}" class="auth-form">
            @csrf

            <div class="auth-field">
                <label for="name">Full name</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" id="name" name="name" value="{{ old('name') }}"
                        placeholder="Your full name" autocomplete="name" required>
                </div>
                @error('name')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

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
                        placeholder="Min. 8 characters" autocomplete="new-password" required>
                </div>
                @error('password')<span class="auth-error">{{ $message }}</span>@enderror
            </div>

            <div class="auth-field">
                <label for="password_confirmation">Confirm password</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                        placeholder="Repeat password" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-gold auth-btn">
                Create Account <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="{{ route('login') }}">Sign in</a>
        </p>

    </div>
</section>
@endsection
