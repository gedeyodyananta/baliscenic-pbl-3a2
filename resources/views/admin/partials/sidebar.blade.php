<aside class="adm-sidebar" id="adm-sidebar" aria-label="Admin navigation">
    <div class="adm-brand">
        <a href="{{ route('admin.dashboard') }}" class="adm-brand-link" aria-label="Bali Scenic Admin — go to dashboard">
            <x-brand-logo variant="dark" class="adm-brand-logo" width="264" height="124" alt="Bali Scenic" />
        </a>
        <span class="adm-brand-label">Bali Scenic Admin</span>
    </div>

    <nav class="adm-nav" aria-label="Admin sections">
        {{-- Operations --}}
        <p class="adm-nav-group" aria-hidden="true">Operations</p>
        <a href="{{ route('admin.dashboard') }}"
           class="adm-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
            <i class="fa-solid fa-gauge-high adm-nav-icon" aria-hidden="true"></i>
            <span>Dashboard</span>
        </a>
        <a href="{{ route('admin.bookings.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.bookings.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.bookings.*')) aria-current="page" @endif>
            <i class="fa-solid fa-ticket adm-nav-icon" aria-hidden="true"></i>
            <span>Bookings</span>
        </a>

        {{-- Content --}}
        <p class="adm-nav-group" aria-hidden="true">Content</p>
        <a href="{{ route('admin.destinations.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.destinations.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.destinations.*')) aria-current="page" @endif>
            <i class="fa-solid fa-location-dot adm-nav-icon" aria-hidden="true"></i>
            <span>Destinations</span>
        </a>
        <a href="{{ route('admin.reviews.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.reviews.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.reviews.*')) aria-current="page" @endif>
            <i class="fa-regular fa-star adm-nav-icon" aria-hidden="true"></i>
            <span>Reviews</span>
        </a>
        <a href="{{ route('admin.review-reports.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.review-reports.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.review-reports.*')) aria-current="page" @endif>
            <i class="fa-regular fa-flag adm-nav-icon" aria-hidden="true"></i>
            <span>Review Reports</span>
        </a>
        <a href="{{ route('admin.articles.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.articles.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.articles.*')) aria-current="page" @endif>
            <i class="fa-regular fa-newspaper adm-nav-icon" aria-hidden="true"></i>
            <span>Articles</span>
        </a>

        {{-- System --}}
        <p class="adm-nav-group" aria-hidden="true">System</p>
        <a href="{{ route('admin.users.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>
            <i class="fa-solid fa-users adm-nav-icon" aria-hidden="true"></i>
            <span>Users</span>
        </a>
        <a href="{{ route('admin.moderation.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.moderation.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.moderation.*')) aria-current="page" @endif>
            <i class="fa-solid fa-sliders adm-nav-icon" aria-hidden="true"></i>
            <span>Moderation Settings</span>
        </a>
        <a href="{{ route('admin.review-audit.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.review-audit.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.review-audit.*')) aria-current="page" @endif>
            <i class="fa-solid fa-list-check adm-nav-icon" aria-hidden="true"></i>
            <span>Review Audit Log</span>
        </a>
        <a href="{{ route('admin.system-feedback.index') }}"
           class="adm-nav-link {{ request()->routeIs('admin.system-feedback.*') ? 'is-active' : '' }}"
           @if(request()->routeIs('admin.system-feedback.*')) aria-current="page" @endif>
            <i class="fa-regular fa-comment-dots adm-nav-icon" aria-hidden="true"></i>
            <span>System Feedback</span>
        </a>
    </nav>

    <div class="adm-sidebar-footer">
        <div class="adm-user-chip">
            <span class="adm-user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
            <div class="adm-user-info">
                <strong class="adm-user-name">{{ auth()->user()->name }}</strong>
                <span class="adm-user-role">{{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</span>
            </div>
        </div>
        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="adm-logout-btn">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Sign out</span>
            </button>
        </form>
    </div>
</aside>
