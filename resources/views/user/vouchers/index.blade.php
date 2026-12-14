@extends('layouts.app')

@section('title', __('app.vouchers_title') . ' | Bali Scenic')
@section('styles')
    <x-stylesheet file="customer-area.css" />
@endsection

@section('content')
<section class="usr-section usr-account-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'vouchers'])
        <div class="usr-main">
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
                                $status = $voucher->isRevoked()
                                    ? __('review.reward_revoked')
                                    : ($voucher->redeemed_at
                                    ? __('app.voucher_status_used')
                                    : ($voucher->current_booking_id
                                        ? __('app.voucher_status_reserved')
                                        : (! $voucher->expires_at->isFuture() ? __('app.voucher_status_expired') : __('app.voucher_status_available'))));
                            @endphp
                            <article class="usr-voucher">
                                <div>
                                    <p class="usr-voucher-label">{{ $status }}</p>
                                    <h2>3% {{ __('app.voucher_discount') }}</h2>
                                </div>
                                <dl>
                                    <div><dt>{{ __('app.voucher_earned_from') }}</dt><dd>{{ $voucher->sourceBooking?->destination?->localizedName() ?? '-' }}</dd></div>
                                    @php
                                        $expires = $voucher->expires_at->timezone(\App\Support\BaliTime::TIMEZONE);
                                    @endphp
                                    <div>
                                        <dt>{{ __('app.voucher_expires') }}</dt>
                                        <dd><time datetime="{{ $expires->toIso8601String() }}">{{ $expires->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WITA</time></dd>
                                    </div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                    {{ $vouchers->links() }}
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
