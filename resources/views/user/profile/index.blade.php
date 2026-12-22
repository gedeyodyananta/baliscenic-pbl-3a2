@extends('layouts.app')
@section('title', __('app.nav_profile') . ' | Bali Scenic')

@section('content')
<x-account-shell active="profile" :unread-count="$unreadNotificationCount" class="usr-profile-page">
            <header class="usr-account-intro flex items-center justify-between gap-7 max-[560px]:items-start max-[560px]:gap-4 min-w-0 p-[clamp(24px,4vw,36px)] max-[860px]:p-6 max-[560px]:p-[22px_20px] rounded-card text-[#F0EBE3]">
                <div class="min-w-0">
                    <h1 id="usr-account-page-title" class="m-0 text-[#F0EBE3] font-serif text-[clamp(30px,4vw,44px)]/[1.12] font-semibold [overflow-wrap:anywhere]">{{ $user->name }}</h1>
                    <p class="max-w-[48ch] mt-3 mb-0 text-[rgba(240,235,227,0.84)] font-sans text-[14px]/[1.7]">{{ __('app.account_intro') }}</p>
                </div>
                <div class="grid place-items-center w-[76px] h-[76px] flex-[0_0_76px] max-[560px]:w-[54px] max-[560px]:h-[54px] max-[560px]:basis-[54px] max-[560px]:text-[24px] overflow-hidden border border-bali-sage rounded-full bg-[rgba(240,235,227,0.1)] text-[#F0EBE3] font-serif text-[30px]" aria-hidden="true">
                    @if($user->photo)
                        <img class="w-full h-full object-cover" src="{{ asset('storage/' . $user->photo) }}" alt="">
                    @else
                        <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                </div>
            </header>

            <a href="{{ route('profile.bookings') }}" class="group flex items-center justify-between gap-5 p-[20px_24px] max-[560px]:p-[18px] rounded-card bg-primary text-[#F0EBE3] no-underline transition-colors duration-[180ms] ease-out motion-reduce:transition-none hover:bg-primary-dark hover:text-[#F0EBE3]">
                <span class="flex flex-col gap-1 min-w-0">
                    <strong class="font-sans text-[14px]/[1.4] font-bold">{{ __('app.account_booking_history') }}</strong>
                    <span class="text-[rgba(240,235,227,0.8)] font-sans text-[12px]/[1.6]">{{ __('app.account_booking_history_description') }}</span>
                </span>
                <i class="fa-solid fa-arrow-right flex-[0_0_auto] text-[16px] text-current transition-transform duration-[180ms] ease-out motion-reduce:transition-none group-hover:translate-x-[3px]" aria-hidden="true"></i>
            </a>

            <x-card tag="section" :title="__('app.account_personal_information')" title-id="usr-personal-information-title" aria-labelledby="usr-personal-information-title">
                <dl class="grid grid-cols-2 max-[560px]:grid-cols-1 gap-[22px_36px] max-[560px]:gap-y-[18px] m-0">
                    <div class="flex flex-col gap-[7px] min-w-0">
                        <dt class="text-[11px] font-bold tracking-[0.08em] uppercase text-charcoal-muted">{{ __('app.register_name') }}</dt>
                        <dd class="m-0 text-[14px] font-medium text-[#303030] [overflow-wrap:anywhere]">{{ $user->name }}</dd>
                    </div>
                    <div class="flex flex-col gap-[7px] min-w-0">
                        <dt class="text-[11px] font-bold tracking-[0.08em] uppercase text-charcoal-muted">{{ __('app.login_email') }}</dt>
                        <dd class="m-0 text-[14px] font-medium text-[#303030] [overflow-wrap:anywhere]">{{ $user->email }}</dd>
                    </div>
                    <div class="flex flex-col gap-[7px] min-w-0">
                        <dt class="text-[11px] font-bold tracking-[0.08em] uppercase text-charcoal-muted">{{ __('app.account_member_since') }}</dt>
                        <dd class="m-0 text-[14px] font-medium text-[#303030] [overflow-wrap:anywhere]">{{ $user->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('F Y') }}</dd>
                    </div>
                </dl>
            </x-card>
            <x-card tag="section" :title="__('app.account_settings')" title-id="usr-account-settings-title" header-class="mb-5" aria-labelledby="usr-account-settings-title">
                @php
                    $settingRowCls = 'group flex items-center justify-between gap-5 max-[560px]:gap-[10px] min-w-0 py-4 px-1 max-[560px]:py-[15px] max-[560px]:px-0 text-[#303030] no-underline transition-[color,transform] duration-[180ms] ease-out motion-reduce:transition-none hover:translate-x-1 hover:text-primary [&+&]:border-t [&+&]:border-[rgba(18,60,36,0.14)]';
                    $settingActionCls = 'inline-flex items-center gap-2 flex-[0_0_auto] text-primary font-sans text-[12px] font-bold [&_i]:text-current [&_i]:transition-transform [&_i]:duration-[180ms] [&_i]:ease-out motion-reduce:[&_i]:transition-none group-hover:[&_i]:translate-x-[3px]';
                @endphp
                <div class="flex flex-col">
                    <a href="{{ route('profile.edit') }}" class="{{ $settingRowCls }}">
                        <span class="flex flex-col gap-1 min-w-0">
                            <strong class="font-sans text-[14px]/[1.4] font-bold">{{ __('app.account_update_profile') }}</strong>
                            <span class="text-[#5A625C] font-sans text-[12px]/[1.6]">{{ __('app.account_update_profile_description') }}</span>
                        </span>
                        <span class="{{ $settingActionCls }}">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </a>
                    <a href="{{ route('profile.password') }}" class="{{ $settingRowCls }}">
                        <span class="flex flex-col gap-1 min-w-0">
                            <strong class="font-sans text-[14px]/[1.4] font-bold">{{ __('app.account_password') }}</strong>
                            <span class="text-[#5A625C] font-sans text-[12px]/[1.6]">{{ __('app.account_password_description') }}</span>
                        </span>
                        <span class="{{ $settingActionCls }}">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </span>
                    </a>
                    @foreach([
                        'saved-destinations.index' => 'app.saved_destinations_title',
                        'vouchers.index' => 'app.vouchers_title',
                        'notifications.index' => 'app.nav_notifications',
                    ] as $route => $label)
                        <a href="{{ route($route) }}" class="{{ $settingRowCls }} hidden max-[860px]:flex">
                            <span class="flex flex-col gap-1 min-w-0"><strong class="font-sans text-[14px]/[1.4] font-bold">{{ __($label) }}</strong></span>
                            <span class="{{ $settingActionCls }}">
                                @if($route === 'notifications.index' && $unreadNotificationCount > 0)
                                    <x-badge variant="count" aria-hidden="true">{{ $unreadNotificationCount }}</x-badge>
                                    <span class="sr-only">
                                        {{ $unreadNotificationCount }} {{ app()->getLocale() === 'id' ? 'notifikasi belum dibaca' : 'unread notifications' }}
                                    </span>
                                @endif
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </span>
                        </a>
                    @endforeach
                </div>
            </x-card>
</x-account-shell>
@endsection
