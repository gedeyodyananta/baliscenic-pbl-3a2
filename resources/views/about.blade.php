@extends('layouts.app')

@section('title', __('app.about_title') . ' | Bali Scenic')
@section('tab_title', __('app.nav_about'))
@section('meta_description', __('app.about_page_description'))
@section('body_class', 'page-about bg-bali-soft-ivory')
@section('main_class', '!pt-0')

@php
    $captionClass = 'mt-2 text-[12px]/[1.5] text-bali-charcoal';
    $galleryFigureClass = 'm-0 md:row-span-2 md:row-start-1 md:grid md:grid-rows-subgrid';
    $sectionTitleClass = 'm-0 text-bali-forest public-section-title';
@endphp

@section('content')
<article class="bg-bali-soft-ivory text-bali-charcoal">
    <section class="container-page pt-[clamp(104px,9vw,144px)]" aria-labelledby="about-title">
        <div class="mx-auto max-w-[760px] text-center">
            <h1 id="about-title" class="m-0 text-bali-forest public-hero-title">{{ __('app.about_hero_title') }}</h1>
            <p class="mx-auto mb-0 max-w-[500px] public-hero-description">{{ __('app.about_page_description') }}</p>
        </div>

        <div class="mt-[clamp(28px,4vw,54px)] grid grid-cols-2 items-start gap-x-3 gap-y-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1.95fr)_minmax(0,1fr)] md:items-stretch md:gap-x-[clamp(16px,2.5vw,40px)] md:gap-y-0">
            <figure class="{{ $galleryFigureClass }} col-span-2 md:col-span-1 md:col-start-2">
                <img class="block aspect-[1.55] w-full object-cover md:aspect-[4/3] md:self-end" src="{{ asset('images/destinations/jatiluwih-valley.webp') }}"
                     alt="{{ __('app.about_jatiluwih_alt') }}" width="1920" height="1081" fetchpriority="high" decoding="async">
                <figcaption class="{{ $captionClass }}">{{ __('app.about_jatiluwih_caption') }}</figcaption>
            </figure>
            <figure class="{{ $galleryFigureClass }} md:col-start-1">
                <img class="block aspect-[1.16] w-full object-cover object-[53%_center] md:aspect-[4/5] md:self-end md:object-[40%_center]" src="{{ asset('images/destinations/kelingking-bay.webp') }}"
                     alt="{{ __('app.about_kelingking_alt') }}" width="1920" height="1281" decoding="async">
                <figcaption class="{{ $captionClass }}">{{ __('app.about_kelingking_caption') }}</figcaption>
            </figure>
            <figure class="{{ $galleryFigureClass }} md:col-start-3">
                <img class="block aspect-[1.16] w-full object-cover object-[54%_center] md:aspect-[4/5] md:self-end" src="{{ asset('images/destinations/twin-waterfalls.webp') }}"
                     alt="{{ __('app.about_sekumpul_alt') }}" width="1638" height="2048" decoding="async">
                <figcaption class="{{ $captionClass }}">{{ __('app.about_sekumpul_caption') }}</figcaption>
            </figure>
        </div>
    </section>

    <section class="py-[clamp(52px,7vw,96px)]" aria-labelledby="about-story-title">
        <div class="container-page grid items-center gap-[clamp(28px,6vw,92px)] md:grid-cols-[1.2fr_0.85fr]">
            <div>
                <h2 id="about-story-title" class="{{ $sectionTitleClass }}">{{ __('app.about_story_title') }}</h2>
                <p class="mt-4 mb-0 max-w-[540px] public-body">{{ __('app.about_story_body') }}</p>
                <div class="mt-7 grid gap-x-7 gap-y-5 border-t border-current/20 pt-5 sm:grid-cols-2">
                    <div>
                        <h3 class="m-0 text-bali-forest public-card-title">{{ __('app.about_mission_h') }}</h3>
                        <p class="mt-2 mb-0 public-body">{{ __('app.about_mission') }}</p>
                    </div>
                    <div>
                        <h3 class="m-0 text-bali-forest public-card-title">{{ __('app.about_vision_h') }}</h3>
                        <p class="mt-2 mb-0 public-body">{{ __('app.about_vision') }}</p>
                    </div>
                </div>
            </div>

            <figure class="m-0">
                <img class="block aspect-[1.5] w-full object-cover md:aspect-[1.27]" src="{{ asset('images/destinations/mount-batur-sunrise.webp') }}"
                     alt="{{ __('app.about_hero_image_alt') }}" width="1920" height="1440" loading="lazy" decoding="async">
                <figcaption class="{{ $captionClass }}">{{ __('app.about_hero_caption') }}</figcaption>
            </figure>
        </div>
    </section>

    <section class="bg-bali-forest py-[clamp(50px,6vw,86px)] text-bali-soft-ivory" aria-labelledby="about-identity-title">
        <div class="container-page grid items-center gap-[clamp(24px,5vw,72px)] md:grid-cols-[0.8fr_1.2fr]">
            <div class="relative aspect-[184/226] w-[clamp(100px,13vw,164px)] overflow-hidden md:mx-auto" data-about-logo>
                <x-brand-logo variant="dark" class="absolute top-0 left-1/2 w-[380.435%] max-w-none -translate-x-1/2" />
            </div>
            <div class="max-w-[530px]">
                <h2 id="about-identity-title" class="m-0 text-bali-soft-ivory public-section-title">{{ __('app.about_identity_title') }}</h2>
                <p class="mt-4 mb-0 public-body">{{ __('app.about_identity_name') }}</p>
                <p class="mt-3 mb-0 public-body">{{ __('app.about_identity_logo') }}</p>
            </div>
        </div>
    </section>

    <section class="container-page pt-[clamp(52px,7vw,96px)]" aria-labelledby="about-perspective-title">
        <div class="grid items-start gap-x-[clamp(28px,6vw,92px)] gap-y-4 md:grid-cols-[0.95fr_1.05fr]">
            <h2 id="about-perspective-title" class="{{ $sectionTitleClass }}">{{ __('app.about_perspective_title') }}</h2>
            <p class="m-0 max-w-[540px] public-body">{{ __('app.about_perspective_body') }}</p>
        </div>
        <figure class="m-0 mt-[clamp(24px,3vw,40px)]">
            <img class="block aspect-[1.35] w-full object-cover object-[center_54%] md:aspect-[2.65]" src="{{ asset('images/destinations/beratan-lakeside.webp') }}"
                 alt="{{ __('app.about_bedugul_alt') }}" width="1920" height="1062" loading="lazy" decoding="async">
            <figcaption class="{{ $captionClass }}">{{ __('app.about_bedugul_caption') }}</figcaption>
        </figure>
    </section>

    <section class="container-page flex flex-col items-center py-[clamp(44px,5vw,72px)] text-center" aria-labelledby="about-closing-title">
        <h2 id="about-closing-title" class="{{ $sectionTitleClass }}">{{ __('app.about_cta_h') }}</h2>
        <a class="mt-3 inline-flex min-h-12 items-center text-[14px] font-semibold text-bali-forest underline decoration-bali-sage underline-offset-4 transition-colors hover:decoration-current focus-visible:outline-3 focus-visible:outline-offset-4 motion-reduce:transition-none"
           href="{{ route('destinations.index') }}">{{ __('app.about_hero_action') }}</a>
    </section>
</article>
@endsection

@section('scripts')
<script>
    const aboutLogo = document.querySelector('[data-about-logo]');

    if (aboutLogo && 'IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;

            observer.disconnect();
            if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            const reveal = aboutLogo.animate(
                [{ opacity: 0.15, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }],
                { duration: 620, easing: 'ease-out' }
            );
            const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
            const cancelReveal = event => { if (event.matches) reveal.cancel(); };
            reducedMotion.addEventListener('change', cancelReveal);
            reveal.finished.catch(() => {}).finally(() => reducedMotion.removeEventListener('change', cancelReveal));
        }, { threshold: 0.18 });
        observer.observe(aboutLogo);
    }
</script>
@endsection
