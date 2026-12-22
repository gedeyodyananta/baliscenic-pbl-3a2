@extends('layouts.app')
@section('title', __('app.review_form_title') . ' | Bali Scenic')

@section('content')
<x-account-shell active="booking" class="usr-review-page">
            @php
                $backUrl = $requestedBooking ? route('bookings.show', $requestedBooking->booking_code) : route('profile.bookings');
                $reviewDraft = old('comment', $booking?->review?->comment) ?? '';
                $reviewLimit = \App\Models\Review::COMMENT_LIMIT;
            @endphp
            @include('user.profile._page-heading', [
                'title' => __('app.review_form_title'),
                'backUrl' => $backUrl,
                'backLabel' => __('app.back'),
            ])

            <section class="usr-card usr-review-card" aria-labelledby="usr-account-page-title">
        @if($requestedBooking && !$booking)
            <x-alert variant="review-unavailable" role="status">
                @if($requestedBooking->reviewEligibilityState() === \App\Models\Booking::REVIEW_STATE_UPCOMING)
                    {{ __('app.review_unavailable_until_visit') }}
                @elseif($requestedBooking->reviewEligibilityState() === \App\Models\Booking::REVIEW_STATE_SUBMITTED)
                    {{ __('app.review_already_submitted') }}
                @else
                    {{ __('app.review_form_unavailable') }}
                @endif
            </x-alert>
        @elseif(!$booking && $reviewableBookings->isEmpty())
            <x-alert variant="review-unavailable" role="status">
                {{ __('app.review_form_empty') }}
            </x-alert>
        @else
            @if($booking)
                <h2 class="m-0 mb-1 text-[20px]/[1.35]">{{ $booking->destination?->name ?? __('app.booking_destination_unavailable') }}</h2>
                <p class="m-0 mb-4 text-[#5A625C] font-sans text-[13px]/[20px] [overflow-wrap:anywhere]">{{ __('app.booking_code') }}: {{ $booking->booking_code }}</p>
            @endif
            @if($booking?->review?->rejection_reason)
                <x-alert variant="error">{{ __('review.rejection_reason') }}: {{ $booking->review->rejection_reason }}</x-alert>
            @endif

            @if($errors->any())
                <x-alert variant="error" role="alert">
                    <ul>
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </x-alert>
            @endif

            <form method="POST" action="{{ route('reviews.store') }}" class="flex flex-col gap-[18px] usr-review-form" data-confirm-unsaved @if($errors->any()) data-restored-draft @endif>
                @csrf
                @if($booking)
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                @else
                    <x-form.field variant="account" for="booking_id" :label="__('app.review_form_booking_label')"
                                  :error="$errors->first('booking_id')" error-id="booking-id-error">
                        <x-form.select variant="account" id="booking_id" name="booking_id" required
                                       aria-invalid="{{ $errors->has('booking_id') ? 'true' : 'false' }}"
                                       :aria-describedby="$errors->has('booking_id') ? 'booking-id-error' : null">
                            <option value="">{{ __('app.review_form_select_booking') }}</option>
                            @foreach($reviewableBookings as $reviewableBooking)
                                <option value="{{ $reviewableBooking->id }}" @selected(old('booking_id') == $reviewableBooking->id)>
                                    {{ $reviewableBooking->booking_code }} · {{ $reviewableBooking->destination?->name ?? __('app.booking_destination_unavailable') }}
                                </option>
                            @endforeach
                        </x-form.select>
                    </x-form.field>
                @endif

                @include('user.reviews._rating', [
                    'field' => 'rating', 'label' => __('review.destination_rating'),
                    'selected' => $booking?->review?->rating,
                ])

                <x-form.field variant="account" for="comment" :label="__('app.review_form_comment')"
                              :error="$errors->first('comment')" error-id="comment-error">
                    <x-form.textarea variant="account" class="min-h-[140px]" id="comment" name="comment" rows="5" required
                                     :data-character-limit="$reviewLimit"
                                     :data-limit-message="__('app.review_form_comment_limit', ['limit' => $reviewLimit])"
                                     :placeholder="__('app.review_form_comment_placeholder')"
                                     aria-invalid="{{ $errors->has('comment') ? 'true' : 'false' }}"
                                     :aria-describedby="$errors->has('comment') ? 'comment-count comment-error' : 'comment-count'">{{ $reviewDraft }}</x-form.textarea>
                    <p id="comment-count" class="review-character-count"
                       data-count-format="{{ __('app.review_form_character_count') }}">{{ __('app.review_form_character_count', ['count' => mb_strlen(\Illuminate\Support\Str::trim(str_replace(["\r\n", "\r"], "\n", $reviewDraft))), 'limit' => $reviewLimit]) }}</p>
                    <x-slot:after>
                        <p class="m-0 text-[#5A625C] font-sans text-[13px]/[20px] [overflow-wrap:anywhere]">{{ __('review.publication_notice') }}</p>
                    </x-slot:after>
                </x-form.field>
                <p class="m-0 pl-[0.85rem] border-l-2 border-[var(--bs-secondary)] text-[var(--bs-on-surface-var)] text-[13px] leading-[20px]">
                    <strong class="block">{{ __('review.voucher_title') }}</strong>
                    <span>{{ __('review.voucher_summary') }}</span>
                </p>
                <p class="m-0 text-[#5A625C] font-sans text-[13px]/[20px] [overflow-wrap:anywhere]">{{ __('review.website_privacy') }}</p>
                @if(!$booking || $booking->system_feedback_exists)
                    <div>
                        <label class="flex items-center gap-[9px] min-h-[44px] m-0 text-on-surface font-sans text-[14px]/[20px] font-semibold cursor-pointer [&_input]:w-[15px] [&_input]:h-[15px] [&_input]:accent-primary [&_input]:shrink-0 [&_input]:cursor-pointer">
                            <input type="checkbox" name="update_website_feedback" value="1"
                                   aria-describedby="update-website-feedback-hint" @checked(old('update_website_feedback'))>
                            {{ __('review.update_website_feedback') }}
                        </label>
                        <p class="text-charcoal-muted font-sans text-[12px] leading-[1.5]" id="update-website-feedback-hint">
                            @unless($booking){{ __('review.website_rating_first_required') }}@endunless
                            {{ __('review.keep_website_feedback') }}
                        </p>
                    </div>
                @endif
                @include('user.reviews._rating', [
                    'field' => 'website_rating', 'label' => __('review.website_rating'),
                    'required' => $booking !== null && !$booking->system_feedback_exists,
                ])

                <x-form.field variant="account" for="website_comment" :label="__('review.website_comment')"
                              :error="$errors->first('website_comment')" error-id="website-comment-error">
                    <x-form.textarea variant="account" class="min-h-[140px]" id="website_comment" name="website_comment" rows="4" maxlength="2000"
                                     aria-invalid="{{ $errors->has('website_comment') ? 'true' : 'false' }}"
                                     :aria-describedby="$errors->has('website_comment') ? 'website-comment-error' : null">{{ old('website_comment') }}</x-form.textarea>
                </x-form.field>

                <details>
                    <summary class="py-3 min-h-[44px] cursor-pointer text-primary text-[14px]/[20px] font-semibold">{{ __('review.guidelines_and_terms') }}</summary>
                    <p class="m-0 text-[#5A625C] font-sans text-[13px]/[20px] [overflow-wrap:anywhere]">{{ __('review.guidelines') }}</p>
                    <p class="m-0 mt-2 text-[#5A625C] font-sans text-[13px]/[20px] [overflow-wrap:anywhere]">{{ __('app.review_reward_disclosure') }}</p>
                </details>
                <div class="flex gap-3 pt-2 max-[760px]:flex-col max-[760px]:[&>*]:w-full">
                    <x-button type="submit" variant="primary">{{ __('app.review_form_submit') }}</x-button>
                    <x-button :href="route('profile.bookings')" variant="outline" data-form-back>{{ __('app.review_form_cancel') }}</x-button>
                </div>
            </form>
            @endif
            </section>
</x-account-shell>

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

const reviewComment = document.querySelector('[data-character-limit]');
if (reviewComment) {
    const counter = document.getElementById('comment-count');
    const limit = Number(reviewComment.dataset.characterLimit);
    const invisible = @js(str_replace('\x{', '\u{', \Illuminate\Support\Str::INVISIBLE_CHARACTERS));
    const edgeSpace = new RegExp(`^[\\s\\u0085\\u0000${invisible}]+|[\\s\\u0085\\u0000${invisible}]+$`, 'gu');
    const updateCount = () => {
        const length = Array.from(reviewComment.value.replace(edgeSpace, '')).length;
        counter.textContent = counter.dataset.countFormat.replace(':count', () => length).replace(':limit', () => limit);
        counter.toggleAttribute('data-over-limit', length > limit);
        reviewComment.setCustomValidity(length > limit ? reviewComment.dataset.limitMessage : '');
    };
    reviewComment.addEventListener('input', updateCount);
    window.addEventListener('pageshow', updateCount);
    updateCount();
}
</script>
@endsection
