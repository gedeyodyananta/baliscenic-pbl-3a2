<aside class="adm-sidebar" id="adm-sidebar">
    <div class="adm-brand">
        <a href="{{ route('admin.dashboard') }}" class="adm-brand-link" aria-label="Bali Scenic admin dashboard">
            <x-brand-logo variant="dark" class="adm-brand-logo" width="132" height="62" alt="" />
        </a>
        <span>Admin Panel</span>
    </div>

    <nav class="adm-nav" aria-label="Admin navigation">
        <div class="adm-nav-section">Overview</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-house"></i> Dashboard
        </a>

        <div class="adm-nav-section">Content</div>
        <a href="{{ route('admin.destinations.index') }}" class="{{ request()->routeIs('admin.destinations.*') ? 'active' : '' }}">
            <i class="fa-solid fa-location-dot"></i> Destinations
        </a>
        <a href="{{ route('admin.reviews.index') }}" class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
            <i class="fa-solid fa-star"></i> Reviews
        </a>
        <a href="{{ route('admin.review-reports.index') }}" class="{{ request()->routeIs('admin.review-reports.*') ? 'active' : '' }}">
            <i class="fa-solid fa-flag"></i> {{ __('review.reports') }}
        </a>
        <a href="{{ route('admin.articles.index') }}" class="{{ request()->routeIs('admin.articles.*') ? 'active' : '' }}">
            <i class="fa-solid fa-newspaper"></i> Articles
        </a>
        <div class="adm-nav-section">Operations</div>
        <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-calendar-check"></i> Bookings
        </a>

        <div class="adm-nav-section">System</div>
        <a href="{{ route('admin.moderation.index') }}" class="{{ request()->routeIs('admin.moderation.*') ? 'active' : '' }}">
            <i class="fa-solid fa-sliders"></i> {{ __('review.settings') }}
        </a>
        <a href="{{ route('admin.review-audit.index') }}" class="{{ request()->routeIs('admin.review-audit.*') ? 'active' : '' }}">
            <i class="fa-solid fa-list"></i> {{ __('review.audit') }}
        </a>
        <a href="{{ route('admin.system-feedback.index') }}" class="{{ request()->routeIs('admin.system-feedback.*') ? 'active' : '' }}">
            <i class="fa-solid fa-comment-dots"></i> {{ __('review.feedback_title') }}
        </a>
        <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i> {{ __('customer_management.list') }}
        </a>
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
            <button type="submit" class="adm-btn adm-btn-outline adm-btn-sm" style="width:100%;background:transparent;color:white;border-color:rgba(255,255,255,0.2);">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </button>
        </form>
    </div>
</aside>
