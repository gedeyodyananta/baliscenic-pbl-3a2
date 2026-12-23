@extends('layouts.app')
@section('title', __('app.my_bookings_title') . ' | Bali Scenic')

@section('content')
<x-account-shell active="booking" class="usr-bookings-page">
            @include('user.profile._page-heading', [
                'title' => __('app.my_bookings_title'),
                'backUrl' => route('profile.index'),
                'backLabel' => __('app.back'),
                'description' => __('app.my_bookings_intro'),
            ])

            <x-card tag="section" aria-labelledby="usr-account-page-title">

                @if($bookings->isEmpty())
                    <x-empty-state variant="account" heading-tag="h3"
                                   :title="__('app.my_bookings_empty_title')"
                                   :description="__('app.my_bookings_empty_description')">
                        <x-button :href="route('destinations.index')" variant="primary">
                            {{ __('app.my_bookings_explore_destinations') }}
                        </x-button>
                    </x-empty-state>
                @else
                    <div data-stationary-pagination="my-bookings" class="flex flex-col">
                        <div class="flex flex-col gap-[14px]">
                        @foreach($bookings as $booking)
                            @php
                                $reviewState = $booking->reviewEligibilityState();
                                $hasEticket = in_array($booking->status, [
                                    \App\Models\Booking::STATUS_PAID,
                                    \App\Models\Booking::STATUS_COMPLETED,
                                ], true) && $booking->hasVerifiedPayment();
                                $reviewActionPrimaryCls = 'inline-flex items-center justify-center min-h-[var(--task-action-min-height)] px-5 border border-[var(--task-primary)] rounded-[var(--task-control-radius)] bg-[var(--task-primary)] text-[var(--task-on-primary)] font-sans text-[14px]/[20px] font-bold text-center no-underline shadow-none transition-[background-color,border-color] duration-[180ms] ease-out motion-reduce:transition-none hover:border-primary-dark hover:bg-primary-dark hover:text-[#F0EBE3] active:border-[#001D12] active:bg-[#001D12]';
                                $reviewActionSecondaryCls = 'inline-flex items-center justify-center min-h-[var(--task-action-min-height)] px-0 border border-transparent rounded-[var(--task-control-radius)] bg-transparent text-primary font-sans text-[14px]/[20px] font-bold text-center underline underline-offset-[3px] shadow-none transition-[background-color,border-color] duration-[180ms] ease-out motion-reduce:transition-none hover:decoration-2 active:decoration-2';
                            @endphp
                            <article class="grid grid-cols-1 gap-[18px] py-6 first:pt-0 border-0 border-t border-[rgba(18,60,36,0.16)] first:border-t-0 rounded-none bg-transparent" aria-labelledby="booking-{{ $booking->id }}-title">
                                <div class="flex items-start justify-between gap-4 max-[560px]:flex-col max-[560px]:gap-[10px]">
                                    <div class="min-w-0">
                                        <h3 id="booking-{{ $booking->id }}-title" class="m-0 text-primary font-serif text-[22px]/[1.3] font-semibold [overflow-wrap:anywhere]">
                                            {{ $booking->destination?->localizedName() ?? __('app.booking_destination_unavailable') }}
                                        </h3>
                                        <p class="m-0 mb-1.5 text-[#5A625C] font-sans text-[12px]/[1.5] font-bold tracking-[0.1em] uppercase [overflow-wrap:anywhere]">{{ __('app.booking_code') }}: {{ $booking->booking_code }}</p>
                                    </div>
                                    <x-booking-status-badge :status="$booking->status" />
                                </div>

                                <dl class="grid grid-cols-3 max-[560px]:grid-cols-2 gap-4 m-0">
                                    <div class="min-w-0">
                                        <dt class="mb-[5px] text-[#5A625C] font-sans text-[12px]/[1.5] font-bold tracking-[0.08em] uppercase">{{ __('app.booking_visit_date') }}</dt>
                                        <dd class="m-0 text-[#303030] font-sans text-[13px]/[1.5] font-semibold [overflow-wrap:anywhere]">
                                            @if($booking->visit_date)
                                                {{ $booking->visit_date->locale(app()->getLocale())->translatedFormat('d M Y') }}
                                            @else
                                                {{ __('app.booking_date_unavailable') }}
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="min-w-0">
                                        <dt class="mb-[5px] text-[#5A625C] font-sans text-[12px]/[1.5] font-bold tracking-[0.08em] uppercase">{{ __('app.booking_num_tickets') }}</dt>
                                        <dd class="m-0 text-[#303030] font-sans text-[13px]/[1.5] font-semibold [overflow-wrap:anywhere]">{{ __('app.booking_ticket_count', ['count' => $booking->ticket_quantity]) }}</dd>
                                    </div>
                                    <div class="min-w-0 max-[560px]:col-span-full">
                                        <dt class="mb-[5px] text-[#5A625C] font-sans text-[12px]/[1.5] font-bold tracking-[0.08em] uppercase">{{ __('app.booking_total') }}</dt>
                                        <dd class="m-0 text-[#303030] font-sans text-[13px]/[1.5] font-semibold [overflow-wrap:anywhere]">{{ \App\Support\Rupiah::format($booking->total_amount) }}</dd>
                                    </div>
                                </dl>

                                @if($booking->payment_deadline && $booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT)
                                    <p class="m-0 text-[#735700] font-sans text-[12px]/[1.5]">
                                        {{ __('app.booking_payment_due', [
                                            'date' => $booking->payment_deadline->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y, H:i'),
                                        ]) }} WITA
                                    </p>
                                @endif

                                <div class="flex flex-wrap items-center gap-3">
                                    <x-button :href="route('bookings.show', $booking->booking_code)" :variant="$hasEticket ? 'pill-primary' : 'pill-outline'">
                                        <span>{{ $hasEticket ? __('app.booking_view_ticket') : __('app.booking_view_details') }}</span>
                                        <i data-lucide="arrow-right" aria-hidden="true"></i>
                                    </x-button>

                                    @if($booking->canBeCancelledByCustomer())
                                        <form method="POST" action="{{ route('bookings.cancel', $booking->booking_code) }}" class="inline" onsubmit="return confirm('{{ app()->getLocale() === 'id' ? 'Batalkan pemesanan ini?' : 'Cancel this booking?' }}')">
                                            @csrf
                                            <x-button type="submit" variant="cancel">
                                                {{ __('app.booking_cancel_action') }}
                                            </x-button>
                                        </form>
                                    @endif
                                </div>

                                @if($hasEticket || $booking->status === \App\Models\Booking::STATUS_COMPLETED)
                                <div class="flex items-center justify-between gap-3 max-[560px]:items-start max-[560px]:flex-col min-w-0 pt-[14px] border-t border-[rgba(18,60,36,0.12)]">
                                    @if($booking->review?->rejection_reason)
                                        <span class="flex-[0_0_auto] text-[#5A625C] font-sans text-[12px]/[1.5]">{{ __('review.rejected') }}</span>
                                        <p class="m-0 text-[#5A625C] font-sans text-[12px]/[1.6]">{{ __('review.rejection_reason') }}: {{ $booking->review->rejection_reason }}</p>
                                    @endif
                                    @if($reviewState === \App\Models\Booking::REVIEW_STATE_SUBMITTED)
                                        <p class="m-0 text-primary font-sans text-[12px]/[1.6] font-bold">
                                            {{ __('app.review_already_submitted') }}
                                        </p>
                                        <span class="flex-[0_0_auto] text-[#5A625C] font-sans text-[12px]/[1.5]">
                                            {{ __('review.'.($booking->review->moderationState() === 'unpublished'
                                                ? 'unpublished_status' : $booking->review->moderationState())) }}
                                        </span>
                                    @elseif($reviewState === \App\Models\Booking::REVIEW_STATE_ELIGIBLE)
                                        <a href="{{ route('reviews.create', ['booking_code' => $booking->booking_code]) }}"
                                           class="{{ $hasEticket ? $reviewActionSecondaryCls : $reviewActionPrimaryCls }}">
                                            {{ $booking->review ? __('review.edit_resubmit') : __('app.booking_write_review') }}
                                        </a>
                                    @elseif($reviewState === \App\Models\Booking::REVIEW_STATE_UPCOMING)
                                        <p class="m-0 text-[#5A625C] font-sans text-[12px]/[1.6]">{{ __('app.review_unavailable_until_visit') }}</p>
                                    @endif
                                    @if($booking->earnedVoucher)
                                        <a href="{{ route('vouchers.index') }}" class="{{ $hasEticket ? $reviewActionSecondaryCls : $reviewActionPrimaryCls }}">{{ __('review.view_vouchers') }}</a>
                                    @endif
                                </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                        @if($bookings->hasPages())
                            <nav class="dest-explore-pagination [--dest-forest:var(--bs-primary)] flex justify-center mt-auto pt-6 [&_nav]:flex-wrap [&_nav]:justify-center [&_button:focus-visible]:outline-3 [&_button:focus-visible]:outline-bali-forest [&_button:focus-visible]:outline-offset-3 [&_a:focus-visible]:outline-3 [&_a:focus-visible]:outline-bali-forest [&_a:focus-visible]:outline-offset-3" aria-label="{{ __('app.my_bookings_title') }}">
                                {{ $bookings->links('pagination::tailwind') }}
                            </nav>
                        @endif
                    </div>
                @endif
            </x-card>
</x-account-shell>
@endsection
