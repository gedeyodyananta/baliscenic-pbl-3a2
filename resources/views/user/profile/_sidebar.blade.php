@php
    $active = $active ?? '';
    $unreadCount = $unreadCount ?? auth()->user()->unreadUserNotifications()->count();
    $linkBase = 'flex items-center gap-[10px] min-h-[44px] py-[10px] px-3 max-[560px]:p-[10px] rounded-[10px] font-sans text-[13px] font-medium leading-[1.35] text-charcoal no-underline transition-[background-color,color] duration-150 ease-out motion-reduce:transition-none hover:bg-[rgba(23,69,47,0.06)] hover:text-primary active:bg-[rgba(23,69,47,0.12)] [&_i]:w-4 [&_i]:text-[13px] [&_i]:shrink-0';
    $linkIdle = 'text-charcoal [&_i]:text-charcoal-muted hover:[&_i]:text-primary';
    $linkActive = 'bg-[rgba(23,69,47,0.14)] text-primary font-bold shadow-[inset_0_0_0_2px_var(--bs-primary)] [&_i]:!text-primary usr-nav-active';
@endphp

<aside class="usr-sidebar">
    <div class="flex flex-col items-center mb-[18px] text-center max-[860px]:hidden">
        <div class="w-16 h-16 rounded-full overflow-hidden mb-3 border-2 border-[rgba(23,69,47,0.16)] bg-bali-warm-ivory flex items-center justify-center">
            @if(auth()->user()->photo)
                <img
                    class="w-full h-full object-cover"
                    src="{{ asset('storage/' . auth()->user()->photo) }}"
                    alt="{{ auth()->user()->name }}"
                    width="68"
                    height="68"
                >
            @else
                <div class="w-full h-full bg-primary text-white font-serif text-[26px] font-bold flex items-center justify-center">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
            @endif
        </div>
        <div class="w-full min-w-0">
            <div class="font-sans text-[15px] font-bold leading-[1.4] text-[#303030] [overflow-wrap:anywhere]">{{ auth()->user()->name }}</div>
            <div class="font-sans text-[12px] leading-[1.45] text-charcoal-muted break-normal [overflow-wrap:anywhere] mb-0">{{ auth()->user()->email }}</div>
        </div>
    </div>

    <nav id="customerAccountNav" class="flex flex-col gap-1 max-[860px]:grid max-[860px]:grid-cols-2 max-[860px]:gap-2 max-[860px]:py-2 max-[360px]:grid-cols-1" aria-label="{{ __('app.account_navigation') }}">
        <a href="{{ route('profile.index') }}"
           class="{{ $linkBase }} {{ $active === 'profile' ? $linkActive : $linkIdle }}"
           @if($active === 'profile') aria-current="page" @endif>
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.nav_profile') }}</span>
        </a>
        <a href="{{ route('profile.bookings') }}"
           class="{{ $linkBase }} {{ $active === 'booking' ? $linkActive : $linkIdle }}"
           @if($active === 'booking') aria-current="page" @endif>
            <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.nav_my_bookings') }}</span>
        </a>
        <a href="{{ route('saved-destinations.index') }}"
           class="{{ $linkBase }} {{ $active === 'saved_destinations' ? $linkActive : $linkIdle }}"
           @if($active === 'saved_destinations') aria-current="page" @endif>
            <i class="fa-solid fa-heart" aria-hidden="true"></i>
            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.saved_destinations_title') }}</span>
        </a>
        <a href="{{ route('vouchers.index') }}"
           class="{{ $linkBase }} {{ $active === 'vouchers' ? $linkActive : $linkIdle }}"
           @if($active === 'vouchers') aria-current="page" @endif>
            <i class="fa-solid fa-ticket" aria-hidden="true"></i>
            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.vouchers_title') }}</span>
        </a>
        <a href="{{ route('notifications.index') }}"
           class="{{ $linkBase }} {{ $active === 'user_notifications' ? $linkActive : $linkIdle }}"
           @if($active === 'user_notifications') aria-current="page" @endif>
            <i class="fa-solid fa-bell" aria-hidden="true"></i>
            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.nav_notifications') }}</span>
            @if($unreadCount > 0)
                <x-badge variant="count" class="ml-auto"
                      aria-label="{{ $unreadCount }} {{ app()->getLocale() === 'id' ? 'notifikasi belum dibaca' : 'unread notifications' }}">
                    {{ $unreadCount }}
                </x-badge>
            @endif
        </a>
        <a href="{{ route('profile.password') }}"
           class="{{ $linkBase }} {{ $active === 'password' ? $linkActive : $linkIdle }}"
           @if($active === 'password') aria-current="page" @endif>
            <i class="fa-solid fa-lock" aria-hidden="true"></i>
            <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.account_password') }}</span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="max-[860px]:col-span-full max-[360px]:col-auto">
            @csrf
            <button type="submit" class="{{ $linkBase }} w-full border-0 bg-transparent text-left text-[#b91c1c] mt-2 pt-[14px] border-t border-[var(--bs-outline)] max-[560px]:border-t-0 max-[560px]:mt-0 max-[560px]:pt-[10px] hover:bg-[#fef2f2] hover:text-[#991b1b] [&_i]:!text-[#b91c1c]">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span class="min-w-0 [overflow-wrap:anywhere]">{{ __('app.nav_logout') }}</span>
            </button>
        </form>
    </nav>
</aside>
