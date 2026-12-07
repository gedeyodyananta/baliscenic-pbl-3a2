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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- Design system (DESIGN.md) via Tailwind v4, sumber token tunggal --}}
    @vite(['resources/css/app.css'])
    <x-stylesheet file="task-controls.css" />

    {{-- CSS tulisan tangan (TRANSISI, dilepas bertahap saat halaman dimigrasi ke utility) --}}
    <x-stylesheet file="public-base.css" />
    <x-stylesheet file="public-theme.css" />
    <x-stylesheet file="field-notes.css" />
    @yield('styles')
    <x-stylesheet file="home-navigation.css" />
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
    $usesIvoryNavigation = request()->routeIs('home', 'destinations.index', 'destinations.show', 'about', 'contact');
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
      data-toast-close-label="{{ __('app.toast_close') }}"
      data-saved-destination-error="{{ __('app.saved_destination_error') }}">


<a href="#main-content" class="skip-link">{{ __('app.skip_to_content') }}</a>


{{-- ═══ HEADER ═══ --}}
<header id="siteHeader" class="{{ $isPublicNavigation ? 'public-site-header header-transparent' : '' }}" data-tone="{{ $navigationTone }}">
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
            @unless($isPublicNavigation || $isCustomerAccountPage)
                <a href="{{ url('/') }}" class="home-navigation-wordmark">
                    <x-brand-logo variant="dark" class="home-navigation-logo" width="112" height="53" />
                </a>
            @endunless
            @if($hasDestinationSearch)
                <form action="{{ route('destinations.index', [], false) }}" method="GET" class="home-navigation-search" role="search"
                      aria-label="{{ __('app.dest_search_placeholder') }}" data-destination-sidebar-search-form>
                    @if(request()->routeIs('destinations.index') && request()->filled('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <i class="fa-solid fa-magnifying-glass home-navigation-search-icon" aria-hidden="true"></i>
                    <input type="search" id="destination-navigation-search" name="search" value="{{ request('search') }}"
                           aria-label="{{ __('app.dest_search_placeholder') }}" placeholder="{{ __('app.dest_search_placeholder') }}"
                           autocomplete="off" data-destination-sidebar-search>
                </form>
            @endif
            <nav class="home-navigation-links" aria-label="{{ __('app.nav_menu_label') }}">
                @foreach($drawerLinks as [$route, $section, $label])
                    <a href="{{ route($route) }}" @if(request()->routeIs($section)) aria-current="{{ request()->routeIs($route) ? 'page' : 'location' }}" @endif>{{ __("app.{$label}") }}</a>
                @endforeach
            </nav>
            <div class="home-navigation-utilities">
                <div class="home-navigation-languages" role="group" aria-label="{{ __('app.footer_language') }}">
                    <button type="button" class="nav-lang-option {{ $locale === 'en' ? 'is-active' : '' }}"
                            aria-pressed="{{ $locale === 'en' ? 'true' : 'false' }}" data-locale="en"
                            data-url="{{ route('lang.switch', 'en') }}">English</button>
                    <button type="button" class="nav-lang-option {{ $locale === 'id' ? 'is-active' : '' }}"
                            aria-pressed="{{ $locale === 'id' ? 'true' : 'false' }}" data-locale="id"
                            data-url="{{ route('lang.switch', 'id') }}">Indonesian</button>
                </div>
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
                    <div class="nav-item-dropdown" style="position:relative;">
                        <button type="button" class="nav-account-trigger" id="userMenuBtn"
                                aria-label="{{ __('app.nav_account_menu_label', ['name' => auth()->user()->name]) }}"
                                aria-haspopup="true" aria-expanded="false" aria-controls="userDropdown">
                            <span class="nav-account-name">{{ \Illuminate\Support\Str::of(auth()->user()->name)->squish()->before(' ') }}</span>
                            <i class="fa-solid fa-chevron-down nav-account-chevron" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu nav-user-menu" id="userDropdown"
                            aria-labelledby="userMenuBtn" aria-hidden="true">
                            <li class="nav-user-menu-header">
                                <span class="nav-user-menu-header-name">{{ auth()->user()->name }}</span>
                                <span class="nav-user-menu-header-label">{{ auth()->user()->email }}</span>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('profile.index') }}">
                                    <i class="fa-solid fa-user" aria-hidden="true"></i> {{ __('app.nav_profile') }}
                                </a>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('notifications.index') }}">
                                    <i class="fa-solid fa-bell" aria-hidden="true"></i> {{ __('app.nav_notifications') }}
                                    @php $unread = auth()->user()->unreadUserNotifications()->count(); @endphp
                                    @if($unread > 0)
                                        <span style="background:#ef4444;color:white;border-radius:999px;
                                                     font-size:12px;padding:1px 7px;margin-left:4px;font-weight:700;">
                                            {{ $unread }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                            <li aria-hidden="true" style="height:1px;background:var(--bs-outline);margin:4px 6px;"></li>
                            <li class="dropdown-item">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="nav-logout-btn">
                                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> {{ __('app.nav_logout') }}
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

@php
    $isBookingCreatedToast = request()->routeIs('bookings.show')
        && session('success') === __('app.booking_created_success');
@endphp
@include('layouts.partials.logout-toast', ['isBookingCreatedToast' => $isBookingCreatedToast])

{{-- ═══ MAIN ═══ --}}
<main id="main-content" class="@yield('main_class', 'main-default')" style="min-height:70vh;" tabindex="-1">
    @if(session('success') && !session('logout_notice') && !$isBookingCreatedToast && !request()->routeIs('contact'))
        <div class="container app-flash-container">
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check" style="margin-right:8px;"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif
    @if(session('error') && !request()->routeIs('contact', 'profile.password'))
        <div class="container app-flash-container">
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-xmark" style="margin-right:8px;"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif
    @yield('content')
</main>

{{-- ═══ FOOTER ═══ --}}
<x-site-footer :compact="$isTransactionalPage || $isCustomerAccountPage" />

<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
<script src="{{ asset('js/saved-destinations.js') }}?v={{ filemtime(public_path('js/saved-destinations.js')) }}" defer></script>
@yield('scripts')
</body>
</html>
