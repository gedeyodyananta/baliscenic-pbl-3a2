<aside class="usr-sidebar">
    <div class="usr-avatar">
        @if(auth()->user()->photo)
            <img src="{{ asset('storage/' . auth()->user()->photo) }}" alt="{{ auth()->user()->name }}">
        @else
            <div class="usr-avatar-placeholder">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
        @endif
    </div>
    <div class="usr-sidebar-name">{{ auth()->user()->name }}</div>
    <div class="usr-sidebar-email">{{ auth()->user()->email }}</div>

    <nav class="usr-nav">
        <a href="{{ route('profile.index') }}" class="usr-nav-link {{ ($active ?? '') === 'profile' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-user"></i> Profil
        </a>
        <a href="{{ route('profile.pemesanan') }}" class="usr-nav-link {{ ($active ?? '') === 'pemesanan' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-calendar-check"></i> Pemesanan Saya
        </a>
        <a href="{{ route('notifikasi.index') }}" class="usr-nav-link {{ ($active ?? '') === 'notifikasi' ? 'usr-nav-active' : '' }}" style="position:relative;">
            <i class="fa-solid fa-bell"></i> Notifikasi
            @php $unread = auth()->user()->notifikasi()->where('sudah_dibaca', false)->count(); @endphp
            @if($unread > 0)
                <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:var(--accent);color:white;border-radius:999px;font-size:10px;font-weight:700;padding:1px 7px;">{{ $unread }}</span>
            @endif
        </a>
        <a href="{{ route('wishlist.index') }}" class="usr-nav-link {{ ($active ?? '') === 'wishlist' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-heart"></i> Wishlist
        </a>
        <a href="{{ route('profile.password') }}" class="usr-nav-link {{ ($active ?? '') === 'password' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-lock"></i> Ganti Password
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="usr-nav-link usr-nav-logout">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </button>
        </form>
    </nav>
</aside>
