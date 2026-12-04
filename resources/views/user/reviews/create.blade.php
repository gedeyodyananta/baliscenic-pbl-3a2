@extends('layouts.app')
@section('title', __('app.review_form_title') . ' | Bali Scenic')
@section('styles')
<x-stylesheet file="customer-area.css" />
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
            @if($booking)
                <h2 class="usr-review-destination">{{ $booking->destination?->name ?? __('app.booking_destination_unavailable') }}</h2>
                <p class="usr-review-disclosure">{{ __('app.booking_code') }}: {{ $booking->booking_code }}</p>
            @endif
            @if($booking?->review?->rejection_reason)
                <p class="usr-alert usr-alert-error">{{ __('review.rejection_reason') }}: {{ $booking->review->rejection_reason }}</p>
            @endif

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

                @include('user.reviews._rating', [
                    'field' => 'rating', 'label' => __('review.destination_rating'),
                    'selected' => $booking?->review?->rating,
                ])

                <div class="usr-form-group">
                    <label for="comment">{{ __('app.review_form_comment') }}</label>
                    <textarea id="comment" name="comment" rows="5" maxlength="2000" required
                              placeholder="{{ __('app.review_form_comment_placeholder') }}"
                              aria-invalid="{{ $errors->has('comment') ? 'true' : 'false' }}"
                              @if($errors->has('comment')) aria-describedby="comment-error" @endif>{{ old('comment', $booking?->review?->comment) }}</textarea>
                    <span class="usr-form-hint">{{ __('app.review_form_comment_limit') }}</span>
                    @error('comment')<span class="usr-error" id="comment-error">{{ $message }}</span>@enderror
                    <p class="usr-review-disclosure">{{ __('review.publication_notice') }}</p>
                </div>
                <p class="usr-review-reward-note">
                    <strong>{{ __('review.voucher_title') }}</strong>
                    <span>{{ __('review.voucher_summary') }}</span>
                </p>
                <p class="usr-review-disclosure">{{ __('review.website_privacy') }}</p>
                @if(!$booking || $booking->system_feedback_exists)
                    <div>
                        <label class="bk-terms">
                            <input type="checkbox" name="update_website_feedback" value="1"
                                   aria-describedby="update-website-feedback-hint" @checked(old('update_website_feedback'))>
                            {{ __('review.update_website_feedback') }}
                        </label>
                        <p class="usr-form-hint" id="update-website-feedback-hint">
                            @unless($booking){{ __('review.website_rating_first_required') }}@endunless
                            {{ __('review.keep_website_feedback') }}
                        </p>
                    </div>
                @endif
                @include('user.reviews._rating', [
                    'field' => 'website_rating', 'label' => __('review.website_rating'),
                    'required' => $booking !== null && !$booking->system_feedback_exists,
                ])

                <div class="usr-form-group">
                    <label for="website_comment">{{ __('review.website_comment') }}</label>
                    <textarea id="website_comment" name="website_comment" rows="4" maxlength="2000"
                              aria-invalid="{{ $errors->has('website_comment') ? 'true' : 'false' }}"
                              @if($errors->has('website_comment')) aria-describedby="website-comment-error" @endif>{{ old('website_comment') }}</textarea>
                    @error('website_comment')<span class="usr-error" id="website-comment-error">{{ $message }}</span>@enderror
                </div>

                <details class="usr-review-terms">
                    <summary>{{ __('review.guidelines_and_terms') }}</summary>
                    <p class="usr-review-disclosure">{{ __('review.guidelines') }}</p>
                    <p class="usr-review-disclosure">{{ __('app.review_reward_disclosure') }}</p>
                </details>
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
document.querySelectorAll('.usr-rating-fieldset input[type="radio"]').forEach((radio) => {
    radio.addEventListener('change', function() {
        const fieldset = this.closest('fieldset');
        const selectedRating = Number(this.value);
        fieldset.querySelectorAll('[data-star]').forEach((star) => {
            star.classList.toggle('is-selected', Number(star.dataset.star) <= selectedRating);
        });
        fieldset.querySelectorAll('.usr-rating-option').forEach((option) => {
            option.classList.toggle('is-selected', option.contains(this));
        });
    });
});

document.querySelectorAll('.usr-rating-fieldset input:checked').forEach((radio) => {
    radio.dispatchEvent(new Event('change'));
});
</script>
@endsection
