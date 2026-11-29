@extends('layouts.app')
@section('title', 'Change Password | Avondora Travels')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section usr-profile-password-page">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'password'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>Change Password</h2>
                </div>

                @if(session('success'))
                    <div class="usr-alert usr-alert-success">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="usr-alert usr-alert-error">
                        <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.password.update') }}" class="usr-form">
                    @csrf

                    <div class="usr-form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required>
                        @error('current_password')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="password">New Password</label>
                        <input type="password" id="password" name="password" placeholder="Min. 8 characters" required>
                        @error('password')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required>
                    </div>

                    <div class="usr-form-actions">
                        <button type="submit" class="btn btn-gold">Update Password</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</section>
@endsection
