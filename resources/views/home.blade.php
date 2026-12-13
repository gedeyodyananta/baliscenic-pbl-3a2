
@extends('layouts.app')
@section('body_class', 'page-home')
@section('main_class', 'main-home')
@section('title', 'Bali Scenic | ' . __('app.hero_subtitle'))
@section('meta_description', __('app.hero_subtitle'))


@section('styles')
<script>
(() => {
    const navigation = window.performance.getEntriesByType('navigation')[0];
    const isEligibleFirstPaint = (navigation?.type ?? 'navigate') === 'navigate'
        && window.scrollY === 0
        && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const clearPendingIntro = () => {
        document.documentElement.classList.remove('welcome-intro-pending');
    };

    if (isEligibleFirstPaint) {
        document.documentElement.classList.add('welcome-intro-pending');
        const preload = (url) => {
            const link = document.createElement('link');
            link.rel = 'preload';
            link.as = 'fetch';
            link.crossOrigin = 'anonymous';
            link.href = url;
            document.head.append(link);
        };
        preload(@js(asset('assets/branding/baliscenic-intro-single.lottie')));
        @unless(\Illuminate\Support\Facades\Vite::isRunningHot())
            preload(@js(\Illuminate\Support\Facades\Vite::asset('node_modules/@lottiefiles/dotlottie-web/dist/dotlottie-player.wasm')));
        @endunless
    }

    window.addEventListener('pagehide', clearPendingIntro, { once: true });
    window.addEventListener('load', clearPendingIntro, { once: true });
})();
</script>
{{-- R-40: preload the hero image; it is the LCP element --}}
<link rel="preload" as="image" href="{{ asset('images/home-hero-coastal-landscape.webp') }}" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('assets/branding/baliscenic-dark.svg') }}" fetchpriority="high">
<x-stylesheet file="home.css" />
@vite(['resources/js/welcome-intro.js'])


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

<div
    class="welcome-intro"
    data-welcome-intro
    aria-hidden="true"
>
    <img
        class="welcome-intro__logo"
        src="{{ asset('assets/branding/baliscenic-dark.svg') }}"
        width="700"
        height="330"
        alt=""
        aria-hidden="true"
    >
    <canvas
        class="welcome-intro__canvas"
        data-welcome-intro-canvas
        data-src="{{ asset('assets/branding/baliscenic-intro-single.lottie') }}"
        width="960"
        height="720"
        aria-hidden="true"
    ></canvas>
</div>

{{-- ═══════════════════════════════════════════════════════
     HERO
═══════════════════════════════════════════════════════ --}}
<section class="hp-hero" id="home" aria-labelledby="home-title">
    <div class="hp-hero-bg" data-hero-slideshow aria-hidden="true">
        <div class="hp-slide is-active">
            <img src="{{ asset('images/home-hero-coastal-landscape.webp') }}"
                 alt="{{ __('app.hp_hero_alt') }}" width="2048" height="1536"
                 fetchpriority="high" decoding="async">
        </div>
        <div class="hp-slide">
            <img src="{{ asset('images/destinations/mount-batur-sunrise.webp') }}"
                 alt="" width="1920" height="1280"
                 loading="lazy" decoding="async">
        </div>
        <div class="hp-slide">
            <img src="{{ asset('images/destinations/jatiluwih-valley.webp') }}"
                 alt="" width="1920" height="1280"
                 loading="lazy" decoding="async">
        </div>
        <div class="hp-slide">
            <img src="{{ asset('images/destinations/beratan-lakeside.webp') }}"
                 alt="" width="1920" height="1280"
                 loading="lazy" decoding="async">
        </div>
    </div>
    <div class="hp-hero-overlay" aria-hidden="true"></div>


    <div class="hp-hero-content">
        <p class="hp-hero-kicker">{{ __('app.hp_hero_kicker') }}</p>
        <h1 class="hp-hero-title" id="home-title">{!! __('app.hero_title') !!}</h1>
        <p class="hp-hero-subtitle">{{ __('app.hero_subtitle') }}</p>
        <a href="{{ route('destinations.index') }}" class="hp-btn-primary">
            {{ __('app.hero_explore_btn') }}
        </a>
    </div>

</section>

{{-- ═══════════════════════════════════════════════════════
     FEATURED DESTINATIONS
═══════════════════════════════════════════════════════ --}}
<section class="hp-journey" id="featured-destinations" aria-labelledby="destinations-title">
    <header class="hp-journey-heading hp-inner hp-reveal">
        <div>
            <span class="hp-eyebrow">{{ __('app.section_destinations') }}</span>
            <h2 class="hp-section-title" id="destinations-title">{{ __('app.section_destinations_h') }}</h2>
        </div>
        <a href="{{ route('destinations.index') }}" class="hp-view-all">
            {{ __('app.view_all') }}
        </a>
    </header>

    @forelse($destinations->take(3) as $i => $dest)
        @php
            $image = $dest->cardImageUrl();
            $chapter = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
        @endphp
        <article class="hp-chapter hp-chapter-{{ $i % 2 === 0 ? 'image-first' : 'image-last' }} hp-reveal" data-featured-destination="{{ $dest->id }}">
            <a class="hp-chapter-image" href="{{ route('destinations.show', $dest->slug) }}"
               aria-label="{{ $dest->localizedName() }}">
                @if($image)
                    <img src="{{ $image }}" alt="{{ $dest->localizedName() }}"
                         width="1200" height="900" loading="lazy" decoding="async">
                @endif
            </a>
            <div class="hp-chapter-copy">
                <x-field-notes.chapter :number="$chapter" tone="forest" class="hp-chapter-signature" />
                @if($dest->category)
                    <span class="hp-chapter-category">{{ $dest->localizedCategory() }}</span>
                @endif
                <h3 class="hp-chapter-title">{{ $dest->localizedName() }}</h3>
                <p class="hp-chapter-location">{{ $dest->displayLocation(__('app.hp_location_fallback')) }}</p>
                <x-destination-rating :destination="$dest" class="hp-chapter-rating" />
                <p class="hp-chapter-description">{{ Str::limit(($dest->localizedDescription() ?? ''), 170) }}</p>
                <div class="hp-chapter-bottom">
                    <p class="hp-chapter-price">
                        <span>{{ __('app.ticket_price') }}</span>
                        <strong>{{ $dest->formatted_ticket_price }}</strong>
                        <span>{{ __('app.per_person') }}</span>
                    </p>
                    <a href="{{ route('destinations.show', $dest->slug) }}" class="hp-chapter-link">
                        {{ __('app.hero_explore_btn') }}
                    </a>
                </div>
            </div>
        </article>
    @empty
        <p class="hp-empty-state">{{ __('app.no_destinations') }}</p>
    @endforelse
    @if($destinations->take(3)->isNotEmpty())
        <x-field-notes.divider tone="forest" class="hp-field-notes-divider" />
    @endif
</section>

@if($discoverMore->isNotEmpty())
<section class="hp-more" id="discover-more" aria-labelledby="more-title">
    <div class="hp-inner">
        <header class="hp-more-heading hp-reveal">
            <div>
                <span class="hp-eyebrow">{{ __('app.hp_more_eyebrow') }}</span>
                <h2 class="hp-section-title" id="more-title">{{ __('app.hp_more_title') }}</h2>
            </div>
            <a href="{{ route('destinations.index') }}" class="hp-view-all">
                {{ __('app.view_all') }}
            </a>
        </header>

        <div class="hp-more-list">
            @foreach($discoverMore as $destination)
                @php $image = $destination->cardImageUrl(); @endphp
                <article class="hp-more-item hp-reveal{{ $image ? '' : ' hp-more-item--no-photo' }}" data-discover-destination="{{ $destination->id }}">
                    @if($image)
                        <a class="hp-more-image" href="{{ route('destinations.show', $destination->slug) }}" aria-label="{{ $destination->localizedName() }}">
                            <img src="{{ $image }}" alt="{{ $destination->localizedName() }}"
                                 width="720" height="540" loading="lazy" decoding="async">
                        </a>
                    @endif
                    <div class="hp-more-copy">
                        @if($destination->category)
                            <span class="hp-chapter-category">{{ $destination->localizedCategory() }}</span>
                        @endif
                        <h3 class="hp-more-title">{{ $destination->localizedName() }}</h3>
                        @if($destination->location)
                            <p class="hp-more-location">{{ $destination->displayLocation(__('app.hp_location_fallback')) }}</p>
                        @endif
                        @if($destination->localizedDescription())
                            <p class="hp-more-description">{{ Str::limit($destination->localizedDescription(), 170) }}</p>
                        @endif
                        <div class="hp-more-bottom">
                            <p class="hp-chapter-price">
                                <span>{{ __('app.ticket_price') }}</span>
                                <strong>{{ $destination->formatted_ticket_price }}</strong>
                                <span>{{ __('app.per_person') }}</span>
                            </p>
                            <a href="{{ route('destinations.show', $destination->slug) }}" class="hp-more-link">
                                {{ __('app.hero_explore_btn') }}
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif


<section class="hp-steps" aria-labelledby="steps-title">
    <div class="hp-inner">
        <header class="hp-steps-heading hp-reveal">
            <span class="hp-eyebrow">{{ __('app.hp_steps_eyebrow') }}</span>
            <h2 class="hp-section-title" id="steps-title">{{ __('app.hp_journey_title') }}</h2>
        </header>
        <ol class="hp-steps-list">
            @foreach(['discover', 'choose', 'book', 'experience'] as $index => $step)
                <li class="hp-step hp-reveal hp-reveal-d{{ min($index + 1, 3) }}">
                    <span class="hp-step-number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ __('app.hp_journey_' . $step) }}</h3>
                    <p>{{ __('app.hp_journey_' . $step . '_copy') }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     STORY / ETHOS
═══════════════════════════════════════════════════════ --}}
<section class="hp-story" aria-labelledby="story-title">
    <div class="hp-inner">
        <div class="hp-story-grid">

            <div class="hp-story-media hp-reveal">
                <img src="{{ asset('images/destinations/bali-terraces-golden-light.webp') }}"
                     alt="{{ __('app.hp_fallback_story_alt') }}" width="1200" height="1800"
                     loading="eager" decoding="async">
            </div>

            <div class="hp-story-copy hp-reveal hp-reveal-d1">
                <span class="hp-eyebrow">
                    {{ __('app.hp_story_eyebrow') }}
                </span>
                <h2 class="hp-story-title" id="story-title">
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
<section class="hp-section hp-reviews" aria-labelledby="reviews-title">
    <div class="hp-inner">
        <div class="hp-section-header hp-reveal">
            <div>
                <span class="hp-eyebrow">{{ __('app.section_reviews') }}</span>
                <h2 class="hp-section-title" id="reviews-title">{{ __('app.section_reviews_h') }}</h2>
            </div>
        </div>
        <div class="hp-reviews-grid">
            @foreach($latestReviews as $i => $review)
            <div class="hp-review-card hp-reveal hp-reveal-d{{ min($i + 1, 3) }}">
                <div class="hp-review-stars" role="img" aria-label="{{ $review->rating }} {{ __('app.dest_rating_of') }} 5">
                    @for($s = 1; $s <= 5; $s++)
                        <i class="fa-solid fa-star {{ $s <= $review->rating ? 'is-filled' : 'is-unfilled' }}" aria-hidden="true"></i>
                    @endfor
                </div>
                <p class="hp-review-text">"{{ Str::limit($review->comment, 120) }}"</p>
                <p class="hp-review-author">{{ $review->booking?->user?->name ?? __('app.dest_visitor') }}</p>
                <p class="hp-review-dest">{{ $review->destination?->localizedName() ?? '' }}</p>
                @if($review->booking?->hasReviewPaymentEvidence())
                    <p class="review-disclosure">{{ __('review.verified_booking') }}</p>
                @endif
                @if($review->rewardVoucher)
                    <p class="review-disclosure">{{ __('app.review_incentive_disclosure') }}</p>
                @endif
                <x-review-report :review="$review" />
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="hp-closing" id="closing-cta" aria-labelledby="closing-title">
    <img src="{{ asset('images/destinations/button.webp') }}"
         alt="" width="2048" height="1365" loading="lazy" decoding="async">
    <div class="hp-closing-overlay" aria-hidden="true"></div>
    <div class="hp-closing-content hp-reveal">
        <span class="hp-eyebrow">{{ __('app.hp_closing_eyebrow') }}</span>
        <h2 id="closing-title">{{ __('app.hp_closing_title') }}</h2>
        <a href="{{ route('destinations.index') }}" class="hp-btn-primary">
            {{ __('app.hp_closing_action') }}
        </a>
    </div>
</section>

{{-- FAQ removed — see Information page (/informasi) --}}

@endsection

@section('scripts')
<script>
(function() {
    document.documentElement.classList.add('hp-reveal-ready');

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
<script>
(function () {
    var slideshow = document.querySelector('[data-hero-slideshow]');
    if (!slideshow) return;

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var slides = Array.prototype.slice.call(slideshow.querySelectorAll('.hp-slide'));
    if (slides.length < 2) return;

    var current = 0;
    var busy = false;
    var INTERVAL = 4000;
    var timer = null;

    // Preload and decode an image; returns a Promise that always resolves
    function preloadSlide(index) {
        var img = slides[index].querySelector('img');
        if (!img) return Promise.resolve();
        if (img.complete) return img.decode ? img.decode().catch(function () {}) : Promise.resolve();
        return new Promise(function (resolve) {
            img.onload = function () {
                resolve(img.decode ? img.decode().catch(function () {}) : undefined);
            };
            img.onerror = resolve;
        });
    }

    function advance() {
        if (busy) return;
        busy = true;

        var outIndex = current;
        var inIndex  = (current + 1) % slides.length;
        var outSlide = slides[outIndex];
        var inSlide  = slides[inIndex];

        // Under reduced-motion: instant swap, no transition
        if (reduce) {
            outSlide.classList.remove('is-active');
            inSlide.classList.add('is-active');
            current = inIndex;
            busy = false;
            return;
        }

        // Preload the incoming image, then crossfade
        preloadSlide(inIndex).then(function () {
            // Phase 1: incoming slide appears on top (z:2, opacity 0 to 1)
            // Outgoing slide stays visible underneath (z:1, opacity:1) via is-leaving

            outSlide.classList.add('is-leaving');       // pin outgoing visible
            outSlide.classList.remove('is-active');     // remove is-active but is-leaving holds opacity:1

            inSlide.classList.add('is-entering');       // z:2, opacity:0 + transition

            // Force paint before triggering transition
            void inSlide.offsetWidth;

            inSlide.classList.add('is-active');         // triggers opacity:0→1 over 1.2s

            // After transition completes, clean up
            var done = false;
            function cleanup() {
                if (done) return;
                done = true;
                inSlide.removeEventListener('transitionend', cleanup);
                inSlide.removeEventListener('transitioncancel', cleanup);

                // Outgoing is fully covered; hide and reset
                outSlide.classList.remove('is-leaving');
                outSlide.style.opacity = '';

                // Incoming is now the settled active slide
                inSlide.classList.remove('is-entering');

                current = inIndex;
                busy = false;

                // Preload the next slide while this one is showing
                preloadSlide((inIndex + 1) % slides.length);
            }

            inSlide.addEventListener('transitionend', cleanup, { once: true });
            inSlide.addEventListener('transitioncancel', cleanup, { once: true });

            // Safety fallback in case transitionend never fires
            setTimeout(cleanup, 1400);
        });
    }

    // Pause slideshow while tab is hidden
    function stop() { clearInterval(timer); timer = null; }
    function start() {
        if (timer) return;
        timer = setInterval(advance, INTERVAL);
    }

    document.addEventListener('visibilitychange', function () {
        document.hidden ? stop() : start();
    });

    // Kick off: preload slide 2 immediately so it is ready on first advance
    preloadSlide(1);
    start();
}());
</script>
@endsection
