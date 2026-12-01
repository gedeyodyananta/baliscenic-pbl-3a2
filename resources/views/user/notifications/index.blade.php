@extends('layouts.app')
@section('title', __('app.nav_notifications') . ' | Bali Scenic')
@section('tab_title', __('app.nav_notifications'))
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section usr-account-page usr-notifications-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'user_notifications'])

        <div class="usr-main">
            @include('user.profile._page-heading', [
                'title' => __('app.nav_notifications'),
            ])

            <section class="usr-card usr-notifications-card" aria-labelledby="usr-account-page-title">
                @if($notifications->isEmpty())
                    <div class="usr-empty">
                        <i class="fa-solid fa-bell-slash" aria-hidden="true"></i>
                        <h3>{{ __('app.notifications_empty_title') }}</h3>
                        <p>{{ __('app.notifications_empty_description') }}</p>
                    </div>
                @else
                    <ul class="usr-notification-list">
                        @foreach($notifications as $notif)
                            <li class="usr-notification-item {{ $notif->is_read ? '' : 'is-unread' }}">
                                <div class="usr-notification-content">
                                    <p class="usr-notification-title">
                                        @if(!$notif->is_read)
                                            <span class="usr-notification-unread-mark" aria-hidden="true"></span>
                                            <span class="sr-only">{{ __('app.notifications_unread') }}</span>
                                        @endif
                                        {{ $notif->title }}
                                    </p>
                                    <p class="usr-notification-message">{{ $notif->message }}</p>
                                    @if($notif->booking)
                                        <a class="usr-notification-booking-link"
                                           href="{{ route('bookings.show', $notif->booking->booking_code) }}">
                                            {{ __('app.notifications_view_booking', ['code' => $notif->booking->booking_code]) }}
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    @endif
                                </div>
                                <time class="usr-notification-time" datetime="{{ $notif->created_at->toIso8601String() }}">
                                    {{ $notif->created_at->locale(app()->getLocale())->diffForHumans() }}
                                </time>
                            </li>
                        @endforeach
                    </ul>
                    <div class="usr-notifications-pagination">{{ $notifications->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</section>
@endsection
