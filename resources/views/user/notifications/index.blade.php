@extends('layouts.app')
@section('title', __('app.nav_notifications') . ' | Bali Scenic')
@section('tab_title', __('app.nav_notifications'))

@section('content')
<x-account-shell active="user_notifications">
            @include('user.profile._page-heading', [
                'title' => __('app.nav_notifications'),
                'backUrl' => route('profile.index'),
                'backLabel' => __('app.back'),
            ])

            <x-card tag="section" aria-labelledby="usr-account-page-title">
                @if($notifications->isEmpty())
                    <x-empty-state variant="account" icon="bell-off" heading-tag="h3"
                                   :title="__('app.notifications_empty_title')"
                                   :description="__('app.notifications_empty_description')" />
                @else
                    <div data-stationary-pagination="notifications" class="flex flex-col {{ $notifications->hasPages() ? 'min-h-[660px] max-[640px]:min-h-[900px]' : '' }}">
                        <ul class="flex flex-col m-0 p-0 list-none">
                            @foreach($notifications as $notif)
                                @php($text = $notif->localizedText())
                                <li class="py-4 first:pt-0 border-b border-[var(--bs-outline)] {{ $notifications->hasPages() ? 'min-h-[118px] max-[640px]:min-h-[164px]' : '' }} {{ $notif->is_read ? '' : 'px-3 rounded-[8px] bg-[color-mix(in_srgb,var(--color-bali-sage)_18%,var(--bs-surface))]' }}">
                                    <div class="min-w-0 wrap-anywhere">
                                        <header class="flex items-baseline flex-wrap justify-between gap-[2px_16px] max-[640px]:gap-[2px_12px] mb-1">
                                            <h2 class="flex items-baseline gap-[7px] m-0 text-on-surface font-sans text-[14px]/[1.5] {{ $notif->is_read ? 'font-[650]' : 'font-bold' }} [overflow-wrap:anywhere]">
                                                @if(!$notif->is_read)
                                                    <span class="w-2 h-2 flex-[0_0_8px] self-center rounded-full bg-bali-forest" aria-hidden="true"></span>
                                                    <span class="sr-only">{{ __('app.notifications_unread') }}</span>
                                                @endif
                                                {{ $text['title'] }}
                                            </h2>
                                            <time class="flex-none text-charcoal-muted font-sans text-[12px] leading-[1.5] whitespace-nowrap" datetime="{{ $notif->created_at->toIso8601String() }}">
                                                {{ $notif->created_at->locale(app()->getLocale())->diffForHumans() }}
                                            </time>
                                        </header>
                                        <p class="m-0 text-charcoal-muted font-sans text-[14px] leading-[1.55]">{{ $text['message'] }}</p>
                                        @if($notif->booking)
                                            @php($invitation = $notif->review_invitation_booking_id !== null)
                                            <a class="inline-flex items-center gap-1.5 mt-1 max-[640px]:min-h-[44px] text-primary font-sans text-[13px]/[1.4] font-semibold [overflow-wrap:anywhere]"
                                               href="{{ $invitation
                                                   ? route('reviews.create', ['booking_code' => $notif->booking->booking_code])
                                                   : route('bookings.show', $notif->booking->booking_code) }}">
                                                {{ __('notification.'.($invitation ? 'write_review' : 'view_booking')) }}
                                                <span aria-hidden="true">→</span>
                                            </a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if($notifications->hasPages())
                            <nav class="dest-explore-pagination [--dest-forest:var(--bs-primary)] flex justify-center mt-auto pt-6 [&_nav]:flex-wrap [&_nav]:justify-center [&_button:focus-visible]:outline-3 [&_button:focus-visible]:outline-bali-forest [&_button:focus-visible]:outline-offset-3 [&_a:focus-visible]:outline-3 [&_a:focus-visible]:outline-bali-forest [&_a:focus-visible]:outline-offset-3" aria-label="{{ __('app.nav_notifications') }}">
                                {{ $notifications->links('pagination::tailwind') }}
                            </nav>
                        @endif
                    </div>
                @endif
            </x-card>
</x-account-shell>
@endsection
