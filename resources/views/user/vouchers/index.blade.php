@extends('layouts.app')

@section('title', __('app.vouchers_title') . ' | Bali Scenic')

@section('content')
<x-account-shell active="vouchers">
            @include('user.profile._page-heading', [
                'title' => __('app.vouchers_title'),
                'backUrl' => route('profile.index'),
                'backLabel' => __('app.back'),
                'description' => __('app.vouchers_intro'),
            ])

            <x-card>
                @if($vouchers->isEmpty())
                    <x-empty-state variant="account" icon="ticket"
                                   :title="__('app.vouchers_empty_title')"
                                   :description="__('app.vouchers_empty_body')">
                        <x-button :href="route('profile.bookings')" variant="primary">{{ __('app.nav_my_bookings') }}</x-button>
                    </x-empty-state>
                @else
                    <div data-stationary-pagination="vouchers" class="flex flex-col {{ $vouchers->hasPages() ? 'min-h-[660px] max-[640px]:min-h-[900px]' : '' }}">
                        <div class="grid gap-4">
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
                                <article class="grid grid-cols-1 min-[761px]:grid-cols-[minmax(170px,0.75fr)_minmax(0,1.25fr)] gap-4 min-[761px]:gap-6 py-5 first:pt-0 border-b border-[var(--bs-outline,#dedbd2)] {{ $vouchers->hasPages() ? 'min-h-[118px] max-[640px]:min-h-[164px]' : '' }}">
                                    <div>
                                        <p class="m-0 mb-[0.35rem] text-[var(--bs-on-surface-var)] text-[0.75rem] font-bold tracking-[0.08em] uppercase">{{ $status }}</p>
                                        <h2 class="m-0 font-serif text-[1.5rem]/[1.2] font-semibold">3% {{ __('app.voucher_discount') }}</h2>
                                    </div>
                                    <dl class="grid gap-[0.65rem] m-0">
                                        <div class="grid grid-cols-[minmax(110px,0.45fr)_1fr] gap-3"><dt class="text-[var(--bs-on-surface-var)] text-[0.78rem]">{{ __('app.voucher_earned_from') }}</dt><dd class="m-0 text-[0.84rem] font-semibold">{{ $voucher->sourceBooking?->destination?->localizedName() ?? '-' }}</dd></div>
                                        @php
                                            $expires = $voucher->expires_at->timezone(\App\Support\BaliTime::TIMEZONE);
                                        @endphp
                                        <div class="grid grid-cols-[minmax(110px,0.45fr)_1fr] gap-3">
                                            <dt class="text-[var(--bs-on-surface-var)] text-[0.78rem]">{{ __('app.voucher_expires') }}</dt>
                                            <dd class="m-0 text-[0.84rem] font-semibold"><time datetime="{{ $expires->toIso8601String() }}">{{ $expires->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }} WITA</time></dd>
                                        </div>
                                    </dl>
                                </article>
                            @endforeach
                        </div>
                        @if($vouchers->hasPages())
                            <nav class="dest-explore-pagination [--dest-forest:var(--bs-primary)] flex justify-center mt-auto pt-6 [&_nav]:flex-wrap [&_nav]:justify-center [&_button:focus-visible]:outline-3 [&_button:focus-visible]:outline-bali-forest [&_button:focus-visible]:outline-offset-3 [&_a:focus-visible]:outline-3 [&_a:focus-visible]:outline-bali-forest [&_a:focus-visible]:outline-offset-3" aria-label="{{ __('app.vouchers_title') }}">
                                {{ $vouchers->links('pagination::tailwind') }}
                            </nav>
                        @endif
                    </div>
                @endif
            </x-card>
</x-account-shell>
@endsection
