@php
    $active = $active ?? '';
    $unreadCount = $unreadCount ?? auth()->user()->notifikasiBelumDibaca()->count();
@endphp

<aside class="usr-sidebar">
    <div class="usr-sidebar-identity">
        <div class="usr-avatar">
            @if(auth()->user()->foto_profil)
                <img
                    src="{{ asset('storage/' . auth()->user()->foto_profil) }}"
                    alt="{{ auth()->user()->nama }}"
                    width="68"
                    height="68"
                >
            @else
                <div class="usr-avatar-placeholder">
                    {{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}
                </div>
            @endif
        </div>
        <div class="usr-sidebar-user">
            <div class="usr-sidebar-name">{{ auth()->user()->nama }}</div>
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
        <a href="{{ route('profile.pemesanan') }}"
           class="usr-nav-link {{ $active === 'pemesanan' ? 'usr-nav-active' : '' }}"
           @if($active === 'pemesanan') aria-current="page" @endif>
            <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
            <span class="usr-nav-label">{{ __('app.nav_my_bookings') }}</span>
        </a>
        <a href="{{ route('notifikasi.index') }}"
           class="usr-nav-link {{ $active === 'notifikasi' ? 'usr-nav-active' : '' }}"
           @if($active === 'notifikasi') aria-current="page" @endif>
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
