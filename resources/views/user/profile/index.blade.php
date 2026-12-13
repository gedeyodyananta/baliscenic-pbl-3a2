@extends('layouts.app')
@section('title', __('app.nav_profile') . ' | Bali Scenic')
@section('styles')
<x-stylesheet file="customer-area.css" />
@endsection

@section('content')
<section class="usr-section usr-account-page usr-profile-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', [
            'active' => 'profile',
            'unreadCount' => $unreadNotificationCount,
        ])

        <div class="usr-main">
            <header class="usr-account-intro">
                <div class="usr-account-intro-copy">
                    <h1 id="usr-account-page-title">{{ $user->name }}</h1>
                    <p>{{ __('app.account_intro') }}</p>
                </div>
                <div class="usr-account-portrait" aria-hidden="true">
                    @if($user->photo)
                        <img src="{{ asset('storage/' . $user->photo) }}" alt="">
                    @else
                        <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                </div>
            </header>

            <section class="usr-card usr-profile-card" aria-labelledby="usr-personal-information-title">
                <div class="usr-card-head">
                    <h2 id="usr-personal-information-title">{{ __('app.account_personal_information') }}</h2>
                </div>

                <dl class="usr-profile-grid">
                    <div class="usr-profile-item">
                        <dt class="usr-label">{{ __('app.register_name') }}</dt>
                        <dd class="usr-value">{{ $user->name }}</dd>
                    </div>
                    <div class="usr-profile-item">
                        <dt class="usr-label">{{ __('app.login_email') }}</dt>
                        <dd class="usr-value">{{ $user->email }}</dd>
                    </div>
                    <div class="usr-profile-item">
                        <dt class="usr-label">{{ __('app.account_member_since') }}</dt>
                        <dd class="usr-value">{{ $user->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('F Y') }}</dd>
                    </div>
                </dl>
            </section>

            <section class="usr-card usr-account-settings" aria-labelledby="usr-account-settings-title">
                <div class="usr-card-head">
                    <h2 id="usr-account-settings-title">{{ __('app.account_settings') }}</h2>
                </div>
                <div class="usr-account-setting-list">
                    <a href="{{ route('profile.edit') }}" class="usr-account-setting-link">
                        <span class="usr-account-setting-copy">
                            <strong>{{ __('app.account_update_profile') }}</strong>
                            <span>{{ __('app.account_update_profile_description') }}</span>
                        </span>
                        <span class="usr-account-setting-action">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </a>
                    <a href="{{ route('profile.password') }}" class="usr-account-setting-link">
                        <span class="usr-account-setting-copy">
                            <strong>{{ __('app.account_password') }}</strong>
                            <span>{{ __('app.account_password_description') }}</span>
                        </span>
                        <span class="usr-account-setting-action">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </a>
                    @foreach([
                        'saved-destinations.index' => 'app.saved_destinations_title',
                        'vouchers.index' => 'app.vouchers_title',
                        'notifications.index' => 'app.nav_notifications',
                    ] as $route => $label)
                        <a href="{{ route($route) }}" class="usr-account-setting-link usr-account-setting-link--mobile">
                            <span class="usr-account-setting-copy"><strong>{{ __($label) }}</strong></span>
                            <span class="usr-account-setting-action">
                                @if($route === 'notifications.index' && $unreadNotificationCount > 0)
                                    <span class="usr-nav-badge" aria-hidden="true">{{ $unreadNotificationCount }}</span>
                                    <span class="sr-only">
                                        {{ $unreadNotificationCount }} {{ app()->getLocale() === 'id' ? 'notifikasi belum dibaca' : 'unread notifications' }}
                                    </span>
                                @endif
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>

            <a href="{{ route('profile.bookings') }}" class="usr-account-bookings-link">
                <span>
                    <strong>{{ __('app.account_booking_history') }}</strong>
                    <span>{{ __('app.account_booking_history_description') }}</span>
                </span>
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</section>
@endsection
