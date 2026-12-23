<aside class="adm-sidebar" id="adm-sidebar" aria-label="Navigasi admin">
    <div class="adm-brand">
        <a href="{{ route('admin.dashboard') }}" class="adm-brand-link" aria-label="Admin Bali Scenic, buka dasbor">
            <x-brand-logo variant="dark" class="adm-brand-logo" width="264" height="124" alt="Bali Scenic" />
        </a>
        <span class="adm-brand-label">Admin Bali Scenic</span>
    </div>

    <nav class="adm-nav" aria-label="Bagian admin" data-admin-activity="{{ route('admin.activity-counts', [], false) }}">
        {{-- Operations --}}
        <p class="adm-nav-group" aria-hidden="true">Operasional</p>
        <a href="{{ route('admin.dashboard') }}"
           class="adm-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <i data-lucide="gauge" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Dasbor</span>
        </a>
        <a href="{{ route('admin.bookings.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.bookings.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.bookings.*')) aria-current="page" @endif>
            <i data-lucide="ticket" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Pemesanan</span>
        </a>

        {{-- Content --}}
        <p class="adm-nav-group" aria-hidden="true">Konten</p>
        <a href="{{ route('admin.destinations.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.destinations.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.destinations.*')) aria-current="page" @endif>
            <i data-lucide="map-pin" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Destinasi</span>
        </a>
        <a href="{{ route('admin.reviews.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.reviews.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.reviews.*')) aria-current="page" @endif>
            <i data-lucide="star" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Ulasan</span>
            <span class="adm-activity-badge" data-activity-count="reviews" hidden></span>
        </a>
        <a href="{{ route('admin.review-reports.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.review-reports.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.review-reports.*')) aria-current="page" @endif>
            <i data-lucide="flag" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Laporan ulasan</span>
            <span class="adm-activity-badge" data-activity-count="reports" hidden></span>
        </a>
        <a href="{{ route('admin.articles.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.articles.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.articles.*')) aria-current="page" @endif>
            <i data-lucide="newspaper" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Artikel</span>
        </a>

        {{-- System --}}
        <p class="adm-nav-group" aria-hidden="true">Sistem</p>
        <a href="{{ route('admin.users.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
            <i data-lucide="users" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Pelanggan</span>
        </a>
        <a href="{{ route('admin.moderation.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.moderation.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.moderation.*')) aria-current="page" @endif>
            <i data-lucide="sliders-horizontal" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Pengaturan moderasi</span>
        </a>
        <a href="{{ route('admin.review-audit.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.review-audit.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.review-audit.*')) aria-current="page" @endif>
            <i data-lucide="list-checks" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Log audit ulasan</span>
        </a>
        <a href="{{ route('admin.system-feedback.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.system-feedback.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.system-feedback.*')) aria-current="page" @endif>
            <i data-lucide="message-square-text" class="adm-nav-icon" aria-hidden="true"></i>
            <span>Masukan situs</span>
            <span class="adm-activity-badge" data-activity-count="feedback" hidden></span>
        </a>
    </nav>

    <div class="adm-sidebar-footer">
        <div class="adm-user-chip">
            <span class="adm-user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <div class="adm-user-info">
                <strong class="adm-user-name">{{ auth()->user()->name }}</strong>
                <span class="adm-user-role">Admin</span>
            </div>
        </div>
        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="adm-logout-btn">
                <i data-lucide="log-out" aria-hidden="true"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
