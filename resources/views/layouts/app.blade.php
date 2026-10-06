<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $pageTitle = trim($__env->yieldContent('title')) ?: ($siteSettings['seo_title'] ?? 'Avondora Travels');
        $pageDescription = trim($__env->yieldContent('meta_description')) ?: ($siteSettings['seo_description'] ?? 'Discover Sri Lanka with Avondora Travels.');
        $ogImageRaw = trim($__env->yieldContent('og_image')) ?: 'images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg';
        $ogImage = \App\Support\Media::absoluteUrl($ogImageRaw);
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
        $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
    @endphp
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="theme-color" content="#123C24">
    <meta name="author" content="{{ $siteSettings['company_name'] ?? 'Avondora Travels' }}">
    <link rel="canonical" href="{{ $canonical }}">
    <title>{{ $pageTitle }}</title>

    {{-- Open Graph --}}
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ $siteSettings['company_name'] ?? 'Avondora Travels' }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $pageTitle }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:locale" content="en_LK">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $pageTitle }}">
    <meta name="twitter:url" content="{{ $canonical }}">

    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    @yield('head_preload')
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('css/luxury.css') }}" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <!-- Custom Luxury Style -->
    <link rel="stylesheet" href="{{ asset('css/luxury.css') }}">
    @yield('styles')

    @php
        $orgSchema = \App\Support\StructuredData::organization();
        $webSchema = \App\Support\StructuredData::website();
    @endphp
    <script type="application/ld+json">
    {!! \App\Support\StructuredData::encode($orgSchema, $webSchema) !!}
    </script>
    @yield('structured_data')
</head>
<body class="@yield('body_class')">
    <a href="#main-content" class="skip-link">Skip to main content</a>
    @php
        $currentUri  = request()->path();
        $isHome      = $currentUri === '/';
        $siteSettings = $siteSettings ?? \App\Support\Site::all();
        $whatsappUrl = $whatsappUrl ?? \App\Support\Site::whatsappUrl();
    @endphp

    <!-- ═══════════════════════════════════════════════════════
         HEADER — Premium Mega-Menu Navigation
    ═══════════════════════════════════════════════════════ -->
    <header id="siteHeader" class="{{ $isHome ? 'header-transparent' : '' }}">
        <div class="container navbar">

            <!-- Logo -->
            <a href="{{ url('/') }}" class="logo-container">
                <img src="{{ asset('images/logo.png') }}" alt="Avondora Travels Logo" class="logo-img" width="52" height="52" decoding="async" fetchpriority="high">
                <div class="logo-text">
                    <span class="brand">Bali</span>
                    <span class="tagline">Scenic</span>
                </div>
            </a>

            <!-- Mobile Toggle -->
            <button type="button" class="nav-toggle" id="navToggle" aria-label="Open navigation menu" aria-expanded="false" aria-controls="navMenu">
                <span></span><span></span><span></span>
            </button>

            <!-- Nav Menu -->
            <ul class="nav-menu" id="navMenu">

                <!-- Home -->
                <li>
                    <a href="{{ url('/') }}" class="nav-link {{ $currentUri === '/' ? 'nav-active' : '' }}">Home</a>
                </li>

                <!-- Journeys Mega Dropdown -->
                @if(env('FEATURE_JOURNEYS', true))
                <li class="nav-item-dropdown mega-parent">
                    <a href="{{ url('/journeys') }}" class="nav-link {{ str_starts_with($currentUri, 'journeys') || str_starts_with($currentUri, 'tours') ? 'nav-active' : '' }}">
                        Journeys <i class="fa-solid fa-chevron-down nav-chevron"></i>
                    </a>
                    <div class="mega-menu">
                        <div class="mega-inner">
                            <div class="mega-col mega-col-wide">
                                <p class="mega-label">Our Packages</p>
                                <div class="mega-tours-grid">
                                    @foreach($navTours as $t)
                                    <a href="{{ url('/tours/' . $t->slug) }}" class="mega-tour-item">
                                        <img src="{{ asset($t->image_path) }}" alt="{{ $t->title }}" loading="lazy" decoding="async" width="80" height="60">
                                        <span>{{ $t->title }}</span>
                                    </a>
                                    @endforeach
                                </div>
                            </div>
                            <div class="mega-col mega-col-narrow">
                                <p class="mega-label">Browse by Style</p>
                                <div class="mega-filters">
                                    <a href="{{ url('/journeys?category=Culture') }}" class="mega-filter-tag"><i class="fa-solid fa-landmark"></i> Cultural</a>
                                    <a href="{{ url('/journeys?category=Wildlife') }}" class="mega-filter-tag"><i class="fa-solid fa-paw"></i> Wildlife</a>
                                    <a href="{{ url('/journeys?category=Luxury') }}" class="mega-filter-tag"><i class="fa-solid fa-gem"></i> Luxury</a>
                                    <a href="{{ url('/journeys?category=Honeymoon') }}" class="mega-filter-tag"><i class="fa-solid fa-heart"></i> Honeymoon</a>
                                    <a href="{{ url('/journeys?category=Adventure') }}" class="mega-filter-tag"><i class="fa-solid fa-mountain-sun"></i> Adventure</a>
                                </div>
                                <a href="{{ url('/journeys') }}" class="mega-view-all">View All Journeys <i class="fa-solid fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </li>
                @endif

                <!-- Day Tours Dropdown -->
                <li class="nav-item-dropdown">
                    <a href="{{ url('/day-tours') }}" class="nav-link {{ str_starts_with($currentUri, 'day-tours') ? 'nav-active' : '' }}">
                        Day Tours <i class="fa-solid fa-chevron-down nav-chevron"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-2col">
                        @foreach($navDayTours as $dt)
                        <li class="dropdown-item">
                            <a href="{{ url('/day-tours/' . $dt->slug) }}">
                                <i class="fa-solid fa-sun" style="color:var(--accent);margin-right:6px;font-size:11px;"></i>{{ $dt->title }}
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </li>

                <!-- Destinations Dropdown -->
                <li class="nav-item-dropdown">
                    <a href="{{ url('/destinations') }}" class="nav-link {{ str_starts_with($currentUri, 'destinations') ? 'nav-active' : '' }}">
                        Destinations <i class="fa-solid fa-chevron-down nav-chevron"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-2col">
                        <li class="dropdown-item dropdown-section-label">Sri Lanka</li>
                        <li class="dropdown-item"><a href="{{ url('/destinations#south-coast') }}"><i class="fa-solid fa-water" style="color:var(--accent);margin-right:6px;font-size:11px;"></i>South Coast</a></li>
                        <li class="dropdown-item"><a href="{{ url('/destinations#hill-country') }}"><i class="fa-solid fa-mountain" style="color:var(--accent);margin-right:6px;font-size:11px;"></i>Hill Country</a></li>
                        <li class="dropdown-item"><a href="{{ url('/destinations#wildlife') }}"><i class="fa-solid fa-paw" style="color:var(--accent);margin-right:6px;font-size:11px;"></i>Wildlife</a></li>
                        <li class="dropdown-item"><a href="{{ url('/destinations#cultural-triangle') }}"><i class="fa-solid fa-landmark" style="color:var(--accent);margin-right:6px;font-size:11px;"></i>Cultural Triangle</a></li>
                        <li class="dropdown-item"><a href="{{ url('/destinations#beaches') }}"><i class="fa-solid fa-umbrella-beach" style="color:var(--accent);margin-right:6px;font-size:11px;"></i>Beaches</a></li>
                        <li class="dropdown-item dropdown-section-label" style="margin-top:8px;">Maldives</li>
                        <li class="dropdown-item"><a href="{{ url('/destinations#maldives') }}"><i class="fa-solid fa-island-tropical" style="color:var(--accent);margin-right:6px;font-size:11px;"></i>Island Escapes</a></li>
                    </ul>
                </li>

                <!-- Experiences Dropdown -->
                <li class="nav-item-dropdown">
                    <a href="{{ url('/experiences') }}" class="nav-link {{ str_starts_with($currentUri, 'experiences') ? 'nav-active' : '' }}">
                        Experiences <i class="fa-solid fa-chevron-down nav-chevron"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="dropdown-item"><a href="{{ url('/experiences#luxury') }}"><i class="fa-solid fa-gem" style="color:var(--accent);margin-right:8px;"></i>Luxury</a></li>
                        <li class="dropdown-item"><a href="{{ url('/experiences#wildlife') }}"><i class="fa-solid fa-paw" style="color:var(--accent);margin-right:8px;"></i>Wildlife</a></li>
                        <li class="dropdown-item"><a href="{{ url('/experiences#culture') }}"><i class="fa-solid fa-landmark" style="color:var(--accent);margin-right:8px;"></i>Culture</a></li>
                        <li class="dropdown-item"><a href="{{ url('/experiences#adventure') }}"><i class="fa-solid fa-mountain-sun" style="color:var(--accent);margin-right:8px;"></i>Adventure</a></li>
                        <li class="dropdown-item"><a href="{{ url('/experiences#tea-country') }}"><i class="fa-solid fa-mug-hot" style="color:var(--accent);margin-right:8px;"></i>Tea Country</a></li>
                        <li class="dropdown-item"><a href="{{ url('/experiences#wellness') }}"><i class="fa-solid fa-spa" style="color:var(--accent);margin-right:8px;"></i>Wellness</a></li>
                        <li class="dropdown-item"><a href="{{ url('/experiences#honeymoon') }}"><i class="fa-solid fa-heart" style="color:var(--accent);margin-right:8px;"></i>Honeymoon</a></li>
                    </ul>
                </li>

                <!-- About -->
                <li>
                    <a href="{{ url('/about') }}" class="nav-link {{ $currentUri === 'about' ? 'nav-active' : '' }}">About</a>
                </li>

                <!-- Journal -->
                <li>
                    <a href="{{ url('/blog') }}" class="nav-link {{ str_starts_with($currentUri, 'blog') ? 'nav-active' : '' }}">Journal</a>
                </li>

                <!-- Contact -->
                <li>
                    <a href="{{ url('/contact') }}" class="nav-link {{ $currentUri === 'contact' ? 'nav-active' : '' }}">Contact</a>
                </li>

                <!-- CTA Button / Auth -->
                @auth
                    @if(!auth()->user()->isAdmin())
                    {{-- Logged-in user dropdown --}}
                    <li class="nav-item-dropdown nav-user-dropdown">
                        <button type="button" class="nav-user-btn">
                            @if(auth()->user()->photo)
                                <img src="{{ asset('storage/' . auth()->user()->photo) }}" class="nav-user-avatar" alt="{{ auth()->user()->name }}">
                            @else
                                <span class="nav-user-initials">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            @endif
                            <span class="nav-user-name">{{ explode(' ', auth()->user()->name)[0] }}</span>
                            <i class="fa-solid fa-chevron-down nav-chevron"></i>
                        </button>
                        <ul class="dropdown-menu nav-user-menu">
                            <li class="dropdown-item">
                                <a href="{{ route('profile.index') }}"><i class="fa-solid fa-user"></i> My Profile</a>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('profile.bookings') }}"><i class="fa-solid fa-calendar-check"></i> My Bookings</a>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('wishlist.index') }}"><i class="fa-solid fa-heart"></i> Wishlist</a>
                            </li>
                            <li class="dropdown-item">
                                <a href="{{ route('reviews.create') }}"><i class="fa-solid fa-star"></i> Write a Review</a>
                            </li>
                            <li class="dropdown-item dropdown-divider"></li>
                            <li class="dropdown-item">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="nav-logout-btn">
                                        <i class="fa-solid fa-right-from-bracket"></i> Sign Out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    @endif
                @else
                    <li class="nav-cta">
                        <a href="{{ route('login') }}" class="nav-signin-btn">
                            <i class="fa-solid fa-user"></i> Sign In
                        </a>
                    </li>
                @endauth

            </ul>
        </div>
    </header>

    <!-- Main Content Area -->
    <main id="main-content" class="@yield('main_class', 'main-default')" style="min-height: 70vh;">
        @if(session('success'))
            <div class="container" style="margin-top: 20px;">
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check" style="margin-right: 8px;"></i> {{ session('success') }}
                </div>
            </div>
        @endif
        @if(session('error'))
            <div class="container" style="margin-top: 20px;">
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-xmark" style="margin-right: 8px;"></i> {{ session('error') }}
                </div>
            </div>
        @endif
        @yield('content')
    </main>

    <!-- ═══════════════════════════════════════════════════════
         FOOTER
    ═══════════════════════════════════════════════════════ -->
    <!-- ═══════════════════════════════════════════════════════
         CLEAN LUXURY FOOTER
    ═══════════════════════════════════════════════════════ -->
    <footer>
        <div class="container footer-grid" style="grid-template-columns: 1.2fr 1fr 1fr 1.2fr; gap: 40px;">
            <div>
                <div class="footer-logo" style="margin-bottom: 15px;">
                    <img src="{{ asset('images/logo.png') }}" alt="Avondora Travels Logo" class="footer-logo-img" width="48" height="48" loading="lazy" decoding="async">
                </div>
                <p class="footer-about-text" style="font-size: 13px; opacity: 0.85; line-height: 1.7; margin-bottom: 20px;">
                    {{ $siteSettings['company_tagline'] ?? 'Authentic luxury private journeys across Sri Lanka & Maldives.' }}
                </p>
                <div class="footer-socials" style="display: flex; gap: 12px;">
                    @if(!empty($siteSettings['social_facebook']))
                    <a href="{{ $siteSettings['social_facebook'] }}" class="footer-social-icon" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                    @endif
                    @if(!empty($siteSettings['social_instagram']))
                    <a href="{{ $siteSettings['social_instagram'] }}" class="footer-social-icon" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                    @endif
                    @if(!empty($siteSettings['social_youtube']))
                    <a href="{{ $siteSettings['social_youtube'] }}" class="footer-social-icon" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                    @endif
                    @if(!empty($siteSettings['social_tripadvisor']))
                    <a href="{{ $siteSettings['social_tripadvisor'] }}" class="footer-social-icon" target="_blank" rel="noopener" aria-label="TripAdvisor"><i class="fa-brands fa-tripadvisor"></i></a>
                    @endif
                </div>
            </div>

            <div>
                <h4 class="footer-title" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--accent); margin-bottom: 18px;">Navigation</h4>
                <ul class="footer-links" style="list-style: none; display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                    <li><a href="{{ url('/') }}">Home</a></li>
                    <li><a href="{{ url('/about') }}">About</a></li>
                    @if(env('FEATURE_JOURNEYS', true))
                    <li><a href="{{ url('/journeys') }}">Journeys</a></li>
                    @endif
                    <li><a href="{{ url('/day-tours') }}">Day Tours</a></li>
                    <li><a href="{{ url('/destinations') }}">Destinations</a></li>
                    <li><a href="{{ url('/experiences') }}">Experiences</a></li>
                    <li><a href="{{ url('/contact') }}">Contact</a></li>
                    <li><a href="{{ url('/blog') }}">Journal</a></li>
                </ul>
            </div>

            <div>
                <h4 class="footer-title" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--accent); margin-bottom: 18px;">Guides &amp; Legal</h4>
                <ul class="footer-links" style="list-style: none; display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                    <li><a href="{{ url('/about') }}">Travel Guide</a></li>
                    <li><a href="{{ url('/privacy-policy') }}">Privacy Policy</a></li>
                    <li><a href="{{ url('/terms-and-conditions') }}">Terms &amp; Conditions</a></li>
                </ul>
            </div>

            <div>
                <h4 class="footer-title" style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--accent); margin-bottom: 18px;">Newsletter</h4>
                <p class="newsletter-text" style="font-size: 13px; opacity: 0.85; margin-bottom: 14px;">Subscribe for curated travel deals.</p>
                <form action="{{ url('/newsletter-subscribe') }}" method="POST" class="newsletter-form" style="display: flex; flex-direction: column; gap: 8px;">
                    @csrf
                    <input type="email" name="email" placeholder="Enter your email" class="newsletter-input" required style="padding: 10px 12px; border-radius: 4px; border: 1.5px solid var(--border-color); font-size: 13px; outline: none; background: transparent; color: white;">
                    <button type="submit" class="btn btn-gold" style="border-radius: 4px; padding: 10px; font-size: 12px; width: 100%; font-weight: 700; text-transform: uppercase;">Subscribe</button>
                </form>
            </div>
        </div>

        <div class="container footer-bottom" style="margin-top: 40px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <p style="font-size: 12px; opacity: 0.7;">&copy; {{ date('Y') }} {{ $siteSettings['company_name'] ?? 'Avondora Travels' }}. All Rights Reserved.</p>
            <p style="font-size: 12px; opacity: 0.7;">Designed with <i class="fa-solid fa-heart" style="color:var(--accent);"></i> for travellers</p>
        </div>
    </footer>

    <!-- Floating WhatsApp -->
    <a href="{{ $whatsappUrl }}" class="whatsapp-float" target="_blank" rel="noopener noreferrer" title="Chat on WhatsApp" aria-label="Chat on WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <!-- Navigation Scripts -->
    <script src="{{ asset('js/site.js') }}" defer></script>
    @yield('scripts')
</body>
</html>
