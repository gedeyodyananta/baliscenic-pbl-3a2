@extends('layouts.app')
@section('title', __('app.nav_profile') . ' — Bali Scenic')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section usr-profile-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', [
            'active' => 'profile',
            'unreadCount' => $unreadNotificationCount,
        ])

        <div class="usr-main">
            <header class="usr-profile-heading">
                <div>
                    <p class="usr-profile-eyebrow">
                        {{ app()->getLocale() === 'id' ? 'AKUN ANDA' : 'YOUR ACCOUNT' }}
                    </p>
                    <h1>{{ __('app.nav_profile') }}</h1>
                </div>
                <a href="{{ route('profile.edit') }}" class="usr-profile-edit">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    <span>{{ __('app.edit') }}</span>
                </a>
            </header>

            <section class="usr-card usr-profile-card" aria-labelledby="usr-profile-details-title">
                <div class="usr-card-head">
                    <h2 id="usr-profile-details-title">
                        {{ app()->getLocale() === 'id' ? 'Informasi Akun' : 'Account Details' }}
                    </h2>
                </div>

                <dl class="usr-profile-grid">
                    <div class="usr-profile-item">
                        <dt class="usr-label">
                            {{ app()->getLocale() === 'id' ? 'Nama Lengkap' : 'Full Name' }}
                        </dt>
                        <dd class="usr-value">{{ $user->name }}</dd>
                    </div>
                    <div class="usr-profile-item">
                        <dt class="usr-label">Email</dt>
                        <dd class="usr-value">{{ $user->email }}</dd>
                    </div>
                    <div class="usr-profile-item">
                        <dt class="usr-label">
                            {{ app()->getLocale() === 'id' ? 'Bergabung sejak' : 'Member since' }}
                        </dt>
                        <dd class="usr-value">{{ $user->created_at->translatedFormat('M Y') }}</dd>
                    </div>
                    <div class="usr-profile-item">
                        <dt class="usr-label">
                            {{ app()->getLocale() === 'id' ? 'Total Pemesanan' : 'Total Bookings' }}
                        </dt>
                        <dd class="usr-value">{{ $bookingCount }}</dd>
                    </div>
                </dl>

                <div class="usr-profile-card-action">
                    <a href="{{ route('reviews.create') }}" class="usr-profile-review-link">
                        {{ app()->getLocale() === 'id' ? 'Tulis Ulasan' : 'Write a Review' }}
                    </a>
                </div>
            </section>
        </div>

    </div>
</section>
@endsection
