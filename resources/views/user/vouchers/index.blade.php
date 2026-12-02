@extends('layouts.app')

@section('title', __('app.vouchers_title') . ' - Bali Scenic')
@section('styles')
    <link rel="stylesheet" href="{{ asset('css/customer-area.css') }}?v={{ filemtime(public_path('css/customer-area.css')) }}">
@endsection

@section('content')
<section class="usr-section usr-account-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'vouchers'])
        <main class="usr-main">
            @include('user.profile._page-heading', [
                'title' => __('app.vouchers_title'),
                'description' => __('app.vouchers_intro'),
            ])

            <div class="usr-card">
                @if($vouchers->isEmpty())
                    <div class="usr-empty">
                        <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                        <h2>{{ __('app.vouchers_empty_title') }}</h2>
                        <p>{{ __('app.vouchers_empty_body') }}</p>
                        <a href="{{ route('profile.bookings') }}" class="usr-btn usr-btn-primary">{{ __('app.nav_my_bookings') }}</a>
                    </div>
                @else
                    <div class="usr-voucher-list">
                        @foreach($vouchers as $voucher)
                            @php
                                $status = $voucher->redeemed_at
                                    ? __('app.voucher_status_used')
                                    : ($voucher->current_booking_id
                                        ? __('app.voucher_status_reserved')
                                        : ($voucher->expires_at->isPast() ? __('app.voucher_status_expired') : __('app.voucher_status_available')));
                            @endphp
                            <article class="usr-voucher">
                                <div>
                                    <p class="usr-voucher-label">{{ __('app.voucher_review_reward') }}</p>
                                    <h2>3% {{ __('app.voucher_discount') }}</h2>
                                    <code>{{ $voucher->code }}</code>
                                </div>
                                <dl>
                                    <div><dt>{{ __('app.voucher_earned_from') }}</dt><dd>{{ $voucher->sourceBooking?->destination?->localizedName() ?? '-' }}</dd></div>
                                    <div><dt>{{ __('app.voucher_expires') }}</dt><dd>{{ $voucher->expires_at->translatedFormat('d M Y, H:i') }}</dd></div>
                                    <div><dt>{{ __('app.voucher_status') }}</dt><dd>{{ $status }}</dd></div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                    {{ $vouchers->links() }}
                @endif
            </div>
        </main>
    </div>
</section>
@endsection
