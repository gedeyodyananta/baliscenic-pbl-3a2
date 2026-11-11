@extends('layouts.app')

@section('body_class', 'page-home')
@section('main_class', 'main-home')

@section('title', 'BALI SCENIC — Mindful Nature Travel & Sanctuary Exploration')
@section('meta_description', 'Explore hidden lakes, misty forests, cascading waterfalls, and protected landscapes in Bali beyond the ordinary.')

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
@endsection

@section('content')

{{-- ═══ HERO ═══ --}}
<section class="bs-hero" id="home">
    <div class="bs-hero-bg"
         style="background-image: url('{{ asset($heroWebp) }}');">
    </div>
    <div class="bs-hero-overlay"></div>

    <div class="bs-hero-content">

        {{-- Badge --}}
        <div class="bs-hero-badge">
            <span class="bs-hero-badge-dot"></span>
            <span>DISCOVER BALI'S NATURAL SANCTUARIES</span>
        </div>

        {{-- Headline --}}
        <h1 class="bs-hero-title">Find Your Quiet Place in Bali.</h1>
        <p class="bs-hero-subtitle">
            Explore hidden lakes, misty forests, cascading waterfalls, and protected landscapes beyond the ordinary.
        </p>

        {{-- Search bar --}}
        <div class="bs-hero-search">
            <form action="{{ url('/destinations') }}" method="GET">
                <span class="bs-search-icon material-symbols-outlined">search</span>
                <input type="text" name="q" placeholder="Search sanctuaries, waterfalls, or serene lakes...">
                <button type="submit">
                    <span>SEARCH</span>
                    <span class="material-symbols-outlined">arrow_forward</span>
                </button>
            </form>
        </div>

        {{-- CTA Buttons --}}
        <div class="bs-hero-btns">
            <a href="{{ url('/destinations') }}" class="bs-btn-primary-hero">EXPLORE DESTINATIONS</a>
            <a href="{{ url('/about') }}" class="bs-btn-ghost-hero">OUR STORY</a>
        </div>
    </div>
</section>

{{-- ═══ CURATED DESTINATIONS ═══ --}}
<section class="bs-destinations" id="destinations">
    <div class="bs-destinations-inner">

        <div class="bs-section-header">
            <div class="bs-section-header-left">
                <span class="bs-section-label">CURATED FOR YOUR JOURNEY</span>
                <h2>Places Worth Longing For</h2>
            </div>
            <a href="{{ url('/destinations') }}" class="bs-view-all">
                VIEW ALL DESTINATIONS
                <span class="material-symbols-outlined" style="font-size:15px;">arrow_forward</span>
            </a>
        </div>

        <div class="bs-dest-grid">
            @foreach($destinations->take(3) as $dest)
            <article class="bs-dest-card">
                <div class="bs-dest-card-media">
                    @if($dest->image_path)
                    <img src="{{ asset($dest->image_path) }}" alt="{{ $dest->name }}" loading="lazy" decoding="async">
                    @else
                    <img src="{{ asset('images/placeholder.jpg') }}" alt="{{ $dest->name }}" loading="lazy" decoding="async">
                    @endif
                    <span class="bs-dest-card-badge">{{ $dest->region ?? 'BALI' }}</span>
                </div>
                <div class="bs-dest-card-body">
                    <div>
                        <div class="bs-dest-card-location">
                            <span class="material-symbols-outlined">location_on</span>
                            <span>{{ $dest->region ?? 'Bali' }}, Indonesia</span>
                        </div>
                        <h3 class="bs-dest-card-title">{{ $dest->name }}</h3>
                        <p class="bs-dest-card-desc">{{ Str::limit($dest->description, 90) }}</p>
                    </div>
                    <div class="bs-dest-card-footer">
                        <div>
                            <span class="bs-dest-card-price-label">Starting from</span>
                            <span class="bs-dest-card-price">IDR 25,000<span class="bs-dest-card-price-unit">/ person</span></span>
                        </div>
                        <a href="{{ url('/destinations/' . $dest->slug) }}" class="bs-dest-card-arrow" aria-label="Details {{ $dest->name }}">
                            <span class="material-symbols-outlined">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══ STORY / ETHOS ═══ --}}
<section class="bs-story" id="about">
    <div class="bs-story-inner">

        {{-- Image --}}
        <div class="bs-story-media">
            <img src="{{ asset($page['about']['image_main'] ?? 'images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg') }}"
                 alt="Bali Scenic — Mindful Nature" loading="lazy" decoding="async">
            <div class="bs-story-media-caption">
                <span class="bs-story-media-caption-title">Danau Tamblingan · Serenity Preserved</span>
                <span class="bs-story-media-caption-loc">Buleleng</span>
            </div>
        </div>

        {{-- Copy --}}
        <div class="bs-story-copy">
            <span class="bs-story-label">MINDFUL JOURNEYS</span>
            <h2 class="bs-story-title">Slow Down. Let Nature Lead.</h2>
            <p class="bs-story-text">
                At the water's edge, time moves differently. Between ancient forests and morning mist,
                Bali's sacred lakes hold a quiet, humble grace. We tread lightly to honor these waters
                and support village stewards.
            </p>
            <div class="bs-story-features">
                <div class="bs-story-feat">
                    <span class="material-symbols-outlined">eco</span>
                    <p class="bs-story-feat-title">Local Banjar Support</p>
                    <p class="bs-story-feat-desc">Direct village welfare contributions</p>
                </div>
                <div class="bs-story-feat">
                    <span class="material-symbols-outlined">delete_sweep</span>
                    <p class="bs-story-feat-title">Plastic-Free Policy</p>
                    <p class="bs-story-feat-desc">Zero single-use plastic sanctuaries</p>
                </div>
            </div>
            <a href="{{ url('/about') }}" class="bs-btn-cta">
                EXPLORE OUR ETHOS
                <span class="material-symbols-outlined">arrow_forward</span>
            </a>
        </div>
    </div>
</section>

{{-- ═══ FAQ ═══ --}}
<section class="bs-faq" id="faq">
    <div class="bs-faq-inner">
        <div class="bs-faq-header">
            <span class="bs-section-label">BEFORE YOU EMBARK</span>
            <h2>Frequently Asked Questions</h2>
            <p>Essential guidance for a smooth, respectful sanctuary journey.</p>
        </div>
        <div class="bs-faq-list">
            <details class="bs-faq-item" open>
                <summary>
                    <h3>How do I reserve sanctuary visit passes?</h3>
                    <div class="bs-faq-icon">
                        <span class="material-symbols-outlined">keyboard_arrow_down</span>
                    </div>
                </summary>
                <div class="bs-faq-answer">
                    Select your destination and preferred date. Upon confirmation, your digital QR pass is issued instantly for contactless sanctuary admission.
                </div>
            </details>
            <details class="bs-faq-item">
                <summary>
                    <h3>Are daily visitor limits enforced?</h3>
                    <div class="bs-faq-icon">
                        <span class="material-symbols-outlined">keyboard_arrow_down</span>
                    </div>
                </summary>
                <div class="bs-faq-answer">
                    Yes, strict carrying capacity limits safeguard fragile environments and preserve the tranquil, serene atmosphere of each sanctuary.
                </div>
            </details>
            <details class="bs-faq-item">
                <summary>
                    <h3>What etiquette is expected at water sanctuaries?</h3>
                    <div class="bs-faq-icon">
                        <span class="material-symbols-outlined">keyboard_arrow_down</span>
                    </div>
                </summary>
                <div class="bs-faq-answer">
                    Wear modest attire near sacred water sources, carry reusable water containers, and maintain quiet respect for ceremonies and natural stillness.
                </div>
            </details>
        </div>
    </div>
</section>

@endsection

@section('scripts')
<script src="{{ asset('js/home.js') }}" defer></script>
@endsection
