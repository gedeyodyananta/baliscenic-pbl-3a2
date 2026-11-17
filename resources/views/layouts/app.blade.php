<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Bali Scenic')</title>
    <meta name="description" content="@yield('meta_description', __('app.hero_subtitle'))">
    <meta name="theme-color" content="#17452F">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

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
                <a href="{{ route('destinasi.index') }}"
                   class="nav-link {{ str_starts_with($uri, 'destinasi') ? 'nav-active' : '' }}">
                   {{ __('app.nav_destinations') }}
                </a>
            </li>
            <li>
                <a href="{{ route('about') }}"
                   class="nav-link {{ $uri === 'tentang' ? 'nav-active' : '' }}">
                   {{ __('app.nav_about') }}
                </a>
            </li>
            <li>
                <a href="{{ route('informasi.index') }}"
                   class="nav-link {{ str_starts_with($uri, 'informasi') ? 'nav-active' : '' }}">
                   {{ __('app.nav_information') }}
                </a>
            </li>
            <li>
                <a href="{{ route('contact') }}"
                   class="nav-link {{ $uri === 'kontak' ? 'nav-active' : '' }}">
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
                        title="{{ app()->getLocale() === 'id' ? 'Switch to English' : 'Ganti ke Indonesia' }}">
                    {{ app()->getLocale() === 'id' ? 'English' : 'Indonesia' }}
                </button>
            </li>
        </ul>

        {{-- Auth + Language toggle --}}
        <div class="nav-signin-wrap" style="display:flex;align-items:center;gap:8px;">

            {{-- Tombol ganti bahasa --}}
            @php $targetLocale = app()->getLocale() === 'id' ? 'en' : 'id'; @endphp
            <button type="button"
                    id="langSwitchBtn"
                    data-locale="{{ $targetLocale }}"
                    data-url="{{ route('lang.switch', $targetLocale) }}"
                    title="{{ app()->getLocale() === 'id' ? 'Switch to English' : 'Ganti ke Indonesia' }}"
                    class="nav-lang-btn">
                @if(app()->getLocale() === 'id')
                    <span>EN</span>
                @else
                    <span>ID</span>
                @endif
            </button>

            @auth
                @if(auth()->user()->isCustomer())
                <div class="nav-item-dropdown" style="position:relative;">
                    <button type="button" class="nav-user-btn" id="userMenuBtn">
                        @if(auth()->user()->foto_profil)
                            <img src="{{ asset('storage/' . auth()->user()->foto_profil) }}"
                                 class="nav-user-avatar" alt="{{ auth()->user()->nama }}">
                        @else
                            <span class="nav-user-initials">
                                {{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}
                            </span>
                        @endif
                        <span class="nav-user-name">{{ explode(' ', auth()->user()->nama)[0] }}</span>
                        <i class="fa-solid fa-chevron-down nav-chevron"></i>
                    </button>
                    <ul class="dropdown-menu nav-user-menu" id="userDropdown">
                        <li class="dropdown-item">
                            <a href="{{ route('profile.index') }}">
                                <i class="fa-solid fa-user"></i> {{ __('app.nav_profile') }}
                            </a>
                        </li>
                        <li class="dropdown-item">
                            <a href="{{ route('profile.pemesanan') }}">
                                <i class="fa-solid fa-calendar-check"></i> {{ __('app.nav_my_bookings') }}
                            </a>
                        </li>
                        <li class="dropdown-item">
                            <a href="{{ route('notifikasi.index') }}">
                                <i class="fa-solid fa-bell"></i> {{ __('app.nav_notifications') }}
                                @php $unread = auth()->user()->notifikasiBelumDibaca()->count(); @endphp
                                @if($unread > 0)
                                    <span style="background:#ef4444;color:white;border-radius:999px;
                                                 font-size:10px;padding:1px 7px;margin-left:4px;font-weight:700;">
                                        {{ $unread }}
                                    </span>
                                @endif
                            </a>
                        </li>
                        <li style="height:1px;background:var(--bs-outline);margin:4px 6px;"></li>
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
                <a href="{{ route('login') }}" class="nav-signin-btn">
                    <i class="fa-solid fa-user" style="font-size:12px;"></i>
                    {{ __('app.nav_signin') }}
                </a>
            @endauth
        </div>

    </div>
</header>

{{-- ═══ MAIN ═══ --}}
<main id="main-content" class="@yield('main_class', 'main-default')" style="min-height:70vh;">
    @if(session('success'))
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
            </div>

            <div class="bs-footer-nav">
                <h4>{{ strtoupper(__('app.footer_nav')) }}</h4>
                <ul>
                    <li><a href="{{ route('home') }}">{{ __('app.nav_home') }}</a></li>
                    <li><a href="{{ route('destinasi.index') }}">{{ __('app.nav_destinations') }}</a></li>
                    <li><a href="{{ route('about') }}">{{ __('app.nav_about') }}</a></li>
                    <li><a href="{{ route('informasi.index') }}">{{ __('app.nav_information') }}</a></li>
                    <li><a href="{{ route('contact') }}">{{ __('app.nav_contact') }}</a></li>
                    @guest
                        <li><a href="{{ route('login') }}">{{ __('app.nav_signin') }}</a></li>
                        <li><a href="{{ route('register') }}">{{ __('app.footer_register') }}</a></li>
                    @endguest
                    @auth
                        @if(auth()->user()->isCustomer())
                            <li><a href="{{ route('profile.pemesanan') }}">{{ __('app.nav_my_bookings') }}</a></li>
                        @endif
                    @endauth
                </ul>
            </div>

            <div class="bs-footer-newsletter">
                <h4>{{ strtoupper(__('app.footer_contact')) }}</h4>
                <p>{{ __('app.footer_contact_text') }}</p>
                <a href="{{ route('contact') }}"
                   style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;
                          padding:10px 20px;background:var(--bs-primary);color:white;
                          border-radius:8px;font-size:12px;font-weight:700;text-decoration:none;">
                    <i class="fa-solid fa-envelope"></i> {{ __('app.footer_send_msg') }}
                </a>
            </div>
        </div>

        <div class="bs-footer-bottom">
            <p>&copy; {{ date('Y') }} Bali Scenic. {{ __('app.footer_rights') }}</p>
        </div>
    </div>
</footer>

<a href="https://wa.me/6281234567890" class="whatsapp-float"
   target="_blank" rel="noopener" aria-label="Chat WhatsApp">
    <i class="fa-brands fa-whatsapp" style="font-size:24px;color:white;"></i>
</a>

<script src="{{ asset('js/site.js') }}" defer></script>
@yield('scripts')
</body>
</html>
