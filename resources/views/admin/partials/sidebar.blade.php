<aside class="adm-sidebar">
    <div class="adm-brand">
        <h1>BALI SCENIC</h1>
        <span>Management Console</span>
    </div>

    <nav class="adm-nav">
        <div class="adm-nav-section">Ikhtisar</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>

        <div class="adm-nav-section">Konten</div>
        <a href="{{ route('admin.destinations.index') }}" class="{{ request()->routeIs('admin.destinations.*') ? 'active' : '' }}">
            <i class="fa-solid fa-location-dot"></i> Destinasi
        </a>

        <div class="adm-nav-section">Operasi</div>
        <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-calendar-check"></i> Pemesanan
        </a>
        <a href="{{ route('admin.reviews.index') }}" class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
            <i class="fa-solid fa-star"></i> Ulasan
        </a>

        @if(auth()->user()->canManageUsers())
            <div class="adm-nav-section">Sistem</div>
            <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.index') ? 'active' : '' }}">
                <i class="fa-solid fa-gear"></i> Pengaturan
            </a>
            <a href="{{ route('admin.settings.payment') }}" class="{{ request()->routeIs('admin.settings.payment*') ? 'active' : '' }}">
                <i class="fa-solid fa-credit-card"></i> Payment Settings
            </a>
        @endif
    </nav>

    <div class="adm-sidebar-footer">
        <div class="adm-user-chip">
            <i class="fa-solid fa-user-tie" style="font-size:20px;color:var(--adm-accent);"></i>
            <div>
                <strong>{{ auth()->user()->name }}</strong>
                <small>{{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</small>
            </div>
        </div>
        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="adm-btn adm-btn-outline adm-btn-sm" style="width:100%;color:white;border-color:rgba(255,255,255,0.2);">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </button>
        </form>
    </div>
</aside>
