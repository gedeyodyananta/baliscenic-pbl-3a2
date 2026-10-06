@extends('layouts.app')
@section('title', 'My Profile | Avondora Travels')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container usr-wrap">

        {{-- Sidebar --}}
        <aside class="usr-sidebar">
            <div class="usr-avatar">
                @if($user->photo)
                    <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}">
                @else
                    <div class="usr-avatar-placeholder">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
            </div>
            <div class="usr-sidebar-name">{{ $user->name }}</div>
            <div class="usr-sidebar-email">{{ $user->email }}</div>

            <nav class="usr-nav">
                <a href="{{ route('profile.index') }}" class="usr-nav-link usr-nav-active">
                    <i class="fa-solid fa-user"></i> Profile
                </a>
                <a href="{{ route('profile.bookings') }}" class="usr-nav-link">
                    <i class="fa-solid fa-calendar-check"></i> My Bookings
                </a>
                <a href="{{ route('wishlist.index') }}" class="usr-nav-link">
                    <i class="fa-solid fa-heart"></i> Wishlist
                </a>
                <a href="{{ route('reviews.create') }}" class="usr-nav-link">
                    <i class="fa-solid fa-star"></i> Write a Review
                </a>
                <a href="{{ route('profile.password') }}" class="usr-nav-link">
                    <i class="fa-solid fa-lock"></i> Change Password
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="usr-nav-link usr-nav-logout">
                        <i class="fa-solid fa-right-from-bracket"></i> Sign Out
                    </button>
                </form>
            </nav>
        </aside>

        {{-- Main --}}
        <main class="usr-main">
            @if(session('success'))
                <div class="usr-alert usr-alert-success">
                    <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                </div>
            @endif

            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>My Profile</h2>
                    <a href="{{ route('profile.edit') }}" class="btn btn-gold btn-sm">
                        <i class="fa-solid fa-pen"></i> Edit
                    </a>
                </div>

                <div class="usr-profile-grid">
                    <div class="usr-profile-item">
                        <span class="usr-label">Full Name</span>
                        <span class="usr-value">{{ $user->name }}</span>
                    </div>
                    <div class="usr-profile-item">
                        <span class="usr-label">Email</span>
                        <span class="usr-value">{{ $user->email }}</span>
                    </div>
                    <div class="usr-profile-item">
                        <span class="usr-label">Phone</span>
                        <span class="usr-value">{{ $user->phone ?? '—' }}</span>
                    </div>
                    <div class="usr-profile-item">
                        <span class="usr-label">Member since</span>
                        <span class="usr-value">{{ $user->created_at->format('M Y') }}</span>
                    </div>
                </div>
            </div>

            {{-- Quick links --}}
            <div class="usr-quick-grid">
                <a href="{{ route('profile.bookings') }}" class="usr-quick-card">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>My Bookings</span>
                </a>
                <a href="{{ route('wishlist.index') }}" class="usr-quick-card">
                    <i class="fa-solid fa-heart"></i>
                    <span>Wishlist</span>
                </a>
                <a href="{{ route('reviews.create') }}" class="usr-quick-card">
                    <i class="fa-solid fa-star"></i>
                    <span>Write Review</span>
                </a>
            </div>
        </main>

    </div>
</section>
@endsection
