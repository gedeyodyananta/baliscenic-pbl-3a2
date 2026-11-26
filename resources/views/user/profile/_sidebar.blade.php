@php
    $active = $active ?? '';
    $unreadCount = $unreadCount ?? auth()->user()->unreadUserNotifications()->count();
@endphp

<aside class="usr-sidebar">
    <div class="usr-sidebar-identity">
        <div class="usr-avatar">
            @if(auth()->user()->photo)
                <img
                    src="{{ asset('storage/' . auth()->user()->photo) }}"
                    alt="{{ auth()->user()->name }}"
                    width="68"
                    height="68"
                >
            @else
                <div class="usr-avatar-placeholder">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
            @endif
        </div>
        <div class="usr-sidebar-user">
            <div class="usr-sidebar-name">{{ auth()->user()->name }}</div>
            <div class="usr-sidebar-email">{{ auth()->user()->email }}</div>
        </div>
    </div>

    <nav class="usr-nav" aria-label="{{ app()->getLocale() === 'id' ? 'Navigasi akun' : 'Account navigation' }}">
        <a href="{{ route('profile.index') }}"
           class="usr-nav-link {{ $active === 'profile' ? 'usr-nav-active' : '' }}"
           @if($active === 'profile') aria-current="page" @endif>
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <span class="usr-nav-label">{{ __('app.nav_profile') }}</span>
        </a>
        <a href="{{ route('profile.bookings') }}"
           class="usr-nav-link {{ $active === 'booking' ? 'usr-nav-active' : '' }}"
           @if($active === 'booking') aria-current="page" @endif>
            <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
            <span class="usr-nav-label">{{ __('app.nav_my_bookings') }}</span>
        </a>
        <a href="{{ route('notifications.index') }}"
           class="usr-nav-link {{ $active === 'user_notifications' ? 'usr-nav-active' : '' }}"
           @if($active === 'user_notifications') aria-current="page" @endif>
            <i class="fa-solid fa-bell" aria-hidden="true"></i>
            <span class="usr-nav-label">{{ __('app.nav_notifications') }}</span>
            @if($unreadCount > 0)
                <span class="usr-nav-badge"
                      aria-label="{{ $unreadCount }} {{ app()->getLocale() === 'id' ? 'notifikasi belum dibaca' : 'unread notifications' }}">
                    {{ $unreadCount }}
                </span>
            @endif
        </a>
        <a href="{{ route('profile.password') }}"
           class="usr-nav-link {{ $active === 'password' ? 'usr-nav-active' : '' }}"
           @if($active === 'password') aria-current="page" @endif>
            <i class="fa-solid fa-lock" aria-hidden="true"></i>
            <span class="usr-nav-label">
                {{ app()->getLocale() === 'id' ? 'Ganti Password' : 'Change Password' }}
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="usr-nav-link usr-nav-logout">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span class="usr-nav-label">{{ __('app.nav_logout') }}</span>
            </button>
        </form>
    </nav>
</aside>
