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
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'Bali Scenic',
    'url' => url('/'),
    'description' => __('app.hero_subtitle'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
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

        <h1 class="hp-hero-title">
            {!! __('app.hero_title') !!}
        </h1>
        <p class="hp-hero-subtitle">{{ __('app.hero_subtitle') }}</p>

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
            <a href="{{ route('destinations.index') }}" class="hp-view-all">
                {{ __('app.view_all') }}
            </a>
        </div>

        <div class="hp-dest-grid">
            @forelse($destinations as $i => $dest)
            <a href="{{ route('destinations.show', $dest->slug) }}"
               class="hp-dest-card hp-reveal hp-reveal-d{{ min($i + 1, 3) }}">
                <div class="hp-dest-card-media">
                    @php $photo = $dest->photos->first(); @endphp
                    <img src="{{ $photo ? $photo->url : asset('images/home.webp') }}"
                         alt="{{ $photo ? $dest->localizedName() : 'Bali nature landscape' }}" width="600" height="400"
                         loading="lazy" decoding="async">
                    @if($dest->category)
                        <span class="hp-dest-card-badge">
                            {{ strtoupper($dest->localizedCategory()) }}
                        </span>
                    @endif
                </div>
                <div class="hp-dest-card-body">
                    <div>
                        <div class="hp-dest-card-loc">
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            {{ $dest->location ?? 'Bali' }}, Indonesia
                        </div>
                        <h3 class="hp-dest-card-name">{{ $dest->localizedName() }}</h3>
                        <p class="hp-dest-card-desc">{{ Str::limit(($dest->localizedDescription() ?? ''), 90) }}</p>
                    </div>
                    <div class="hp-dest-card-footer">
                        <div>
                            <span class="hp-dest-price-label">{{ __('app.ticket_price') }}</span>
                            <span class="hp-dest-price">
                                {{ $dest->formatted_ticket_price }}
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
                $storyDest = $destinations->get(2) ?? $destinations->first();
                $storyPhoto = $storyDest?->photos->first();
                // Only label the image with the destination name when a real
                // destination photo is shown; the fallback is a generic landscape.
                $hasStoryPhoto = (bool) $storyPhoto;
                $storyImage = $storyPhoto?->url ?? asset('images/misty-mountain-landscape.webp');
                $storyAlt = $hasStoryPhoto
                    ? $storyDest->localizedName()
                    : 'Misty mountain landscape in the tropical highlands';
            @endphp

            <div class="hp-story-media hp-reveal">
                <img src="{{ $storyImage }}" alt="{{ $storyAlt }}"
                     width="2048" height="1365" loading="lazy" decoding="async">
                @if($hasStoryPhoto)
                    <div class="hp-story-caption">
                        <span class="hp-story-caption-title">{{ $storyDest->localizedName() }}</span>
                        <span class="hp-story-caption-loc">{{ $storyDest->location ?? 'Bali' }}</span>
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
@if($latestReviews->count() > 0)
<section class="hp-section hp-reviews">
    <div class="hp-inner">
        <div class="hp-section-header hp-reveal">
            <div>
                <span class="hp-eyebrow">{{ __('app.section_reviews') }}</span>
                <h2 class="hp-section-title">{{ __('app.section_reviews_h') }}</h2>
            </div>
        </div>
        <div class="hp-reviews-grid">
            @foreach($latestReviews as $i => $review)
            <div class="hp-review-card hp-reveal hp-reveal-d{{ min($i + 1, 3) }}">
                <div class="hp-review-stars" aria-label="{{ $review->rating }} {{ __('app.dest_rating_of') }} 5">
                    @for($s = 1; $s <= 5; $s++)
                        <i class="fa-solid fa-star" aria-hidden="true"
                           style="color:{{ $s <= $review->rating ? '#c59b27' : '#e0e2dc' }};"></i>
                    @endfor
                </div>
                <p class="hp-review-text">"{{ Str::limit($review->comment, 120) }}"</p>
                <p class="hp-review-author">{{ $review->booking?->user?->name ?? __('app.dest_visitor') }}</p>
                <p class="hp-review-dest">{{ $review->destination?->localizedName() ?? '' }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- FAQ removed — see Information page (/informasi) --}}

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
