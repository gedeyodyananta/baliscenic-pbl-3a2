@extends('layouts.app')

@section('body_class', 'page-home')
@section('main_class', 'main-home')

@section('title', $page['seo']['title'] ?? 'Avondora Travels')
@section('meta_description', $page['seo']['meta_description'] ?? '')

@section('og_image')
images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg
@endsection

@section('head_preload')
@php
    $heroPoster = 'images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg';
    $heroWebp = \App\Support\Media::bestSource($heroPoster);
@endphp
<link rel="preload" as="image" href="{{ asset($heroWebp) }}" fetchpriority="high">
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('css/homepage.css') }}">
<link rel="stylesheet" href="{{ asset('css/homepage-post.css') }}" media="print" onload="this.media='all'">
<link rel="stylesheet" href="{{ asset('css/homepage-luxury.css') }}" media="print" onload="this.media='all'">
<noscript>
<link rel="stylesheet" href="{{ asset('css/homepage-post.css') }}">
<link rel="stylesheet" href="{{ asset('css/homepage-luxury.css') }}">
</noscript>
@endsection

@section('content')
{{-- Luxury cursor elements --}}
<div class="lx-cursor-dot" id="lxCursorDot"></div>
<div class="lx-cursor-ring" id="lxCursorRing"></div>
{{-- Scroll progress bar --}}
<div class="lx-scroll-progress"><div class="lx-scroll-bar" id="lxScrollBar"></div></div>

<section class="hp-hero" id="home">
    @php $heroPoster = asset('images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg'); @endphp
    <div class="hp-hero-video-wrap" style="background-image: url('{{ $heroPoster }}');">
        <video autoplay muted playsinline preload="none" id="hp-hero-video" poster="{{ $heroPoster }}" data-src="{{ asset($page['hero']['video']) }}"></video>
    </div>
    <div class="hp-hero-overlay"></div>
    <div class="hp-hero-shine"></div>

    <div class="hp-hero-content">
        <span class="hp-hero-label">{{ $page['hero']['label'] }}</span>
        <h1 class="hp-hero-title">
            <span class="hp-hero-title-main">{{ $page['hero']['title_line1'] }}</span>
            <span class="hp-hero-title-sub">
                {{ $page['hero']['title_line2'] }}
                <span class="hp-hero-title-gold">{{ $page['hero']['title_gold'] }}</span>
            </span>
        </h1>
        <p class="hp-hero-subtitle">{{ $page['hero']['subtitle'] }}</p>
        <div class="hp-hero-btns">
            @if(env('FEATURE_JOURNEYS', true))
            <a href="{{ url('/journeys') }}" class="btn btn-gold hp-hero-btn"><i class="fa-solid fa-compass"></i> Explore Journeys</a>
            @endif
            <a href="{{ url('/day-tours') }}" class="hp-hero-btn-outline"><i class="fa-solid fa-sun"></i> Book Day Tours</a>
            <a href="{{ url('/plan') }}" class="hp-hero-btn-outline"><i class="fa-solid fa-calendar-check"></i> Plan Your Journey</a>
        </div>
        <div class="hp-hero-scroll"><span class="hp-scroll-label">Scroll</span><div class="hp-scroll-line"></div></div>
    </div>

    <div class="hp-hero-stats">
        @foreach($page['stats'] as $stat)
        <div class="hp-stat"><span class="hp-stat-num">{{ $stat['value'] }}</span><span class="hp-stat-label">{{ $stat['label'] }}</span></div>
        @endforeach
    </div>
</section>

{{-- ═══ POST-HERO: Modern Luxury Editorial Layout ═══ --}}
<div class="hp-body">

<section class="hp-lx hp-lx-about" id="about-home">
    <div class="container hp-lx-pad">
        <div class="hp-lx-about-grid">
            <div class="hp-lx-about-visual hp-reveal-left">
                <div class="hp-lx-frame hp-lx-frame-main">
                    <img src="{{ asset($page['about']['image_main']) }}" alt="Sri Lanka landscapes" loading="lazy" decoding="async">
                </div>
                <div class="hp-lx-frame hp-lx-frame-accent">
                    <img src="{{ asset($page['about']['image_accent']) }}" alt="Ceylon tea country" loading="lazy" decoding="async">
                </div>
                <div class="hp-lx-float-badge">
                    <span class="hp-lx-badge-num">{{ $page['about']['badge_num'] }}</span>
                    <span class="hp-lx-badge-txt">{{ $page['about']['badge_txt'] }}</span>
                </div>
                <div class="hp-lx-award-chip">
                    <i class="fa-solid fa-award"></i>
                    <div><strong>{{ $page['about']['award_txt'] }}</strong><small>{{ $page['about']['award_sub'] }}</small></div>
                </div>
            </div>
            <div class="hp-lx-about-copy hp-reveal-right">
                <div class="hp-lx-head">
                    <span class="hp-lx-label">{{ $page['about']['label'] }}</span>
                    <h2 class="hp-lx-title">{!! $page['about']['title'] !!}</h2>
                </div>
                <p class="hp-lx-lead">{{ $page['about']['lead'] }}</p>
                <p class="hp-lx-text">{{ $page['about']['text'] }}</p>
                <blockquote class="hp-lx-quote">{{ $page['about']['story'] }}</blockquote>
                <div class="hp-lx-pillars">
                    @foreach($page['about']['pillars'] as $pillar)
                    <div class="hp-lx-pillar"><i class="fa-solid {{ $pillar['icon'] }}"></i><span>{{ $pillar['label'] }}</span></div>
                    @endforeach
                </div>
                <a href="{{ url('/about') }}" class="btn btn-gold hp-lx-btn">Discover Our Story <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </div>
    </div>
</section>

<section class="hp-lx hp-lx-services" id="services">
    <div class="container hp-lx-pad">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['services']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['services']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['services']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-svc-grid">
            @foreach($page['services']['items'] as $i => $svc)
            <article class="hp-lx-svc-card hp-reveal hp-reveal-d{{ min($i % 4 + 1, 4) }} {{ $i === 0 ? 'hp-lx-svc-featured' : '' }}">
                <div class="hp-lx-svc-media">
                    <img src="{{ asset($svc['img']) }}" alt="{{ $svc['title'] }}" loading="lazy" decoding="async">
                </div>
                <div class="hp-lx-svc-body">
                    <div class="hp-lx-svc-icon"><i class="fa-solid {{ $svc['icon'] }}"></i></div>
                    <h3>{{ $svc['title'] }}</h3>
                    <p>{{ $svc['desc'] }}</p>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>

<section class="hp-lx hp-lx-commit" id="commitment">
    <div class="container hp-lx-pad">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['commitment']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['commitment']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['commitment']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-commit-row hp-reveal">
            @foreach($page['commitment']['items'] as $c)
            <div class="hp-lx-commit-item">
                <span class="hp-lx-commit-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div class="hp-lx-commit-icon"><i class="fa-solid {{ $c['icon'] }}"></i></div>
                <h4>{{ $c['title'] }}</h4>
                <p>{{ $c['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="hp-lx hp-lx-why" id="why-us"
    style="background-image: url('{{ asset('images/homepage/sigiriya/shutterstock_1316574398.jpg') }}');">
    <div class="hp-lx-why-bg-overlay"></div>
    <div class="container hp-lx-pad" style="position:relative;z-index:2;">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['why']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['why']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['why']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-why-showcase">
            @foreach($page['why']['items'] as $i => $w)
            <article class="hp-lx-why-row {{ $i % 2 === 1 ? 'hp-lx-why-row-reverse' : '' }} hp-reveal hp-reveal-d{{ min($i % 4 + 1, 4) }}">
                <div class="hp-lx-why-visual">
                    <img src="{{ asset($w['img']) }}" alt="{{ $w['title'] }}" loading="lazy" decoding="async">
                    <span class="hp-lx-why-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="hp-lx-why-copy">
                    <div class="hp-lx-why-icon"><i class="fa-solid {{ $w['icon'] }}"></i></div>
                    <h3>{{ $w['title'] }}</h3>
                    <p>{{ $w['desc'] }}</p>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>


@if(env('FEATURE_JOURNEYS', true))
<section class="hp-lx hp-lx-tours" id="featured-tours">
    <div class="container hp-lx-pad">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['featured_tours']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['featured_tours']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['featured_tours']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-tour-grid">
            @foreach($tours as $i => $tour)
            <article class="hp-lx-tour-card hp-reveal hp-reveal-d{{ min($i+1,4) }}">
                <div class="hp-lx-tour-media">
                    <img src="{{ asset($tour->image_path) }}" alt="{{ $tour->title }}" loading="lazy" decoding="async">
                    <div class="hp-lx-tour-badges">
                        <span>{{ $tour->duration_days }}D / {{ $tour->duration_nights }}N</span>
                        @if($tour->category)<span class="gold">{{ $tour->category }}</span>@endif
                    </div>
                    <a href="{{ url('/tours/'.$tour->slug) }}" class="hp-lx-tour-cta btn btn-gold">View Itinerary</a>
                </div>
                <div class="hp-lx-tour-info">
                    <div class="hp-lx-tour-meta">
                        <span class="rating"><i class="fa-solid fa-star"></i> {{ $tour->rating }}</span>
                        @if($tour->price)<span class="price">From ${{ number_format($tour->price, 0) }}</span>@endif
                    </div>
                    <p class="hp-lx-tour-sub">{{ $tour->subtitle }}</p>
                    <h3>{{ $tour->title }}</h3>
                    <p class="hp-lx-tour-excerpt">{{ Str::limit($tour->overview, 90) }}</p>
                    <a href="{{ url('/tours/'.$tour->slug) }}" class="hp-lx-link">Full Itinerary <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </article>
            @endforeach
        </div>
        <div class="hp-lx-cta-row"><a href="{{ url('/journeys') }}" class="btn btn-outline">View All Journeys <i class="fa-solid fa-compass"></i></a></div>
    </div>
</section>
@endif

<section class="hp-lx hp-lx-daytours" id="day-tours-home">
    <div class="container hp-lx-pad">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['day_tours']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['day_tours']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['day_tours']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-day-grid">
            @foreach($dayTours->take(6) as $i => $dt)
            <a href="{{ url('/day-tours/'.$dt->slug) }}" class="hp-lx-day-card hp-reveal hp-reveal-d{{ min($i % 4 + 1, 4) }}">
                <div class="hp-lx-day-media">
                    <img src="{{ asset($dt->image_path) }}" alt="{{ $dt->title }}" loading="lazy" decoding="async">
                    <span class="hp-lx-day-tag">{{ $dt->destination }}</span>
                </div>
                <div class="hp-lx-day-body">
                    <h3>{{ $dt->title }}</h3>
                    <div class="hp-lx-day-meta">
                        <span><i class="fa-solid fa-clock"></i> {{ $dt->duration_hours }}</span>
                        <span class="price">From ${{ number_format($dt->price, 0) }}</span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
        <div class="hp-lx-cta-row"><a href="{{ url('/day-tours') }}" class="btn btn-gold">All {{ $dayTours->count() }} Day Tours <i class="fa-solid fa-arrow-right"></i></a></div>
    </div>
</section>

<section class="hp-lx hp-lx-dest" id="destinations-home">
    <div class="container hp-lx-pad">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['destinations']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['destinations']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['destinations']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-dest-bento hp-reveal">
            @foreach($page['destinations']['items'] as $dest)
            <a href="{{ url($dest['url']) }}" class="hp-lx-dest-card {{ ($dest['large'] ?? '0') === '1' ? 'wide' : '' }}">
                <img src="{{ asset($dest['img']) }}" alt="{{ $dest['title'] }}" loading="lazy" decoding="async">
                <div class="hp-lx-dest-shade"></div>
                <div class="hp-lx-dest-copy">
                    <h3>{{ $dest['title'] }}</h3>
                    <span>{{ $dest['subtitle'] }}</span>
                </div>
                <span class="hp-lx-dest-go"><i class="fa-solid fa-arrow-right"></i></span>
            </a>
            @endforeach
        </div>
        <div class="hp-lx-cta-row"><a href="{{ url('/destinations') }}" class="btn btn-outline">Explore All Destinations <i class="fa-solid fa-globe"></i></a></div>
    </div>
</section>

<section class="hp-lx hp-lx-exp" id="experiences-home">
    <div class="container hp-lx-pad">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['experiences']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['experiences']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['experiences']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-exp-scroll">
            @foreach($page['experiences']['items'] as $i => $exp)
            <a href="{{ url($exp['link']) }}" class="hp-lx-exp-card hp-reveal hp-reveal-d{{ min($i % 4 + 1, 4) }}">
                <div class="hp-lx-exp-media">
                    <img src="{{ asset($exp['img']) }}" alt="{{ $exp['label'] }}" loading="lazy" decoding="async">
                </div>
                <div class="hp-lx-exp-body">
                    <i class="fa-solid {{ $exp['icon'] }}"></i>
                    <span>{{ $exp['label'] }}</span>
                </div>
            </a>
            @endforeach
        </div>
        <div class="hp-lx-cta-row"><a href="{{ url('/experiences') }}" class="btn btn-gold">All Experiences <i class="fa-solid fa-arrow-right"></i></a></div>
    </div>
</section>

<section class="hp-lx hp-lx-testimonials" id="testimonials">
    <div class="container hp-lx-pad hp-lx-test-wrap">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['testimonials']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['testimonials']['title'] }}</h2>
        </div>
        <div class="hp-lx-test-slider" id="testSlider">
            @foreach($page['testimonials']['items'] as $i => $t)
            <div class="hp-lx-test-slide {{ $i === 0 ? 'active' : '' }}">
                <div class="hp-lx-test-stars">★★★★★</div>
                <p class="hp-lx-test-quote">"{{ $t['text'] }}"</p>
                <div class="hp-lx-test-author">
                    <div class="hp-lx-test-av"><i class="fa-solid fa-user"></i></div>
                    <div><strong>{{ $t['name'] }}</strong><span>{{ $t['country'] }}</span></div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="hp-lx-test-controls">
            <button class="hp-lx-test-nav" id="testPrev" aria-label="Previous testimonial"><i class="fa-solid fa-chevron-left"></i></button>
            <div class="hp-lx-test-dots" id="testDots">
                @foreach($page['testimonials']['items'] as $i => $t)
                <button class="hp-lx-test-dot {{ $i === 0 ? 'active' : '' }}" data-slide="{{ $i }}" aria-label="Testimonial {{ $i + 1 }}"></button>
                @endforeach
            </div>
            <button class="hp-lx-test-nav" id="testNext" aria-label="Next testimonial"><i class="fa-solid fa-chevron-right"></i></button>
        </div>
    </div>
</section>

<section class="hp-lx hp-lx-gallery" id="gallery">
    <div class="container hp-lx-pad">
        <div class="hp-lx-head centered hp-reveal">
            <span class="hp-lx-label">{{ $page['gallery']['label'] }}</span>
            <h2 class="hp-lx-title">{{ $page['gallery']['title'] }}</h2>
            <p class="hp-lx-desc">{{ $page['gallery']['subtitle'] }}</p>
        </div>
        <div class="hp-lx-gallery-mosaic hp-reveal">
            @foreach($page['gallery']['items'] as $i => $item)
            <figure class="hp-lx-gallery-cell {{ $i === 0 ? 'tall' : ($i === 3 ? 'wide' : '') }}">
                <img src="{{ asset($item['img']) }}" alt="{{ $item['caption'] }}" loading="lazy" decoding="async">
                <figcaption>{{ $item['caption'] }}</figcaption>
            </figure>
            @endforeach
        </div>
    </div>
</section>

<section class="hp-charm-banner hp-reveal">
    <div class="hp-charm-ambient" aria-hidden="true">
        <span class="hp-charm-orb hp-charm-orb--1"></span>
        <span class="hp-charm-orb hp-charm-orb--2"></span>
        <span class="hp-charm-mesh"></span>
    </div>
    <div class="container">
        <div class="hp-charm-panel-wrap">
            <div class="hp-charm-panel-border" aria-hidden="true"></div>
            <div class="hp-charm-panel">
                <div class="hp-charm-accent" aria-hidden="true"><i class="fa-solid fa-compass"></i></div>
                <div class="hp-charm-copy">
                    <span class="hp-charm-label hp-charm-in hp-charm-in--1">{{ $page['cta']['label'] }}</span>
                    <h2 class="hp-charm-title hp-charm-in hp-charm-in--2">{{ $page['cta']['title'] }}</h2>
                    <p class="hp-charm-sub hp-charm-in hp-charm-in--3">{{ $page['cta']['subtitle'] }}</p>
                </div>
                <div class="hp-charm-actions">
                    <div class="hp-charm-btns hp-charm-in hp-charm-in--4">
                        <a href="{{ url('/plan') }}" class="btn btn-gold hp-charm-btn"><i class="fa-solid fa-calendar-check"></i> Plan Your Journey</a>
                        <a href="{{ $whatsappUrl ?? \App\Support\Site::whatsappUrl() }}" class="hp-charm-wa hp-charm-btn" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                    </div>
                    <div class="hp-charm-trust hp-charm-in hp-charm-in--5">
                        @foreach($page['cta']['trust'] as $point)
                        <span style="--i: {{ $loop->index }}"><i class="fa-solid fa-check"></i> {{ $point }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

</div>{{-- /.hp-body --}}

@endsection

@section('scripts')
<script src="{{ asset('js/home.js') }}" defer></script>
@endsection
