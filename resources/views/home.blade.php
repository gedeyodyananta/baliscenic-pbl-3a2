@extends('layouts.app')
@section('body_class', 'page-home')
@section('main_class', 'main-home')
@section('title', 'Bali Scenic | ' . __('app.hero_subtitle'))
@section('meta_description', __('app.hero_subtitle'))
@section('page_intro_title', __('app.nav_home'))

@section('styles')
{{-- R-40: preload the hero image; it is the LCP element --}}
<link rel="preload" as="image" href="{{ asset('images/home-hero-coastal-landscape.webp') }}" fetchpriority="high">
<link rel="stylesheet" href="{{ asset('css/homepage.css') }}">
<noscript><style>.hp-reveal { opacity: 1; transform: none; }</style></noscript>
@endsection

@section('content')

{{-- ═══════════════════════════════════════════════════════
     HERO
═══════════════════════════════════════════════════════ --}}
<section class="hp-hero" id="home">
    <div class="hp-hero-bg">
        <img src="{{ asset('images/home-hero-coastal-landscape.webp') }}"
             alt="Coastal landscape with green cliffs above a calm sea" width="2048" height="1536"
             fetchpriority="high" decoding="async">
    </div>
    <div class="hp-hero-overlay"></div>

    <div class="hp-hero-content">

        <h1 class="hp-hero-title">{!! __('app.hero_title') !!}</h1>
        <p class="hp-hero-subtitle">{{ __('app.hero_subtitle') }}</p>

        <div class="hp-search">
            <form action="{{ route('destinasi.index') }}" method="GET">
                <div class="hp-search-inner">
                    <i class="fa-solid fa-magnifying-glass hp-search-icon" aria-hidden="true"></i>
                    <label for="hp-search-input" class="sr-only">{{ __('app.hero_search_placeholder') }}</label>
                    <input type="text" id="hp-search-input" name="search"
                           placeholder="{{ __('app.hero_search_placeholder') }}">
                    <button type="submit" class="hp-search-btn">
                        {{ __('app.hero_search_btn') }}
                    </button>
                </div>
            </form>
        </div>

        <div class="hp-hero-btns">
            <a href="{{ route('destinasi.index') }}" class="hp-btn-primary">
                {{ __('app.hero_explore_btn') }}
            </a>
            @guest
            <a href="{{ route('about') }}" class="hp-btn-ghost">
                {{ __('app.hp_ghost_btn') }}
            </a>
            @endguest
        </div>

    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     FEATURED DESTINATIONS
═══════════════════════════════════════════════════════ --}}
<section class="hp-section" style="background:var(--bs-surface);">
    <div class="hp-inner">

        <div class="hp-section-header hp-reveal">
            <div>
                <span class="hp-eyebrow">{{ __('app.section_destinations') }}</span>
                <h2 class="hp-section-title">{{ __('app.section_destinations_h') }}</h2>
            </div>
            <a href="{{ route('destinasi.index') }}" class="hp-view-all">
                {{ __('app.view_all') }}
            </a>
        </div>

        <div class="hp-dest-grid">
            @forelse($destinasi as $i => $dest)
            <a href="{{ route('destinasi.show', $dest->slug) }}"
               class="hp-dest-card hp-reveal hp-reveal-d{{ min($i + 1, 3) }}">
                <div class="hp-dest-card-media">
                    @php $foto = $dest->foto->first(); @endphp
                    <img src="{{ $foto ? $foto->url : asset('images/home.webp') }}"
                         alt="{{ $foto ? $dest->nama_destinasi : 'Bali nature landscape' }}" width="600" height="400"
                         loading="lazy" decoding="async">
                    @if($dest->jenis_wisata_alam)
                        <span class="hp-dest-card-badge">
                            {{ strtoupper($dest->jenis_wisata_alam) }}
                        </span>
                    @endif
                </div>
                <div class="hp-dest-card-body">
                    <div>
                        <div class="hp-dest-card-loc">
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            {{ $dest->lokasi ?? 'Bali' }}, Indonesia
                        </div>
                        <h3 class="hp-dest-card-name">{{ $dest->nama_destinasi }}</h3>
                        <p class="hp-dest-card-desc">{{ Str::limit($dest->deskripsi, 90) }}</p>
                    </div>
                    <div class="hp-dest-card-footer">
                        <div>
                            <span class="hp-dest-price-label">{{ __('app.ticket_price') }}</span>
                            <span class="hp-dest-price">
                                {{ $dest->harga_format }}
                                <span class="hp-dest-price-unit">{{ __('app.per_person') }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            </a>
            @empty
            <p style="grid-column:1/-1;text-align:center;padding:60px 0;
                      font-family:var(--font-sans);font-size:14px;color:var(--bs-on-surface-var);">
                {{ __('app.no_destinations') }}
            </p>
            @endforelse
        </div>

    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     STORY / ETHOS
═══════════════════════════════════════════════════════ --}}
<section class="hp-section hp-story">
    <div class="hp-inner">
        <div class="hp-story-grid">

            @php
                $storyDest = $destinasi->get(2) ?? $destinasi->first();
                $fotoStory = $storyDest?->foto->first();
                // Only label the image with the destination name when a real
                // destination photo is shown; the fallback is a generic landscape.
                $hasStoryPhoto = (bool) $fotoStory;
                $storyImage = $fotoStory?->url ?? asset('images/misty-mountain-landscape.webp');
                $storyAlt = $hasStoryPhoto
                    ? $storyDest->nama_destinasi
                    : 'Misty mountain landscape in the tropical highlands';
            @endphp

            <div class="hp-story-media hp-reveal">
                <img src="{{ $storyImage }}" alt="{{ $storyAlt }}"
                     width="2048" height="1365" loading="lazy" decoding="async">
                @if($hasStoryPhoto)
                    <div class="hp-story-caption">
                        <span class="hp-story-caption-title">{{ $storyDest->nama_destinasi }}</span>
                        <span class="hp-story-caption-loc">{{ $storyDest->lokasi ?? 'Bali' }}</span>
                    </div>
                @endif
            </div>

            <div class="hp-story-copy hp-reveal hp-reveal-d1">
                <span class="hp-eyebrow">
                    {{ __('app.hp_story_eyebrow') }}
                </span>
                <h2 class="hp-story-title">
                    {{ __('app.hp_story_title') }}
                </h2>
                <p class="hp-story-text">
                    {{ __('app.hp_story_body') }}
                </p>
                <div class="hp-story-feats">
                    <div class="hp-story-feat">
                        <i class="fa-solid fa-leaf" aria-hidden="true"></i>
                        <span class="hp-story-feat-title">
                            {{ __('app.hp_story_feat_1_title') }}
                        </span>
                        <span class="hp-story-feat-desc">
                            {{ __('app.hp_story_feat_1_desc') }}
                        </span>
                    </div>
                    <div class="hp-story-feat">
                        <i class="fa-solid fa-recycle" aria-hidden="true"></i>
                        <span class="hp-story-feat-title">
                            {{ __('app.hp_story_feat_2_title') }}
                        </span>
                        <span class="hp-story-feat-desc">
                            {{ __('app.hp_story_feat_2_desc') }}
                        </span>
                    </div>
                </div>
                <a href="{{ route('about') }}" class="hp-btn-cta">
                    {{ __('app.hp_story_cta') }}
                </a>
            </div>

        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     REVIEWS
═══════════════════════════════════════════════════════ --}}
@if($ulasanTerbaru->count() > 0)
<section class="hp-section hp-reviews">
    <div class="hp-inner">
        <div class="hp-section-header hp-reveal">
            <div>
                <span class="hp-eyebrow">{{ __('app.section_reviews') }}</span>
                <h2 class="hp-section-title">{{ __('app.section_reviews_h') }}</h2>
            </div>
        </div>
        <div class="hp-reviews-grid">
            @foreach($ulasanTerbaru as $i => $ulasan)
            <div class="hp-review-card hp-reveal hp-reveal-d{{ min($i + 1, 3) }}">
                <div class="hp-review-stars" aria-label="{{ $ulasan->rating }} {{ __('app.dest_rating_of') }} 5">
                    @for($s = 1; $s <= 5; $s++)
                        <i class="fa-solid fa-star" aria-hidden="true"
                           style="color:{{ $s <= $ulasan->rating ? '#c59b27' : '#e0e2dc' }};"></i>
                    @endfor
                </div>
                <p class="hp-review-text">"{{ Str::limit($ulasan->komentar, 120) }}"</p>
                <p class="hp-review-author">{{ $ulasan->pemesanan?->user?->nama ?? __('app.dest_visitor') }}</p>
                <p class="hp-review-dest">{{ $ulasan->destinasi?->nama_destinasi ?? '' }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════════════════════════════════════════════
     FAQ
═══════════════════════════════════════════════════════ --}}
<section class="hp-section hp-faq">
    <div class="hp-faq-inner">
        <div class="hp-faq-header hp-reveal">
            <span class="hp-eyebrow">{{ __('app.faq_label') }}</span>
            <h2 class="hp-section-title">{{ __('app.faq_title') }}</h2>
            <p>{{ __('app.faq_subtitle') }}</p>
        </div>
        <div class="hp-faq-list">
            @foreach([
                ['q' => __('app.faq_1_q'), 'a' => __('app.faq_1_a')],
                ['q' => __('app.faq_2_q'), 'a' => __('app.faq_2_a')],
                ['q' => __('app.faq_3_q'), 'a' => __('app.faq_3_a')],
            ] as $i => $faq)
            <details class="hp-faq-item hp-reveal hp-reveal-d{{ $i + 1 }}" {{ $i === 0 ? 'open' : '' }}>
                <summary>
                    <h3>{{ $faq['q'] }}</h3>
                    <div class="hp-faq-icon" aria-hidden="true">
                        <i class="fa-solid fa-chevron-down"></i>
                    </div>
                </summary>
                <div class="hp-faq-answer">{{ $faq['a'] }}</div>
            </details>
            @endforeach
        </div>
    </div>
</section>

@endsection

@section('scripts')
<script>
(function() {
    const items = document.querySelectorAll('.hp-reveal');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduce || !('IntersectionObserver' in window)) {
        items.forEach(function(el) { el.classList.add('hp-visible'); });
        return;
    }

    const io = new IntersectionObserver(function(entries) {
        entries.forEach(function(e) {
            if (e.isIntersecting) {
                e.target.classList.add('hp-visible');
                io.unobserve(e.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

    items.forEach(function(el) { io.observe(el); });
})();
</script>
@endsection
