<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Bali Scenic')</title>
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
    <meta name="theme-color" content="#17452F">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Fonts: Playfair Display + Plus Jakarta Sans (DESIGN.md) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- Design system (DESIGN.md) via Tailwind v4, sumber token tunggal --}}
    @vite(['resources/css/app.css'])

    {{-- CSS tulisan tangan (TRANSISI, dilepas bertahap saat halaman dimigrasi ke utility) --}}
    <link rel="stylesheet" href="{{ asset('css/luxury.css') }}">
    <link rel="stylesheet" href="{{ asset('css/stitch-design.css') }}">
    @yield('styles')
</head>
<body class="@yield('body_class')">

<a href="#main-content" class="skip-link">{{ __('app.skip_to_content') }}</a>

{{-- Cinematic Page Intro Curtain --}}
<div class="page-intro-curtain" id="pageIntroCurtain" aria-hidden="true">
    <div class="page-intro-content">
        <div class="page-intro-brand">BALI SCENIC</div>
        <h1 class="page-intro-title">@yield('page_intro_title', __('app.nav_home'))</h1>
        <div class="page-intro-divider"></div>
    </div>
</div>

@php $uri = request()->path(); $locale = app()->getLocale(); @endphp

{{-- ═══ HEADER ═══ --}}
<header id="siteHeader" class="{{ $uri === '/' ? 'header-transparent' : '' }}">
    <div class="container navbar">

        {{-- Logo --}}
        <a href="{{ route('home') }}" class="logo-container" style="text-decoration:none;">
            <div class="logo-text">
                <span class="brand">BALI</span>
                <span class="tagline">SCENIC</span>
            </div>
        </a>

        {{-- Mobile toggle --}}
        <button type="button" id="navToggle" class="nav-toggle"
                aria-label="Toggle menu" aria-expanded="false" aria-controls="navMenu">
            <span></span><span></span><span></span>
        </button>

        {{-- Nav links --}}
        <ul class="nav-menu" id="navMenu">
            <li>
                <a href="{{ route('home') }}"
                   class="nav-link {{ $uri === '/' ? 'nav-active' : '' }}">
                   {{ __('app.nav_home') }}
                </a>
            </li>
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
            {{-- Tombol bahasa di mobile menu (hanya tampil di mobile) --}}
            <li class="nav-mobile-lang">
                @php $targetLocaleMobile = app()->getLocale() === 'id' ? 'en' : 'id'; @endphp
                <button type="button"
                        class="nav-lang-btn nav-lang-btn--mobile"
                        data-locale="{{ $targetLocaleMobile }}"
                        data-url="{{ route('lang.switch', $targetLocaleMobile) }}"
                        title="{{ app()->getLocale() === 'id' ? 'Switch to English' : 'Switch to Indonesian' }}">
                    {{ app()->getLocale() === 'id' ? 'English' : 'Indonesian' }}
                </button>
            </li>
        </ul>

        {{-- Auth + Language toggle (unified header control) --}}
        <div class="nav-signin-wrap">
            <div class="nav-utility-group">
                @php $currentLocale = app()->getLocale(); @endphp
                <div class="nav-lang-dropdown" id="langDropdown">
                    <button type="button"
                            id="langDropdownBtn"
                            class="nav-lang-trigger"
                            aria-haspopup="true"
                            aria-expanded="false"
                            aria-controls="langDropdownMenu"
                            aria-label="Select language">
                        <span>{{ strtoupper($currentLocale) }}</span>
                        <i class="fa-solid fa-chevron-down nav-lang-chevron" aria-hidden="true"></i>
                    </button>
                    <ul class="nav-lang-menu" id="langDropdownMenu" role="menu">
                        <li role="none">
                            <button type="button"
                                    role="menuitem"
                                    class="nav-lang-option {{ $currentLocale === 'en' ? 'is-active' : '' }}"
                                    data-locale="en"
                                    data-url="{{ route('lang.switch', 'en') }}">
                                <span aria-hidden="true">🇬🇧</span>
                                <span>English</span>
                            </button>
                        </li>
                        <li role="none">
                            <button type="button"
                                    role="menuitem"
                                    class="nav-lang-option {{ $currentLocale === 'id' ? 'is-active' : '' }}"
                                    data-locale="id"
                                    data-url="{{ route('lang.switch', 'id') }}">
                                <span aria-hidden="true">🇮🇩</span>
                                <span>Indonesia</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <span class="nav-utility-divider" aria-hidden="true"></span>

                @auth
                    @if(auth()->user()->isCustomer())
                    <div class="nav-item-dropdown" style="position:relative;">
                        <button type="button" class="nav-user-btn" id="userMenuBtn"
                                aria-haspopup="true" aria-expanded="false" aria-controls="userDropdown">
                            @if(auth()->user()->photo)
                                <img src="{{ asset('storage/' . auth()->user()->photo) }}"
                                     class="nav-user-avatar" alt="{{ auth()->user()->name }}">
                            @else
                                <span class="nav-user-initials">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </span>
                            @endif
                            <span class="nav-user-name">{{ explode(' ', auth()->user()->name)[0] }}</span>
                            <i class="fa-solid fa-chevron-down nav-chevron"></i>
                        </button>
                        <ul class="dropdown-menu nav-user-menu" id="userDropdown">
                            <li class="nav-user-menu-header">
                                <span class="nav-user-menu-header-name">{{ auth()->user()->name }}</span>
                                <span class="nav-user-menu-header-label">{{ auth()->user()->email }}</span>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('profile.index') }}">
                                    <i class="fa-solid fa-user"></i> {{ __('app.nav_profile') }}
                                </a>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('profile.bookings') }}">
                                    <i class="fa-solid fa-calendar-check"></i> {{ __('app.nav_my_bookings') }}
                                </a>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('notifications.index') }}">
                                    <i class="fa-solid fa-bell"></i> {{ __('app.nav_notifications') }}
                                    @php $unread = auth()->user()->unreadUserNotifications()->count(); @endphp
                                    @if($unread > 0)
                                        <span style="background:#ef4444;color:white;border-radius:999px;
                                                     font-size:10px;padding:1px 7px;margin-left:4px;font-weight:700;">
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
                                        <i class="fa-solid fa-right-from-bracket"></i> {{ __('app.nav_logout') }}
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
</header>

{{-- ═══ MAIN ═══ --}}
<main id="main-content" class="@yield('main_class', 'main-default')" style="min-height:70vh;">
    @if(session('success') && !request()->routeIs('contact'))
        <div class="container" style="margin-top:20px;">
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check" style="margin-right:8px;"></i>
                {{ session('success') }}
            </div>
        </div>
    @endif
    @if(session('error'))
        <div class="container" style="margin-top:20px;">
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-xmark" style="margin-right:8px;"></i>
                {{ session('error') }}
            </div>
        </div>
    @endif
    @yield('content')
</main>

{{-- ═══ FOOTER ═══ --}}
<footer class="bs-footer">
    <div class="container">
        <div class="bs-footer-grid">

            <div class="bs-footer-brand">
                <h3>BALI SCENIC</h3>
                <p>{{ __('app.footer_tagline') }}</p>
                <div class="bs-footer-pledge">
                    <h4>{{ __('app.footer_pledge_title') }}</h4>
                    <p>{{ __('app.footer_pledge_desc') }}</p>
                </div>
            </div>

            <div class="bs-footer-nav">
                <h4>{{ __('app.footer_explore_title') }}</h4>
                <ul>
                    <li><a href="{{ route('home') }}">{{ __('app.nav_home') }}</a></li>
                    <li><a href="{{ route('destinations.index') }}">{{ __('app.nav_destinations') }}</a></li>
                    <li><a href="{{ route('about') }}">{{ __('app.nav_about') }}</a></li>
                    <li><a href="{{ route('information.index') }}">{{ __('app.nav_information') }}</a></li>
                    <li><a href="{{ route('profile.bookings') }}">{{ __('app.nav_my_bookings') }}</a></li>
                    <li><a href="{{ route('contact') }}">{{ __('app.nav_contact') }}</a></li>
                </ul>
            </div>

            <div class="bs-footer-newsletter">
                <h4>{{ __('app.contact_care_title') }}</h4>
                <p>{{ __('app.footer_contact_text') }}</p>
                <a href="{{ route('contact') }}" class="btn btn-outline-primary" style="display:inline-flex;align-items:center;gap:8px;margin-top:8px;padding:8px 16px;font-size:12px;">
                    {{ __('app.footer_send_msg') }}
                </a>
                <div class="bs-footer-socials">
                    <a href="{{ route('information.index') }}" aria-label="{{ __('app.nav_information') }}"><i class="fa-solid fa-book-open"></i></a>
                    <a href="mailto:baliscenic1@gmail.com" aria-label="Email"><i class="fa-solid fa-envelope"></i></a>
                </div>
            </div>
        </div>

        <div class="bs-footer-bottom">
            <p>&copy; {{ date('Y') }} BALI SCENIC. {{ __('app.footer_rights') }}</p>
        </div>
    </div>
</footer>

<script src="{{ asset('js/site.js') }}" defer></script>
@yield('scripts')
</body>
</html>
