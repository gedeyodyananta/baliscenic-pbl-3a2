@extends('layouts.app')
@section('title', __('app.my_bookings_title') . ' | Bali Scenic')
@section('styles')
<x-stylesheet file="customer-area.css" />
@endsection

@section('content')
<section class="usr-section usr-account-page usr-bookings-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'booking'])

        <div class="usr-main">
            @include('user.profile._page-heading', [
                'title' => __('app.my_bookings_title'),
                'description' => __('app.my_bookings_intro'),
            ])

            <section class="usr-card usr-bookings-card" aria-labelledby="usr-account-page-title">

                @if($bookings->isEmpty())
                    <div class="usr-empty">
                        <h3>{{ __('app.my_bookings_empty_title') }}</h3>
                        <p>{{ __('app.my_bookings_empty_description') }}</p>
                        <a href="{{ route('destinations.index') }}" class="btn btn-gold usr-bookings-cta">
                            {{ __('app.my_bookings_explore_destinations') }}
                        </a>
                    </div>
                @else
                    <div class="usr-bookings-list">
                        @foreach($bookings as $booking)
                            @php
                                $reviewState = $booking->reviewEligibilityState();
                                $hasEticket = in_array($booking->status, [
                                    \App\Models\Booking::STATUS_PAID,
                                    \App\Models\Booking::STATUS_COMPLETED,
                                ], true) && $booking->hasVerifiedPayment();
                            @endphp
                            <article class="usr-booking-item" aria-labelledby="booking-{{ $booking->id }}-title">
                                <div class="usr-booking-heading">
                                    <div class="usr-booking-title">
                                        <h3 id="booking-{{ $booking->id }}-title">
                                            {{ $booking->destination?->localizedName() ?? __('app.booking_destination_unavailable') }}
                                        </h3>
                                        <p class="usr-booking-code">{{ __('app.booking_code') }}: {{ $booking->booking_code }}</p>
                                    </div>
                                    <x-booking-status-badge :status="$booking->status" />
                                </div>

                                <dl class="usr-booking-meta">
                                    <div>
                                        <dt>{{ __('app.booking_visit_date') }}</dt>
                                        <dd>
                                            @if($booking->visit_date)
                                                {{ $booking->visit_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                            @else
                                                {{ __('app.booking_date_unavailable') }}
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>{{ __('app.booking_num_tickets') }}</dt>
                                        <dd>{{ __('app.booking_ticket_count', ['count' => $booking->ticket_quantity]) }}</dd>
                                    </div>
                                    <div>
                                        <dt>{{ __('app.booking_total') }}</dt>
                                        <dd>{{ \App\Support\Rupiah::format($booking->total_amount) }}</dd>
                                    </div>
                                </dl>

                                @if($booking->payment_deadline && $booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT)
                                    <p class="usr-booking-deadline">
                                        {{ __('app.booking_payment_due', [
                                            'date' => $booking->payment_deadline->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y, H:i'),
                                        ]) }} WITA
                                    </p>
                                @endif

                                <div class="usr-booking-actions">
                                    <a href="{{ route('bookings.show', $booking->booking_code) }}"
                                       @class(['usr-bookings-detail', 'usr-bookings-detail--ticket' => $hasEticket])>
                                        <span>{{ $hasEticket ? __('app.booking_view_ticket') : __('app.booking_view_details') }}</span>
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>

                                    @if($booking->canBeCancelledByCustomer())
                                        <form method="POST" action="{{ route('bookings.cancel', $booking->booking_code) }}" style="display: inline;" onsubmit="return confirm('{{ app()->getLocale() === 'id' ? 'Batalkan pemesanan ini?' : 'Cancel this booking?' }}')">
                                            @csrf
                                            <button type="submit" class="usr-booking-cancel">
                                                {{ __('app.booking_cancel_action') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if($hasEticket || $booking->status === \App\Models\Booking::STATUS_COMPLETED)
                                <div @class(['usr-booking-review', 'usr-booking-review--secondary' => $hasEticket])>
                                    @if($booking->review?->rejection_reason)
                                        <span class="usr-review-moderation">{{ __('review.rejected') }}</span>
                                        <p class="usr-review-state">{{ __('review.rejection_reason') }}: {{ $booking->review->rejection_reason }}</p>
                                    @endif
                                    @if($reviewState === \App\Models\Booking::REVIEW_STATE_SUBMITTED)
                                        <p class="usr-review-state usr-review-state--submitted">
                                            {{ __('app.review_already_submitted') }}
                                        </p>
                                        <span class="usr-review-moderation">
                                            {{ __('review.'.($booking->review->moderationState() === 'unpublished'
                                                ? 'unpublished_status' : $booking->review->moderationState())) }}
                                        </span>
                                    @elseif($reviewState === \App\Models\Booking::REVIEW_STATE_ELIGIBLE)
                                        <a href="{{ route('reviews.create', ['booking_code' => $booking->booking_code]) }}"
                                           class="usr-review-action">
                                            {{ $booking->review ? __('review.edit_resubmit') : __('app.booking_write_review') }}
                                        </a>
                                    @elseif($reviewState === \App\Models\Booking::REVIEW_STATE_UPCOMING)
                                        <p class="usr-review-state">{{ __('app.review_unavailable_until_visit') }}</p>
                                    @endif
                                    @if($booking->earnedVoucher)
                                        <a href="{{ route('vouchers.index') }}" class="usr-review-action">{{ __('review.view_vouchers') }}</a>
                                    @endif
                                </div>
                                @endif
                            </article>
                        @endforeach
                    </div>

                    <div class="usr-bookings-pagination">{{ $bookings->links() }}</div>
                @endif
            </section>
        </div>
    </div>
</section>
@endsection
