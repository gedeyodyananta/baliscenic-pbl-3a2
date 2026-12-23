<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('layouts.partials.branding-head')
    <meta name="description" content="@yield('meta_description', __('app.hero_subtitle'))">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Bali Scenic">
    <meta property="og:title" content="@yield('title', 'Bali Scenic')">
    <meta property="og:description" content="@yield('meta_description', __('app.hero_subtitle'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/home-hero-coastal-landscape.webp') }}">
    <meta property="og:image:alt" content="Bali Scenic landscape">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#052F20">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Fonts: Playfair Display + Plus Jakarta Sans (DESIGN.md) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Design system (DESIGN.md) via Tailwind v4, sumber token tunggal --}}
    @stack('head_early')
    @vite(['resources/css/app.css', 'resources/js/icons.js'])
    @yield('styles')
</head>
@php
    $uri = request()->path();
    $locale = app()->getLocale();
    $isBookingCreate = request()->routeIs('bookings.create');
    $isPaymentPage = request()->routeIs('bookings.show')
        && isset($booking)
        && $booking->status === \App\Models\Booking::STATUS_AWAITING_PAYMENT;
    $isEticketPage = request()->routeIs('bookings.show')
        && isset($booking)
        && in_array($booking->status, [\App\Models\Booking::STATUS_PAID, \App\Models\Booking::STATUS_COMPLETED], true)
        && $booking->hasVerifiedPayment();
    $isTransactionalPage = request()->routeIs('bookings.create', 'bookings.show');
    $isCustomerAccountPage = request()->routeIs('profile.*', 'reviews.create', 'notifications.index', 'saved-destinations.index', 'vouchers.index');
    $isPublicNavigation = $isBookingCreate || $isPaymentPage || $isEticketPage || request()->routeIs('home', 'destinations.index', 'destinations.show', 'about', 'information.*', 'contact', 'terms', 'privacy');
    $hasDestinationSearch = request()->routeIs('home', 'destinations.index', 'destinations.show', 'about', 'information.index', 'information.show', 'contact');
    $isPublicHomepage = request()->routeIs('home');
    $heroNavigation = match (true) {
        request()->routeIs('destinations.*', 'contact') => 'dark',
        request()->routeIs('about', 'information.index') => 'light',
        default => null,
    };
    $usesIvoryNavigation = $isPublicHomepage || $heroNavigation === 'dark';
    $navigationTone = $usesIvoryNavigation ? 'ivory' : 'forest';
    $hasNavbar = !$isPublicHomepage && !$isTransactionalPage && !$isCustomerAccountPage;
    $drawerLinks = [
        ['home', 'home', 'nav_home'],
        ['destinations.index', 'destinations.*', 'nav_destinations'],
        ['about', 'about', 'nav_about'],
        ['information.index', 'information.*', 'nav_information'],
        ['contact', 'contact', 'nav_contact'],
    ];
@endphp
<body class="{{ $isPublicNavigation ? 'public-navigation-page ' : '' }}{{ $isCustomerAccountPage ? 'customer-account-page ' : '' }}@yield('body_class')"
      data-login-url="{{ route('login') }}"
      data-session-ended="{{ __('app.auth_session_ended') }}"
      data-saved-destination-error="{{ __('app.saved_destination_error') }}">


<a href="#main-content" class="skip-link">{{ __('app.skip_to_content') }}</a>


{{-- ═══ HEADER ═══ --}}
<header id="siteHeader" class="{{ $isPublicNavigation ? 'public-site-header header-transparent' : '' }}" data-tone="{{ $navigationTone }}"
        @if($heroNavigation) data-hero-navigation="{{ $heroNavigation }}" @endif>
    <div class="home-navigation-backdrop" id="homeNavigationBackdrop" aria-hidden="true"></div>
    <div class="home-navigation">
        <button type="button" class="home-navigation-trigger" id="homeNavigationTrigger"
                data-tone="{{ $navigationTone }}"
                data-open-label="{{ __('app.nav_open_menu') }}" data-close-label="{{ __('app.nav_close_menu') }}"
                aria-label="{{ __('app.nav_open_menu') }}" aria-expanded="false" aria-controls="homeNavigationPanel">
            <span class="home-navigation-dots" aria-hidden="true">
                <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
            </span>
        </button>
        <div class="home-navigation-panel{{ request()->routeIs('profile.password') ? ' home-navigation-panel-password' : '' }}" id="homeNavigationPanel" role="dialog" aria-modal="true"
                aria-label="{{ __('app.nav_menu_label') }}" aria-hidden="true" tabindex="-1" inert>
            <div class="home-navigation-utilities">
                <div class="home-navigation-languages" role="group" aria-label="{{ __('app.footer_language') }}">
                    <button type="button" class="nav-lang-option {{ $locale === 'en' ? 'is-active' : '' }}"
                            aria-pressed="{{ $locale === 'en' ? 'true' : 'false' }}" data-locale="en"
                            data-url="{{ route('lang.switch', 'en') }}">EN</button>
                    <button type="button" class="nav-lang-option {{ $locale === 'id' ? 'is-active' : '' }}"
                            aria-pressed="{{ $locale === 'id' ? 'true' : 'false' }}" data-locale="id"
                            data-url="{{ route('lang.switch', 'id') }}">ID</button>
                </div>
                <span class="home-navigation-divider" aria-hidden="true"></span>
                <div class="home-navigation-account">
                    @auth
                        @if(auth()->user()->isCustomer())
                            <a class="home-navigation-signin" href="{{ route('profile.index') }}"
                               @if($isCustomerAccountPage) aria-current="{{ request()->routeIs('profile.index') ? 'page' : 'location' }}" @endif>{{ __('app.nav_profile') }}</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="home-navigation-signin">{{ __('app.nav_logout') }}</button>
                        </form>
                    @else
                        <a class="home-navigation-signin" href="{{ route('login') }}">{{ __('app.nav_signin') }}</a>
                    @endauth
                </div>
            </div>
            @if($hasDestinationSearch)
                <form action="{{ route('destinations.index', [], false) }}" method="GET" class="home-navigation-search" role="search"
                      aria-label="{{ __('app.dest_search_placeholder') }}" data-destination-sidebar-search-form
                      data-suggestions-url="{{ route('destinations.suggestions', [], false) }}">
                    @if(request()->routeIs('destinations.index') && request()->filled('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <svg class="home-navigation-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="6.5"/>
                        <path d="m16 16 4 4"/>
                    </svg>
                    <input type="search" id="destination-navigation-search" name="search" value="{{ request('search') }}"
                           aria-label="{{ __('app.dest_search_placeholder') }}" placeholder="{{ __('app.dest_search_placeholder') }}"
                           autocomplete="off" enterkeyhint="search" maxlength="255" aria-controls="destination-navigation-results" data-destination-sidebar-search>
                    <button class="home-navigation-search-clear" type="button" aria-label="{{ __('app.dest_clear_search') }}"
                            data-destination-sidebar-clear hidden>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="m6 6 12 12M18 6 6 18"/>
                        </svg>
                    </button>
                </form>
            @endif
            @if($hasDestinationSearch)
                <div class="home-navigation-content">
            @endif
                <nav class="home-navigation-links" aria-label="{{ __('app.nav_menu_label') }}">
                    @foreach($drawerLinks as [$route, $section, $label])
                        <a href="{{ route($route) }}" @if(request()->routeIs($section)) aria-current="{{ request()->routeIs($route) ? 'page' : 'location' }}" @endif>{{ __("app.{$label}") }}</a>
                    @endforeach
                </nav>
                @if($hasDestinationSearch)
                    <div class="home-navigation-results" id="destination-navigation-results" aria-hidden="true" inert
                         data-loading="{{ __('app.dest_search_loading') }}" data-empty="{{ __('app.dest_not_found') }}"
                         data-error="{{ __('app.dest_search_error') }}"
                         data-count-one="{{ trans_choice('app.dest_search_count', 1, ['count' => ':total']) }}"
                         data-count-many="{{ trans_choice('app.dest_search_count', 4, ['count' => ':total']) }}">
                        <p class="home-navigation-results-status" role="status"></p>
                        <ul class="home-navigation-results-list"></ul>
                        <a class="home-navigation-results-all" data-destination-sidebar-all hidden>{{ __('app.dest_search_view_all') }}</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
    @if($hasNavbar)
    <div class="container navbar">

        @unless($isPublicNavigation)
        <a href="{{ url('/') }}" class="logo-container" style="text-decoration:none;">
            <x-brand-logo variant="horizontal" class="app-header-logo" width="140" height="66" />
        </a>
        @endunless

        {{-- The public desktop row omits Home; all destinations remain in the dot menu. --}}
        <ul class="nav-menu" id="navMenu">
            @unless($isPublicNavigation)
            <li>
                <a href="{{ route('home') }}" class="nav-link {{ $uri === '/' ? 'nav-active' : '' }}">
                   {{ __('app.nav_home') }}
                </a>
            </li>
            @endunless
            <li>
                <a href="{{ route('destinations.index') }}"
                   class="nav-link {{ request()->routeIs('destinations.*') || str_starts_with($uri, 'destinations') || str_starts_with($uri, 'destinasi') ? 'nav-active' : '' }}">
                   {{ __('app.nav_destinations') }}
                </a>
            </li>
            <li>
                <a href="{{ route('about') }}"
                   class="nav-link {{ request()->routeIs('about') || $uri === 'about' || $uri === 'tentang' ? 'nav-active' : '' }}">
                   {{ __('app.nav_about') }}
                </a>
            </li>
            <li>
                <a href="{{ route('information.index') }}"
                   class="nav-link {{ request()->routeIs('information.*') || str_starts_with($uri, 'information') ? 'nav-active' : '' }}">
                   {{ __('app.nav_information') }}
                </a>
            </li>
            <li>
                <a href="{{ route('contact') }}"
                   class="nav-link {{ request()->routeIs('contact') || $uri === 'contact' || $uri === 'kontak' ? 'nav-active' : '' }}">
                   {{ __('app.nav_contact') }}
                </a>
            </li>

        </ul>
        <div class="nav-signin-wrap">
            <div class="nav-utility-group">
                @auth
                    @if(auth()->user()->isCustomer())
                    @php
                        $unread = auth()->user()->unreadUserNotifications()->count();
                        $recentNotifications = auth()->user()->userNotifications()->visible()
                            ->latest()
                            ->orderByDesc('id')
                            ->limit(5)
                            ->get();
                        $unreadBadgeText = $unread > 99 ? '99+' : (string) $unread;
                    @endphp
                    <div class="nav-item-dropdown nav-notif-dropdown relative">
                        <button type="button" class="nav-notif-trigger" id="notifMenuBtn"
                                data-unread-count-url="{{ route('notifications.unread-count') }}"
                                data-mark-all-url="{{ route('notifications.mark-all-read') }}"
                                data-initial-unread="{{ $unread }}"
                                aria-label="{{ __('app.nav_notifications') }}"
                                aria-haspopup="true" aria-expanded="false" aria-controls="notifDropdown">
                            <span class="nav-notif-icon-wrap">
                                <svg class="nav-notif-bell" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                                </svg>
                                <span class="nav-notif-badge" data-notif-badge @if($unread === 0) hidden @endif>{{ $unreadBadgeText }}</span>
                            </span>
                        </button>
                        <div class="dropdown-menu nav-notif-menu" id="notifDropdown"
                             aria-labelledby="notifMenuBtn" aria-hidden="true">
                            <div class="nav-notif-menu__header">
                                <span class="nav-notif-menu__title">{{ __('app.nav_notifications') }}</span>
                                <button type="button" class="nav-notif-menu__mark-all" data-notif-mark-all @disabled($unread === 0)>
                                    {{ __('app.notifications_mark_all_read') }}
                                </button>
                            </div>
                            @if($recentNotifications->isEmpty())
                                <p class="nav-notif-menu__empty">{{ __('app.notifications_empty_title') }}</p>
                            @else
                                <ul class="nav-notif-menu__list">
                                    @foreach($recentNotifications as $notif)
                                        @php
                                            $notifText = $notif->localizedText();
                                            $notifIcon = match (true) {
                                                $notif->review_invitation_booking_id !== null => 'star',
                                                str_contains((string) $notif->type, 'payment') => 'circle-check',
                                                str_contains((string) $notif->type, 'cancel') || str_contains((string) $notif->type, 'expired') => 'circle-x',
                                                default => 'bell',
                                            };
                                        @endphp
                                        <li class="nav-notif-menu__item {{ $notif->is_read ? '' : 'is-unread' }}" data-notif-item>
                                            <a href="{{ route('notifications.index') }}" class="nav-notif-menu__link">
                                                <i data-lucide="{{ $notifIcon }}" class="nav-notif-menu__icon" aria-hidden="true"></i>
                                                <span class="nav-notif-menu__body">
                                                    <span class="nav-notif-menu__item-title">{{ $notifText['title'] }}</span>
                                                    @if(!empty($notifText['message']))
                                                        <span class="nav-notif-menu__desc">{{ Str::limit($notifText['message'], 72) }}</span>
                                                    @endif
                                                    <time class="nav-notif-menu__time" datetime="{{ $notif->created_at->toIso8601String() }}">
                                                        {{ $notif->created_at->locale($locale)->diffForHumans() }}
                                                    </time>
                                                </span>
                                                @if(!$notif->is_read)
                                                    <span class="nav-notif-menu__dot" aria-hidden="true"></span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <div class="nav-notif-menu__footer">
                                <a href="{{ route('notifications.index') }}" class="nav-notif-menu__view-all">
                                    {{ __('app.notifications_view_all') }}
                                </a>
                            </div>
                        </div>
                    </div>
                    <span class="nav-utility-sep" aria-hidden="true"></span>
                    <div class="nav-item-dropdown" style="position:relative;">
                        <button type="button" class="nav-account-trigger" id="userMenuBtn"
                                aria-label="{{ __('app.nav_account_menu_label', ['name' => auth()->user()->name]) }}"
                                aria-haspopup="true" aria-expanded="false" aria-controls="userDropdown">
                            <span class="nav-account-name">{{ \Illuminate\Support\Str::of(auth()->user()->name)->squish()->before(' ') }}</span>
                            <i data-lucide="chevron-down" class="nav-account-chevron" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu nav-user-menu" id="userDropdown"
                            aria-labelledby="userMenuBtn" aria-hidden="true">
                            <li class="nav-user-menu-header">
                                <span class="nav-user-menu-header-name">{{ auth()->user()->name }}</span>
                                <span class="nav-user-menu-header-label">{{ auth()->user()->email }}</span>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('profile.index') }}">
                                    <i data-lucide="user" aria-hidden="true"></i> {{ __('app.nav_profile') }}
                                </a>
                            </li>
                            <li aria-hidden="true" style="height:1px;background:var(--bs-outline);margin:4px 6px;"></li>
                            <li class="dropdown-item">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="nav-logout-btn">
                                        <i data-lucide="log-out" aria-hidden="true"></i> {{ __('app.nav_logout') }}
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="nav-utility-signin">
                        {{ __('app.nav_signin') }}
                    </a>
                @endauth
            </div>
        </div>

    </div>
    @endif
</header>

{{-- ═══ MAIN ═══ --}}
<main id="main-content" class="@yield('main_class', 'main-default')" @unless($isCustomerAccountPage) style="min-height:70vh;" @endunless tabindex="-1">
    @yield('content')
</main>

{{-- ═══ FOOTER ═══ --}}
<x-site-footer :compact="$isTransactionalPage || $isCustomerAccountPage || request()->routeIs('terms', 'privacy')" />

<x-site-notifications :show-routine-feedback="!$isTransactionalPage" />
<script src="{{ asset('js/editorial-cursor.js') }}?v={{ filemtime(public_path('js/editorial-cursor.js')) }}" defer></script>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
@include('layouts.partials.form-navigation')
@if(request()->routeIs('contact', 'destinations.show'))
    <script src="{{ asset('js/inline-public-forms.js') }}?v={{ hash_file('sha256', public_path('js/inline-public-forms.js')) }}" defer></script>
@endif
<script src="{{ asset('js/saved-destinations.js') }}?v={{ filemtime(public_path('js/saved-destinations.js')) }}" defer></script>
<script src="{{ asset('js/stationary-pagination.js') }}?v={{ filemtime(public_path('js/stationary-pagination.js')) }}" defer></script>
@yield('scripts')
</body>
</html>
