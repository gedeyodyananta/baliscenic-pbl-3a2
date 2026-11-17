@extends('layouts.app')
@section('title', __('app.nav_profile') . ' — Bali Scenic')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container usr-wrap">

        {{-- Sidebar --}}
        <aside class="usr-sidebar">
            <div class="usr-avatar">
                @if($user->foto_profil)
                    <img src="{{ asset('storage/' . $user->foto_profil) }}" alt="{{ $user->nama }}">
                @else
                    <div class="usr-avatar-placeholder">
                        {{ strtoupper(substr($user->nama, 0, 1)) }}
                    </div>
                @endif
            </div>
            <div class="usr-sidebar-name">{{ $user->nama }}</div>
            <div class="usr-sidebar-email">{{ $user->email }}</div>

            <nav class="usr-nav">
                <a href="{{ route('profile.index') }}" class="usr-nav-link usr-nav-active">
                    <i class="fa-solid fa-user"></i> {{ __('app.nav_profile') }}
                </a>
                <a href="{{ route('profile.pemesanan') }}" class="usr-nav-link">
                    <i class="fa-solid fa-calendar-check"></i> {{ __('app.nav_my_bookings') }}
                </a>
                <a href="{{ route('notifikasi.index') }}" class="usr-nav-link">
                    <i class="fa-solid fa-bell"></i> {{ __('app.nav_notifications') }}
                    @if($jumlahBelumDibaca > 0)
                        <span style="background:#ef4444;color:white;border-radius:999px;
                                     font-size:10px;padding:1px 7px;margin-left:4px;font-weight:700;">
                            {{ $jumlahBelumDibaca }}
                        </span>
                    @endif
                </a>
                <a href="{{ route('profile.password') }}" class="usr-nav-link">
                    <i class="fa-solid fa-lock"></i>
                    {{ app()->getLocale() === 'id' ? 'Ganti Password' : 'Change Password' }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="usr-nav-link usr-nav-logout">
                        <i class="fa-solid fa-right-from-bracket"></i> {{ __('app.nav_logout') }}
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
                    <h2>{{ __('app.nav_profile') }}</h2>
                    <a href="{{ route('profile.edit') }}" class="btn btn-gold btn-sm">
                        <i class="fa-solid fa-pen"></i> {{ __('app.edit') }}
                    </a>
                </div>

                <div class="usr-profile-grid">
                    <div class="usr-profile-item">
                        <span class="usr-label">
                            {{ app()->getLocale() === 'id' ? 'Nama Lengkap' : 'Full Name' }}
                        </span>
                        <span class="usr-value">{{ $user->nama }}</span>
                    </div>
                    <div class="usr-profile-item">
                        <span class="usr-label">Email</span>
                        <span class="usr-value">{{ $user->email }}</span>
                    </div>
                    <div class="usr-profile-item">
                        <span class="usr-label">
                            {{ app()->getLocale() === 'id' ? 'Bergabung sejak' : 'Member since' }}
                        </span>
                        <span class="usr-value">{{ $user->created_at->translatedFormat('M Y') }}</span>
                    </div>
                    <div class="usr-profile-item">
                        <span class="usr-label">
                            {{ app()->getLocale() === 'id' ? 'Total Pemesanan' : 'Total Bookings' }}
                        </span>
                        <span class="usr-value">{{ $jumlahPemesanan }}</span>
                    </div>
                </div>
            </div>

            {{-- Quick links --}}
            <div class="usr-quick-grid">
                <a href="{{ route('profile.pemesanan') }}" class="usr-quick-card">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>{{ __('app.nav_my_bookings') }}</span>
                </a>
                <a href="{{ route('notifikasi.index') }}" class="usr-quick-card">
                    <i class="fa-solid fa-bell"></i>
                    <span>{{ __('app.nav_notifications') }}</span>
                </a>
                <a href="{{ route('ulasan.create') }}" class="usr-quick-card">
                    <i class="fa-solid fa-star"></i>
                    <span>{{ app()->getLocale() === 'id' ? 'Tulis Ulasan' : 'Write Review' }}</span>
                </a>
            </div>
        </main>

    </div>
</section>
@endsection
