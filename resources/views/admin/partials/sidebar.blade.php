<aside class="adm-sidebar">
    <div class="adm-brand">
        <h1>Avondora</h1>
        <span>Admin Panel</span>
    </div>

    <nav class="adm-nav">
        <div class="adm-nav-section">Overview</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>

        <div class="adm-nav-section">Content</div>
        <a href="{{ route('admin.tours.index') }}" class="{{ request()->routeIs('admin.tours.*') ? 'active' : '' }}">
            <i class="fa-solid fa-route"></i> Multi-Day Tours
        </a>
        <a href="{{ route('admin.day-tours.index') }}" class="{{ request()->routeIs('admin.day-tours.*') ? 'active' : '' }}">
            <i class="fa-solid fa-sun"></i> Day Tours
        </a>
        <a href="{{ route('admin.destinations.index') }}" class="{{ request()->routeIs('admin.destinations.*') ? 'active' : '' }}">
            <i class="fa-solid fa-location-dot"></i> Destinations
        </a>
        <a href="{{ route('admin.gallery.index') }}" class="{{ request()->routeIs('admin.gallery.*') ? 'active' : '' }}">
            <i class="fa-solid fa-images"></i> Gallery
        </a>
        <a href="{{ route('admin.ulasan.index') }}" class="{{ request()->routeIs('admin.ulasan.*') ? 'active' : '' }}">
            <i class="fa-solid fa-star"></i> Ulasan
        </a>
        <a href="{{ route('admin.blogs.index') }}" class="{{ request()->routeIs('admin.blogs.*') ? 'active' : '' }}">
            <i class="fa-solid fa-pen-nib"></i> Blog
        </a>
        <a href="{{ route('admin.pages.index') }}" class="{{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-lines"></i> Page Content
        </a>

        <div class="adm-nav-section">Operations</div>
        <a href="{{ route('admin.pemesanan.index') }}" class="{{ request()->routeIs('admin.pemesanan.*') ? 'active' : '' }}">
            <i class="fa-solid fa-calendar-check"></i> Pemesanan
        </a>
        <a href="{{ route('admin.ulasan.index') }}" class="{{ request()->routeIs('admin.ulasan.*') ? 'active' : '' }}">
            <i class="fa-solid fa-star"></i> Ulasan
        </a>
        <a href="{{ route('admin.rekening.index') }}" class="{{ request()->routeIs('admin.rekening.*') ? 'active' : '' }}">
            <i class="fa-solid fa-building-columns"></i> Rekening Bayar
        </a>
        <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-inbox"></i> Bookings Lama
        </a>
        <a href="{{ route('admin.inquiries.index') }}" class="{{ request()->routeIs('admin.inquiries.*') ? 'active' : '' }}">
            <i class="fa-solid fa-envelope"></i> Inquiries
        </a>

        @if(auth()->user()->canManageUsers())
            <div class="adm-nav-section">System</div>
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="fa-solid fa-users"></i> Users
            </a>
            <a href="{{ route('admin.form-options.index') }}" class="{{ request()->routeIs('admin.form-options.*') ? 'active' : '' }}">
                <i class="fa-solid fa-list-check"></i> Form Choices
            </a>
            <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <i class="fa-solid fa-gear"></i> Settings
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
