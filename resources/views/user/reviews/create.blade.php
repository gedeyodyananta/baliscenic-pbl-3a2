@extends('layouts.app')
@section('title', __('app.review_form_title') . ' | Bali Scenic')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section usr-account-page usr-review-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'booking'])

        <div class="usr-main">
            @include('user.profile._page-heading', [
                'title' => __('app.review_form_title'),
            ])

            <section class="usr-card usr-review-card" aria-labelledby="usr-account-page-title">
        @if($requestedBooking && !$booking)
            <div class="usr-review-unavailable" role="status">
                @if($requestedBooking->reviewEligibilityState() === \App\Models\Booking::REVIEW_STATE_UPCOMING)
                    {{ __('app.review_unavailable_until_visit') }}
                @elseif($requestedBooking->reviewEligibilityState() === \App\Models\Booking::REVIEW_STATE_SUBMITTED)
                    {{ __('app.review_already_submitted') }}
                @else
                    {{ __('app.review_form_unavailable') }}
                @endif
            </div>
            <a href="{{ route('profile.bookings') }}" class="usr-review-back">
                {{ __('app.review_form_cancel') }}
            </a>
        @elseif(!$booking && $reviewableBookings->isEmpty())
            <div class="usr-review-unavailable" role="status">
                {{ __('app.review_form_empty') }}
            </div>
            <a href="{{ route('profile.bookings') }}" class="usr-review-back">
                {{ __('app.review_form_cancel') }}
            </a>
        @else
            <p class="usr-review-intro">
                @if($booking)
                    {{ __('app.review_form_intro', ['destination' => $booking->destination?->name ?? __('app.booking_destination_unavailable')]) }}
                @else
                    {{ __('app.review_form_select_booking') }}
                @endif
            </p>
            @if($booking)
                <p class="usr-booking-code">{{ __('app.booking_code') }}: {{ $booking->booking_code }}</p>
            @endif
            <p class="usr-review-reward-note">{{ __('app.review_reward_disclosure') }}</p>

            @if($errors->any())
                <div class="usr-alert usr-alert-error" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('reviews.store') }}" class="usr-form usr-review-form">
                @csrf
                @if($booking)
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                @else
                    <div class="usr-form-group">
                        <label for="booking_id">{{ __('app.review_form_booking_label') }}</label>
                        <select id="booking_id" name="booking_id" class="usr-select" required
                                aria-invalid="{{ $errors->has('booking_id') ? 'true' : 'false' }}"
                                @if($errors->has('booking_id')) aria-describedby="booking-id-error" @endif>
                            <option value="">{{ __('app.review_form_select_booking') }}</option>
                            @foreach($reviewableBookings as $reviewableBooking)
                                <option value="{{ $reviewableBooking->id }}" @selected(old('booking_id') == $reviewableBooking->id)>
                                    {{ $reviewableBooking->booking_code }} · {{ $reviewableBooking->destination?->name ?? __('app.booking_destination_unavailable') }}
                                </option>
                            @endforeach
                        </select>
                        @error('booking_id')<span class="usr-error" id="booking-id-error">{{ $message }}</span>@enderror
                    </div>
                @endif

                <fieldset class="usr-form-group usr-rating-fieldset"
                          @if($errors->has('rating')) aria-describedby="rating-error" @endif>
                    <legend>{{ __('app.review_form_rating') }}</legend>
                    <div class="usr-rating-options">
                        @for($rating = 1; $rating <= 5; $rating++)
                            <label class="usr-rating-option">
                                <input class="sr-only" type="radio" name="rating" value="{{ $rating }}"
                                       @checked(old('rating') == $rating) required
                                       aria-label="{{ __('app.review_rating_option', ['count' => $rating]) }}">
                                <i class="fa-solid fa-star usr-rating-star" data-star="{{ $rating }}" aria-hidden="true"></i>
                                <span>{{ $rating }}</span>
                            </label>
                        @endfor
                    </div>
                    @error('rating')<span class="usr-error" id="rating-error">{{ $message }}</span>@enderror
                </fieldset>

                <div class="usr-form-group">
                    <label for="comment">{{ __('app.review_form_comment') }}</label>
                    <textarea id="comment" name="comment" rows="5" maxlength="2000"
                              placeholder="{{ __('app.review_form_comment_placeholder') }}"
                              aria-invalid="{{ $errors->has('comment') ? 'true' : 'false' }}"
                              @if($errors->has('comment')) aria-describedby="comment-error" @endif>{{ old('comment') }}</textarea>
                    <span class="usr-form-hint">{{ __('app.review_form_comment_limit') }}</span>
                    @error('comment')<span class="usr-error" id="comment-error">{{ $message }}</span>@enderror
                </div>

                <div class="usr-form-actions">
                    <button type="submit" class="btn btn-gold">{{ __('app.review_form_submit') }}</button>
                    <a href="{{ route('profile.bookings') }}" class="btn btn-outline">{{ __('app.review_form_cancel') }}</a>
                </div>
            </form>
            @endif
            </section>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('input[name="rating"]').forEach((radio) => {
    radio.addEventListener('change', function() {
        const selectedRating = Number(this.value);
        document.querySelectorAll('[data-star]').forEach((star) => {
            star.classList.toggle('is-selected', Number(star.dataset.star) <= selectedRating);
        });
        document.querySelectorAll('.usr-rating-option').forEach((option) => {
            option.classList.toggle('is-selected', option.contains(this));
        });
    });
});

const selectedRating = document.querySelector('input[name="rating"]:checked');
if (selectedRating) selectedRating.dispatchEvent(new Event('change'));
</script>
@endsection
