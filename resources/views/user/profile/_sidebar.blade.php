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
            <i class="fa-solid fa-user"></i> Profile
        </a>
        <a href="{{ route('profile.bookings') }}" class="usr-nav-link {{ ($active ?? '') === 'bookings' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-calendar-check"></i> My Bookings
        </a>
        <a href="{{ route('wishlist.index') }}" class="usr-nav-link {{ ($active ?? '') === 'wishlist' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-heart"></i> Wishlist
        </a>
        <a href="{{ route('reviews.create') }}" class="usr-nav-link {{ ($active ?? '') === 'reviews' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-star"></i> Write a Review
        </a>
        <a href="{{ route('profile.password') }}" class="usr-nav-link {{ ($active ?? '') === 'password' ? 'usr-nav-active' : '' }}">
            <i class="fa-solid fa-lock"></i> Change Password
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="usr-nav-link usr-nav-logout">
                <i class="fa-solid fa-right-from-bracket"></i> Sign Out
            </button>
        </form>
    </nav>
</aside>
