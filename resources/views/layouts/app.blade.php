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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('css/luxury.css') }}" as="style">
    <link rel="preload" href="{{ asset('css/stitch-design.css') }}" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <!-- Base Style + Stitch Design Override -->
    <link rel="stylesheet" href="{{ asset('css/luxury.css') }}">
    <link rel="stylesheet" href="{{ asset('css/stitch-design.css') }}">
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
         FOOTER — Bali Scenic Light Design (Stitch)
    ═══════════════════════════════════════════════════════ -->
    <footer class="bs-footer">
        <div class="container">
            <div class="bs-footer-grid">

                {{-- Brand Column --}}
                <div class="bs-footer-brand">
                    <h3>BALI SCENIC</h3>
                    <p>Immersive nature and cultural journeys crafted through Bali's pristine landscapes, protected sanctuaries, and living traditions.</p>
                    <div class="bs-footer-pledge">
                        <h4>SUSTAINABLE TRAVEL PLEDGE</h4>
                        <p>We tread lightly, preserve biodiversity, and empower local Balinese banjars with every expedition.</p>
                    </div>
                </div>

                {{-- Navigation Column --}}
                <div class="bs-footer-nav">
                    <h4>EXPLORE &amp; MANAGE</h4>
                    <ul>
                        <li><a href="{{ url('/') }}">Home</a></li>
                        <li><a href="{{ url('/destinations') }}">Destinations</a></li>
                        <li><a href="{{ url('/about') }}">About Us</a></li>
                        @if(env('FEATURE_JOURNEYS', true))
                        <li><a href="{{ url('/journeys') }}">Journeys</a></li>
                        @endif
                        <li><a href="{{ url('/day-tours') }}">Day Tours</a></li>
                        <li><a href="{{ url('/blog') }}">Journal</a></li>
                        <li><a href="{{ url('/contact') }}">Contact</a></li>
                        <li><a href="{{ url('/privacy-policy') }}">Privacy Policy</a></li>
                        <li><a href="{{ url('/terms-and-conditions') }}">Terms &amp; Conditions</a></li>
                    </ul>
                </div>

                {{-- Newsletter Column --}}
                <div class="bs-footer-newsletter">
                    <h4>SANCTUARY JOURNAL</h4>
                    <p>Receive quiet dispatches, seasonal trail availability, and ecological conservation updates.</p>
                    <form class="bs-newsletter-form" action="{{ url('/newsletter-subscribe') }}" method="POST">
                        @csrf
                        <input type="email" name="email" placeholder="Your email address" required>
                        <button type="submit">Subscribe</button>
                    </form>
                    <div class="bs-footer-socials">
                        @if(!empty($siteSettings['social_instagram']))
                        <a href="{{ $siteSettings['social_instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram">
                            <svg viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"></path></svg>
                        </a>
                        @endif
                        @if(!empty($siteSettings['social_facebook']))
                        <a href="{{ $siteSettings['social_facebook'] }}" target="_blank" rel="noopener" aria-label="Facebook">
                            <svg viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                        </a>
                        @endif
                        <a href="mailto:{{ $siteSettings['contact_email'] ?? 'info@baliscenic.com' }}" aria-label="Email">
                            <svg viewBox="0 0 24 24"><path d="M12 12.713l-11.985-8.713h23.97l-11.985 8.713zm0 2.574l-12-8.725v13.438h24v-13.438l-12 8.725z"></path></svg>
                        </a>
                    </div>
                </div>

            </div>

            {{-- Footer Bottom --}}
            <div class="bs-footer-bottom">
                <p>&copy; {{ date('Y') }} BALI SCENIC. All rights reserved.</p>
                <div class="bs-footer-bottom-links">
                    <a href="{{ url('/privacy-policy') }}">Privacy Policy</a>
                    <a href="{{ url('/terms-and-conditions') }}">Terms of Travel</a>
                </div>
            </div>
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
