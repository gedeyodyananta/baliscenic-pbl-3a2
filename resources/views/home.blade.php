
@extends('layouts.app')
@section('body_class', 'page-home')
@section('main_class', 'main-home')
@section('title', 'Bali Scenic | ' . __('app.hero_subtitle'))
@section('meta_description', __('app.hero_subtitle'))


@push('head_early')
<script>
(() => {
    const root = document.documentElement;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const navigation = performance.getEntriesByType('navigation')[0];
    const cookie = 'bali_welcome_seen=1';

    if ((navigation?.type ?? 'navigate') !== 'navigate' || scrollY !== 0 || motion.matches
        || document.cookie.split('; ').includes(cookie)) return;

    const budget = 1950;
    root.classList.add('welcome-intro-active');
    document.cookie = cookie + '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');

    const timeout = setTimeout(finish, budget);
    window.addEventListener('animationend', handleAnimationEnd);
    window.addEventListener('pagehide', finish, { once: true });
    motion.addEventListener('change', handleMotionChange);
    window.addEventListener('scroll', handleScroll, { passive: true });

    function finish() {
        clearTimeout(timeout);
        window.removeEventListener('animationend', handleAnimationEnd);
        window.removeEventListener('pagehide', finish);
        window.removeEventListener('scroll', handleScroll);
        motion.removeEventListener('change', handleMotionChange);
        root.classList.remove('welcome-intro-active');
        document.querySelector('[data-welcome-intro]')?.remove();
        window.dispatchEvent(new Event('welcome-intro:finished'));
    }

    function handleMotionChange(event) {
        if (event.matches) finish();
    }

    function handleScroll() {
        if (scrollY > 0) finish();
    }

    function handleAnimationEnd(event) {
        if (event.animationName === 'welcome-logo-fade' && event.target.matches('.welcome-intro__logo')) finish();
    }
})();
</script>
@endpush

@section('styles')
{{-- R-40: preload the hero image; it is the LCP element --}}
<link rel="preload" as="image" href="{{ asset('images/home-hero/kelingking-mobile.webp') }}" media="(max-width: 700px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('images/home-hero/kelingking-desktop.webp') }}" media="(width > 700px)" imagesrcset="{{ asset('images/home-hero/kelingking-medium.webp') }} 1440w, {{ asset('images/home-hero/kelingking-desktop.webp') }} 2400w" imagesizes="100vw" fetchpriority="high">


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
    <x-welcome-ink-logo />
</div>

{{-- ═══════════════════════════════════════════════════════
     HERO
═══════════════════════════════════════════════════════ --}}
@php
    $eyebrowCls = 'block mb-3 font-sans text-[12px]/[1.5] font-bold tracking-[0.12em] uppercase text-[var(--bs-primary)]';
    $sectionTitleCls = 'max-w-[720px] m-0 text-[var(--bs-on-surface)] public-section-title';
    $btnPrimaryCls = 'inline-flex min-h-[50px] items-center justify-center py-[13px] px-[25px] border border-[var(--bs-primary)] rounded-[var(--bs-radius)] bg-[var(--bs-primary)] text-[var(--bs-on-dark)] font-sans text-[12px]/[1.4] font-bold tracking-[0.07em] text-center no-underline uppercase transition-[background-color,color,border-color] duration-[160ms] ease-out motion-reduce:transition-none hover:border-[var(--bs-primary-dark)] hover:bg-[var(--bs-primary-dark)] hover:text-[var(--bs-on-dark)] active:bg-[var(--bs-pressed-dark)] focus-visible:outline-3 focus-visible:outline-[var(--bs-secondary)] focus-visible:outline-offset-4';
    $viewAllCls = 'inline-flex min-h-[44px] items-center text-[var(--bs-primary)] font-sans text-[12px] font-bold tracking-[0.07em] no-underline uppercase whitespace-nowrap hover:text-[var(--bs-primary-dark)] focus-visible:outline-3 focus-visible:outline-[var(--bs-secondary)] focus-visible:outline-offset-4';
    $heroPhotos = [
        ['kelingking', 2400, 1350],
        ['batur', 1920, 1440],
        ['jatiluwih', 2400, 1350],
        ['beratan', 1920, 1062],
    ];
@endphp

<section class="hp-hero" id="home" aria-labelledby="home-title" data-cursor-tone="ivory">
    <img class="hp-hero-wordmark" src="{{ asset('assets/branding/baliscenic-ivory-wordmark.svg') }}" alt="Bali Scenic" width="188" height="21">
    <div class="absolute inset-0 -z-[1] overflow-hidden bg-[var(--bs-primary-dark)]" data-hero-slideshow>
        @foreach($heroPhotos as [$photo, $width, $height])
            <div @class(['hp-slide', 'is-active' => $loop->first]) aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
                <picture>
                    <source media="(max-width: 700px)" {{ $loop->first ? 'srcset' : 'data-srcset' }}="{{ asset("images/home-hero/{$photo}-mobile.webp") }}">
                    <img class="block w-full h-full object-cover object-[center_43%]" {{ $loop->first ? 'src' : 'data-src' }}="{{ asset("images/home-hero/{$photo}-desktop.webp") }}"
                         alt="" width="{{ $width }}" height="{{ $height }}" decoding="async"
                         @if($loop->first)
                             srcset="{{ asset('images/home-hero/kelingking-medium.webp') }} 1440w, {{ asset('images/home-hero/kelingking-desktop.webp') }} 2400w"
                             sizes="100vw" fetchpriority="high"
                         @endif>
                </picture>
                <div class="absolute inset-0 bg-[linear-gradient(90deg,rgba(0,20,12,0.72)_0%,rgba(0,20,12,0.4)_48%,rgba(0,20,12,0.06)_100%),linear-gradient(0deg,rgba(0,20,12,0.66)_0%,transparent_54%)] max-[700px]:bg-[linear-gradient(90deg,rgba(0,20,12,0.64),rgba(0,20,12,0.15)),linear-gradient(0deg,rgba(0,20,12,0.68),transparent_72%)]" aria-hidden="true"></div>
                <div class="container-page hp-hero-edge">
                    <p class="hp-hero-location">
                        <span class="hp-hero-location__name">{{ __('app.hero_location_' . $photo . '.name') }}</span>
                        <span class="hp-hero-location__area">{{ __('app.hero_location_' . $photo . '.area') }}</span>
                    </p>
                </div>
            </div>
        @endforeach
    </div>


    <div class="container-page">
        <p class="m-0 mb-[22px] max-[700px]:mb-4 text-[var(--bs-on-dark)] font-sans text-[12px]/[1.5] font-bold tracking-[0.18em] uppercase">{{ __('app.hp_hero_kicker') }}</p>
        <h1 class="max-w-[760px] max-[700px]:max-w-[560px] m-0 text-[var(--bs-on-dark)] public-hero-title" id="home-title">{!! __('app.hero_title') !!}</h1>
        <p class="max-w-[570px] max-[700px]:max-w-[480px] m-0 mb-8 max-[700px]:mb-6 text-[var(--bs-on-dark)] public-hero-description">{{ __('app.hero_subtitle') }}</p>
        <a href="{{ route('destinations.index') }}" class="{{ $btnPrimaryCls }}">
            {{ __('app.hero_explore_btn') }}
        </a>
    </div>

    <div class="container-page hp-hero-edge">
        <span class="hp-hero-scroll" aria-hidden="true"></span>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     FEATURED DESTINATIONS
═══════════════════════════════════════════════════════ --}}
<section class="hp-journey public-section max-[700px]:py-[78px] max-[700px]:pb-[84px] overflow-hidden bg-[var(--bs-surface)]" id="featured-destinations" aria-labelledby="destinations-title">
    <header class="container-page flex items-end max-[700px]:items-start max-[380px]:flex-col justify-between gap-6 max-[380px]:gap-[15px] mb-12 hp-reveal">
        <div>
            <span class="{{ $eyebrowCls }}">{{ __('app.section_destinations') }}</span>
            <h2 class="{{ $sectionTitleCls }}" id="destinations-title">{{ __('app.section_destinations_h') }}</h2>
        </div>
        <a href="{{ route('destinations.index') }}" class="{{ $viewAllCls }}">
            {{ __('app.view_all') }}
        </a>
    </header>

    @forelse($destinations->take(3) as $i => $dest)
        @php
            $image = $dest->cardImageUrl();
            $isFirst = $i % 2 === 0;
        @endphp
        <article class="container-page grid max-[700px]:flex max-[700px]:flex-col max-[700px]:items-stretch {{ $isFirst ? 'hp-chapter-image-first grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]' : 'hp-chapter-image-last grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]' }} items-center gap-[clamp(24px,4vw,56px)] max-[700px]:gap-0 mb-[clamp(56px,6vw,80px)] last-of-type:mb-0 hp-reveal" data-featured-destination="{{ $dest->id }}">
            <a class="hp-chapter-image relative block w-full aspect-[3/2] overflow-hidden bg-[var(--bs-image-placeholder)] {{ $isFirst ? 'col-start-1 row-start-1' : 'col-start-2 row-start-1' }} focus-visible:outline-3 focus-visible:outline-[var(--bs-secondary)] focus-visible:outline-offset-4" href="{{ route('destinations.show', $dest->slug) }}"
               aria-label="{{ $dest->localizedName() }}">
                @if($image)
                    <img class="block w-full h-full object-cover object-center transition-transform duration-[220ms] ease-out motion-reduce:transition-none hover:scale-[1.02]" src="{{ $image }}" alt="{{ $dest->localizedName() }}"
                         width="1200" height="800" loading="lazy" decoding="async">
                @endif
            </a>
            <div class="w-full {{ $isFirst ? 'col-start-2 row-start-1' : 'col-start-1 row-start-1' }} p-[42px_44px] max-[1000px]:p-[32px_28px] max-[700px]:p-[24px_20px] bg-[#F0EBE3]">
                @if($dest->category)
                    <span class="block mb-[10px] max-[700px]:mb-[7px] text-[var(--bs-on-surface-var)] font-sans text-[12px]/[1.5] font-bold tracking-[0.12em] uppercase">{{ $dest->localizedCategory() }}</span>
                @endif
                <h3 class="m-0 text-[var(--bs-on-surface)] public-card-title public-card-title--featured">{{ $dest->localizedName() }}</h3>
                <p class="mt-[13px] mb-[23px] max-[700px]:mt-2 max-[700px]:mb-[15px] text-[var(--bs-on-surface-var)] font-sans text-[14px]/[1.5]">{{ $dest->displayLocation(__('app.hp_location_fallback')) }}</p>
                <x-destination-rating :destination="$dest" class="hp-chapter-rating" />
                <p class="max-w-[480px] m-0 text-[var(--bs-on-surface-var)] public-body">{{ Str::limit(($dest->localizedDescription() ?? ''), 170) }}</p>
                <div class="hp-chapter-bottom flex flex-wrap items-center max-[700px]:items-end max-[380px]:items-stretch max-[380px]:flex-col justify-between gap-5 max-[700px]:gap-3 mt-[34px] max-[700px]:mt-[22px] pt-6 max-[700px]:pt-[17px] border-t border-[var(--bs-outline-strong)]">
                    <p class="grid gap-[3px] m-0 text-[var(--bs-on-surface-var)] font-sans text-[12px]/[1.5]">
                        <span>{{ __('app.ticket_price') }}</span>
                        <strong class="text-[var(--bs-on-surface)] text-[16px]">{{ $dest->formatted_ticket_price }}</strong>
                        <span>{{ __('app.per_person') }}</span>
                    </p>
                    <a href="{{ route('destinations.show', $dest->slug) }}" class="{{ $btnPrimaryCls }} !min-h-[48px] !py-[11px] !px-[17px] whitespace-nowrap max-[700px]:flex-none max-[380px]:w-full">
                        {{ __('app.hero_explore_btn') }}
                    </a>
                </div>
            </div>
        </article>
    @empty
        <p class="container-page text-[var(--bs-on-surface-var)] font-sans text-[15px]/[1.6]">{{ __('app.no_destinations') }}</p>
    @endforelse
    @if($destinations->take(3)->isNotEmpty())
        <x-field-notes.divider tone="forest" class="mt-[26px]" />
    @endif
</section>

@if($discoverMore->isNotEmpty())
<section class="hp-more public-section max-[700px]:pt-[76px] max-[700px]:pb-[84px]" id="discover-more" aria-labelledby="more-title">
    <div class="container-page">
        <header class="flex items-end max-[700px]:items-start max-[380px]:flex-col justify-between gap-6 max-[380px]:gap-[15px] mb-12 max-[700px]:mb-[30px] hp-reveal">
            <div>
                <span class="{{ $eyebrowCls }}">{{ __('app.hp_more_eyebrow') }}</span>
                <h2 class="{{ $sectionTitleCls }}" id="more-title">{{ __('app.hp_more_title') }}</h2>
            </div>
            <a href="{{ route('destinations.index') }}" class="{{ $viewAllCls }}">
                {{ __('app.view_all') }}
            </a>
        </header>

        <div class="border-t border-[var(--bs-outline)]">
            @foreach($discoverMore as $destination)
                @php $image = $destination->cardImageUrl(); @endphp
                <article class="grid {{ $image ? 'grid-cols-[minmax(220px,0.8fr)_minmax(0,1.2fr)] max-[700px]:grid-cols-1 gap-[clamp(28px,5vw,72px)] max-[700px]:gap-[21px] max-[380px]:gap-[18px]' : 'hp-more-item--no-photo grid-cols-1 gap-0' }} items-center py-[30px] max-[700px]:py-[22px] border-b border-[var(--bs-outline)] hp-reveal" data-discover-destination="{{ $destination->id }}">
                    @if($image)
                        <a class="hp-more-image block min-w-0 aspect-[3/2] max-[700px]:aspect-[4/3] overflow-hidden bg-[var(--bs-image-placeholder)] cursor-pointer focus-visible:outline-3 focus-visible:outline-[var(--bs-secondary)] focus-visible:outline-offset-4" href="{{ route('destinations.show', $destination->slug) }}" aria-label="{{ $destination->localizedName() }}">
                            <img class="block w-full h-full object-cover transition-transform duration-[220ms] ease-out motion-reduce:transition-none hover:scale-[1.02]" src="{{ $image }}" alt="{{ $destination->localizedName() }}"
                                 width="720" height="540" loading="lazy" decoding="async">
                        </a>
                    @endif
                    <div class="min-w-0 {{ $image ? '' : 'col-span-full max-w-[760px]' }}">
                        @if($destination->category)
                            <span class="block mb-[10px] text-[var(--bs-on-surface-var)] font-sans text-[12px]/[1.5] font-bold tracking-[0.12em] uppercase">{{ $destination->localizedCategory() }}</span>
                        @endif
                        <h3 class="m-0 text-[var(--bs-on-surface)] public-card-title public-card-title--featured">{{ $destination->localizedName() }}</h3>
                        @if($destination->location)
                            <p class="mt-[10px] mb-[13px] text-[var(--bs-on-surface-var)] font-sans text-[14px]/[1.5]">{{ $destination->displayLocation(__('app.hp_location_fallback')) }}</p>
                        @endif
                        @if($destination->localizedDescription())
                            <p class="max-w-[580px] m-0 text-[var(--bs-on-surface-var)] public-body">{{ Str::limit($destination->localizedDescription(), 170) }}</p>
                        @endif
                        <div class="flex items-center max-[700px]:items-start max-[700px]:flex-wrap justify-between gap-6 max-[700px]:gap-3 mt-6 pt-[18px] border-t border-[var(--bs-outline)]">
                            <p class="grid gap-[3px] m-0 text-[var(--bs-on-surface-var)] font-sans text-[12px]/[1.5]">
                                <span>{{ __('app.ticket_price') }}</span>
                                <strong class="text-[var(--bs-on-surface)] text-[16px]">{{ $destination->formatted_ticket_price }}</strong>
                                <span>{{ __('app.per_person') }}</span>
                            </p>
                            <a href="{{ route('destinations.show', $destination->slug) }}" class="inline-flex min-h-[44px] items-center text-[var(--bs-primary)] font-sans text-[12px] font-bold tracking-[0.06em] no-underline uppercase cursor-pointer hover:text-[var(--bs-primary-dark)] focus-visible:outline-3 focus-visible:outline-[var(--bs-secondary)] focus-visible:outline-offset-4">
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


<section class="py-20 pb-[116px] max-[700px]:py-14 max-[700px]:pb-[84px] bg-[var(--bs-primary-dark)] text-[var(--bs-on-dark)]" aria-labelledby="steps-title">
    <div class="container-page">
        <header class="max-w-[720px] mb-16 max-[700px]:mb-[42px] hp-reveal">
            <span class="{{ $eyebrowCls }} !text-[var(--bs-secondary)]">{{ __('app.hp_steps_eyebrow') }}</span>
            <h2 class="{{ $sectionTitleCls }} !text-[var(--bs-on-dark)]" id="steps-title">{{ __('app.hp_journey_title') }}</h2>
        </header>
        <ol class="grid grid-cols-4 max-[1000px]:grid-cols-2 max-[1000px]:gap-y-9 max-[700px]:grid-cols-1 max-[700px]:gap-y-0 p-0 m-0 list-none">
            @foreach(['discover', 'choose', 'book', 'experience'] as $index => $step)
                <li class="min-w-0 pt-[23px] pr-[26px] border-t border-white/[0.42] {{ $index > 0 ? 'pl-6 border-l border-l-white/[0.22]' : '' }} {{ $index === 2 ? 'max-[1000px]:pl-0 max-[1000px]:border-l-0' : '' }} max-[700px]:py-[19px_0_22px] max-[700px]:px-0 max-[700px]:border-l-0 hp-reveal hp-reveal-d{{ min($index + 1, 3) }}">
                    <span class="block mb-[25px] max-[700px]:mb-3 text-[var(--bs-secondary)] font-sans text-[12px] font-bold tracking-[0.1em]">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="m-0 mb-[10px] text-[var(--bs-on-dark)] public-card-title">{{ __('app.hp_journey_' . $step) }}</h3>
                    <p class="max-w-[250px] max-[700px]:max-w-[440px] m-0 text-white/[0.86] public-body">{{ __('app.hp_journey_' . $step . '_copy') }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     STORY / ETHOS
═══════════════════════════════════════════════════════ --}}
<section class="public-section border-y border-[var(--bs-outline)] bg-[var(--bs-surface-low)] [&_a:focus-visible]:outline-3 [&_a:focus-visible]:outline-[var(--bs-secondary)] [&_a:focus-visible]:outline-offset-4" aria-labelledby="story-title">
    <div class="container-page">
        <div class="grid grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] max-[700px]:grid-cols-1 gap-[76px] max-[1000px]:gap-[44px] max-[700px]:gap-[34px] items-center">

            <div class="hp-story-media relative min-h-[590px] max-[1000px]:min-h-[500px] max-[700px]:min-h-0 max-[700px]:aspect-[4/3] overflow-hidden bg-[var(--bs-image-placeholder)] hp-reveal">
                <img class="block w-full h-full min-h-[590px] max-[1000px]:min-h-[500px] max-[700px]:min-h-0 max-[700px]:aspect-[4/3] object-cover" src="{{ asset('images/destinations/bali-terraces-golden-light.webp') }}"
                     alt="{{ __('app.hp_fallback_story_alt') }}" width="1200" height="1800"
                     loading="eager" decoding="async">
            </div>

            <div class="flex flex-col items-start hp-reveal hp-reveal-d1">
                <span class="{{ $eyebrowCls }}">
                    {{ __('app.hp_story_eyebrow') }}
                </span>
                <h2 class="m-0 mb-[18px] text-[var(--bs-on-surface)] public-section-title" id="story-title">
                    {{ __('app.hp_story_title') }}
                </h2>
                <p class="m-0 mb-7 text-[var(--bs-on-surface-var)] font-sans text-[15px]/[1.8] max-[700px]:text-[14px]">
                    {{ __('app.hp_story_body') }}
                </p>
                <div class="grid gap-0 w-full m-0 mb-[30px] border-t border-[var(--bs-outline)]">
                    <div class="py-[17px] border-b border-[var(--bs-outline)]">
                        <i data-lucide="leaf" class="hidden" aria-hidden="true"></i>
                        <span class="block text-[var(--bs-on-surface)] font-sans text-[15px] font-bold">
                            {{ __('app.hp_story_feat_1_title') }}
                        </span>
                        <span class="block mt-1 text-[var(--bs-on-surface-var)] font-sans text-[14px]/[1.6]">
                            {{ __('app.hp_story_feat_1_desc') }}
                        </span>
                    </div>
                    <div class="py-[17px] border-b border-[var(--bs-outline)]">
                        <i data-lucide="recycle" class="hidden" aria-hidden="true"></i>
                        <span class="block text-[var(--bs-on-surface)] font-sans text-[15px] font-bold">
                            {{ __('app.hp_story_feat_2_title') }}
                        </span>
                        <span class="block mt-1 text-[var(--bs-on-surface-var)] font-sans text-[14px]/[1.6]">
                            {{ __('app.hp_story_feat_2_desc') }}
                        </span>
                    </div>
                </div>
                <a href="{{ route('about') }}" class="inline-flex min-h-[48px] items-center py-3 px-[21px] border border-[var(--bs-primary)] rounded-[var(--bs-radius)] bg-transparent text-[var(--bs-primary)] font-sans text-[12px] font-bold tracking-[0.06em] no-underline uppercase transition-[background-color,color] duration-[160ms] ease-out motion-reduce:transition-none hover:bg-[var(--bs-primary)] hover:text-[var(--bs-on-dark)] active:bg-[var(--bs-pressed-dark)] active:text-[var(--bs-on-dark)]">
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
<section class="public-section bg-[var(--bs-surface)]" aria-labelledby="reviews-title">
    <div class="container-page">
        <div class="flex items-end justify-between gap-6 mb-[42px] max-[700px]:mb-[31px] pb-[25px] max-[700px]:pb-5 border-b border-[var(--bs-outline)] hp-reveal">
            <div>
                <span class="{{ $eyebrowCls }}">{{ __('app.section_reviews') }}</span>
                <h2 class="{{ $sectionTitleCls }}" id="reviews-title">{{ __('app.section_reviews_h') }}</h2>
            </div>
        </div>
        <div class="grid grid-cols-3 max-[700px]:grid-cols-1 gap-7 max-[700px]:gap-[34px]">
            @foreach($latestReviews as $i => $review)
            <div class="hp-review-card hp-reveal hp-reveal-d{{ min($i + 1, 3) }} min-w-0 pt-[26px] max-[700px]:pt-[19px] border-t-2 border-[var(--bs-primary)]">
                <div class="dest-detail-review__stars inline-flex gap-[0.18rem] mb-[17px] text-[0.8125rem] text-[var(--bs-charcoal-muted)]" role="img" aria-label="{{ $review->rating }} {{ __('app.dest_rating_of') }} 5">
                    @for($s = 1; $s <= 5; $s++)
                        <i data-lucide="star" class="{{ $s <= $review->rating ? 'is-filled text-[var(--bs-rating)]' : '' }}" aria-hidden="true"></i>
                    @endfor
                </div>
                <p class="m-0 mb-[21px] text-[var(--bs-on-surface)] font-serif text-[19px]/[1.55]">"{{ Str::limit($review->comment, 120) }}"</p>
                <p class="m-0 text-[var(--bs-primary)] font-sans text-[13px] font-bold">{{ $review->booking?->user?->name ?? __('app.dest_visitor') }}</p>
                <p class="mt-[5px] mb-0 text-[var(--bs-on-surface-var)] font-sans text-[13px]">{{ $review->destination?->localizedName() ?? '' }}</p>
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

<section class="hp-closing relative grid min-h-[560px] max-[700px]:min-h-[450px] max-[380px]:min-h-[400px] place-items-center overflow-hidden isolate py-24 max-[700px]:py-[76px] bg-[var(--bs-primary-dark)] text-center [&_a:focus-visible]:outline-3 [&_a:focus-visible]:outline-[var(--bs-secondary)] [&_a:focus-visible]:outline-offset-[5px]" id="closing-cta" aria-labelledby="closing-title">
    <img class="absolute inset-0 -z-[1] w-full h-full block object-cover object-[center_56%]" src="{{ asset('images/destinations/button.webp') }}"
         alt="" width="2048" height="1365" loading="lazy" decoding="async">
    <div class="absolute inset-0 -z-[1] w-full h-full bg-[rgba(0,20,12,0.74)]" aria-hidden="true"></div>
    <div class="container-page hp-closing__content hp-reveal">
        <span class="{{ $eyebrowCls }} !text-[var(--bs-secondary)]">{{ __('app.hp_closing_eyebrow') }}</span>
        <h2 class="m-0 mb-[29px] text-[var(--bs-on-dark)] public-section-title" id="closing-title">{{ __('app.hp_closing_title') }}</h2>
        <a href="{{ route('destinations.index') }}" class="{{ $btnPrimaryCls }} !border-[var(--bs-on-dark)] !bg-[var(--bs-on-dark)] !text-[var(--bs-primary-dark)] hover:!border-[var(--bs-secondary)] hover:!bg-[var(--bs-secondary)] hover:!text-[var(--bs-primary-dark)] active:!border-[var(--bs-pressed-dark)] active:!bg-[var(--bs-pressed-dark)] active:!text-[var(--bs-on-dark)]">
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
    }, { threshold: 0.05, rootMargin: '0px 0px -16px 0px' });

    items.forEach(function(el) { io.observe(el); });
})();
</script>
<script>
(function () {
    var slideshow = document.querySelector('[data-hero-slideshow]');
    if (!slideshow) return;

    var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var slides = Array.prototype.slice.call(slideshow.querySelectorAll('.hp-slide'));
    if (slides.length < 2) return;

    var current = 0;
    var busy = false;
    var INTERVAL = 4000;
    var timer = null;

    async function preloadSlide(index) {
        var slide = slides[index];
        var source = slide.querySelector('source');
        var img = slide.querySelector('img');
        if (img.dataset.src) {
            source.srcset = source.dataset.srcset;
            img.src = img.dataset.src;
            delete img.dataset.src;
        }
        try {
            await img.decode();
        } catch {
            return false;
        }
        return img.naturalWidth > 0;
    }

    async function advance() {
        if (busy || motion.matches) return;
        busy = true;

        var inIndex = (current + 1) % slides.length;
        var loaded = await preloadSlide(inIndex);
        if (!loaded || motion.matches || document.hidden) {
            busy = false;
            return;
        }

        var outSlide = slides[current];
        var inSlide = slides[inIndex];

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
            outSlide.setAttribute('aria-hidden', 'true');
            inSlide.setAttribute('aria-hidden', 'false');
            busy = false;

            // Preload the next slide while this one is showing
            preloadSlide((inIndex + 1) % slides.length);
        }

        inSlide.addEventListener('transitionend', cleanup, { once: true });
        inSlide.addEventListener('transitioncancel', cleanup, { once: true });

        // Safety fallback in case transitionend never fires
        setTimeout(cleanup, 1400);
    }

    // Pause slideshow while tab is hidden
    function stop() { clearInterval(timer); timer = null; }
    function start() {
        if (timer || motion.matches || document.hidden || document.documentElement.classList.contains('welcome-intro-active')) return;
        timer = setInterval(advance, INTERVAL);
    }

    motion.addEventListener('change', function () {
        if (motion.matches) stop();
        else start();
    });

    document.addEventListener('visibilitychange', function () {
        document.hidden ? stop() : start();
    });

    window.addEventListener('welcome-intro:finished', start, { once: true });
    start();
}());
</script>
@endsection
