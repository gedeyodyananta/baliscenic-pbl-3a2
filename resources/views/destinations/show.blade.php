@extends('layouts.app')

@section('title', $destination->localizedName() . ', Bali Scenic')
@section('meta_description', Str::limit(($destination->localizedDescription() ?? ''), 160))
@section('page_intro_title', $destination->localizedName())
@section('body_class', 'page-destination-detail')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/field-notes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/destination-pages.css') }}">
    <link rel="stylesheet" href="{{ asset('css/destination-detail.css') }}?v={{ filemtime(public_path('css/destination-detail.css')) }}">
@endsection

@section('content')
@php
    $coverPhoto = $destination->photos->first();
    [$fallbackSrc, $fallbackW, $fallbackH, $fallbackAlt] = match ($destination->category) {
        'Air Terjun'       => ['images/destinations/twin-waterfalls.webp', 1638, 2048, 'Twin waterfalls in a tropical ravine'],
        'Sawah Terasering' => ['images/destinations/rice-terraces-landscape.webp', 1365, 2048, 'Rice terraces carved into a hillside'],
        'Gunung'           => ['images/destinations/batur.webp', 1600, 900, 'Volcanic mountain landscape'],
        'Pantai'           => ['images/home-hero-coastal-landscape.webp', 2048, 1536, 'Coastal landscape with green cliffs'],
        'Hutan'            => ['images/destinations/forest-waterfall.webp', 1365, 2048, 'Lush tropical forest landscape'],
        'Danau'            => ['images/destinations/misty-mountain-landscape.webp', 2048, 1365, 'Misty highland lake landscape'],
        default            => ['images/destinations/home.webp', 1920, 1280, 'Bali nature landscape'],
    };

    $dedicatedCoverUrl = $destination->cover_image
        ? asset('storage/' . $destination->cover_image)
        : null;
    $heroSrc = $dedicatedCoverUrl ?? $coverPhoto?->url ?? $localDestinationImage ?? asset($fallbackSrc);
    $heroAlt = $dedicatedCoverUrl || $coverPhoto || $localDestinationImage
        ? $destination->localizedName()
        : $fallbackAlt;
    $hasDestinationPhoto = $dedicatedCoverUrl || $coverPhoto || $localDestinationImage;
    $heroW = $hasDestinationPhoto ? 1600 : $fallbackW;
    $heroH = $hasDestinationPhoto ? 900 : $fallbackH;
    $galleryPhotos = $dedicatedCoverUrl ? $destination->photos : $destination->photos->skip(1);
    $galleryPhotos = $galleryPhotos->filter(function ($photo) {
        return str_starts_with($photo->image_path, 'images/')
            ? file_exists(public_path($photo->image_path))
            : \Illuminate\Support\Facades\Storage::disk('public')->exists($photo->image_path);
    });
@endphp

<section class="dest-show-hero dest-detail-hero" aria-labelledby="destination-title">
    <img src="{{ $heroSrc }}"
         alt="{{ $heroAlt }}"
         class="dest-detail-hero__image"
         width="{{ $heroW }}" height="{{ $heroH }}" fetchpriority="high" decoding="async">
    <div class="dest-detail-hero__scrim" aria-hidden="true"></div>

    <div class="dest-detail-hero__content">
        @if($destination->category)
            <p class="dest-detail-hero__category">{{ $destination->localizedCategory() }}</p>
        @endif
        <h1 id="destination-title">{{ $destination->localizedName() }}</h1>
        <p class="dest-detail-hero__location">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            <span>{{ $destination->location ?? 'Bali' }}, Indonesia</span>
        </p>
        @if($destination->localizedDescription())
            <p class="dest-detail-hero__intro">{{ Str::limit($destination->localizedDescription(), 180) }}</p>
        @endif
    </div>
</section>

<div class="dest-detail-main">
    <section class="dest-detail-booking-band" aria-label="{{ __('app.ticket_price') }}" id="destination-booking">
        <div class="container-page">
            <div class="dest-detail-booking">
                <div class="dest-detail-booking__price">
                    <span class="dest-detail-booking__label">{{ __('app.ticket_price') }}</span>
                    <p>{{ $destination->formatted_ticket_price }}</p>
                    <span class="dest-detail-booking__unit">{{ __('app.per_person') }}</span>
                </div>

                <div class="dest-detail-booking__availability">
                    @if($destination->isTemporarilyClosed())
                        <p class="dest-detail-booking__status dest-detail-booking__status--closed">
                            <i class="fa-solid fa-circle-pause" aria-hidden="true"></i>
                            {{ __('app.availability_temporarily_closed') }}
                        </p>
                        <p class="dest-detail-booking__message">{{ __('app.dest_temporarily_closed_desc') }}</p>
                    @else
                        <p class="dest-detail-booking__status">
                            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                            {{ __('app.availability_available') }}
                        </p>
                    @endif
                </div>

                <div class="dest-detail-booking__action">
                    @if(!$destination->isTemporarilyClosed())
                        @auth
                            <a href="{{ route('bookings.create', ['destination_id' => $destination->id]) }}" class="dest-detail-booking__cta">
                                <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                                {{ __('app.dest_book_btn') }}
                            </a>
                        @else
                            <a href="{{ route('login', ['booking_destination' => $destination->slug]) }}" class="dest-detail-booking__cta">
                                <i class="fa-solid fa-user" aria-hidden="true"></i>
                                {{ __('app.dest_login_book') }}
                            </a>
                            <p class="dest-detail-booking__register">
                                {{ __('app.dest_no_account') }}
                                <a href="{{ route('register') }}">{{ __('app.dest_register') }}</a>
                            </p>
                        @endauth
                    @endif
                    <div class="dest-detail-booking__assurance">
                        <span><i class="fa-solid fa-clock" aria-hidden="true"></i>{{ __('app.dest_pay_24h') }}</span>
                        <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>{{ __('app.dest_pay_verified') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if($galleryPhotos->isNotEmpty())
        <section class="dest-detail-gallery-section" data-destination-reveal>
            <header class="dest-detail-gallery__heading">
                <p>{{ __('app.dest_gallery_label') }}</p>
                <h2>{{ $destination->localizedName() }}</h2>
                <div class="dest-detail-gallery__controls" role="group" aria-label="{{ __('app.dest_gallery_controls') }}">
                    @if($galleryPhotos->count() > 1)
                        <button type="button" data-gallery-previous aria-label="{{ __('app.dest_gallery_previous') }}">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        </button>
                    @endif
                    <span class="dest-detail-gallery__counter" aria-live="polite" aria-atomic="true"
                          data-gallery-counter data-label-of="{{ __('app.dest_gallery_of') }}">
                        1 {{ __('app.dest_gallery_of') }} {{ $galleryPhotos->count() }}
                    </span>
                    @if($galleryPhotos->count() > 1)
                        <button type="button" data-gallery-next aria-label="{{ __('app.dest_gallery_next') }}">
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            </header>
            <div class="dest-detail-gallery" data-gallery-track role="region" aria-roledescription="carousel"
                 aria-label="{{ __('app.dest_gallery_label') }}" tabindex="0">
                @foreach($galleryPhotos as $idx => $photo)
                    <figure class="dest-detail-gallery__item" data-gallery-reveal role="group"
                            aria-label="{{ $idx + 1 }} {{ __('app.dest_gallery_of') }} {{ $galleryPhotos->count() }}">
                        <img src="{{ $photo->url }}"
                             alt="{{ $destination->localizedName() }}"
                             width="{{ $idx === 0 ? 1600 : 1200 }}"
                             height="{{ $idx === 0 ? 1000 : 800 }}"
                             loading="lazy" decoding="async">
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="dest-detail-information" aria-label="{{ $destination->localizedName() }}">
        <div class="dest-detail-information__inner">
            <article class="dest-detail-story" data-destination-reveal>
                @if($destination->localizedDescription())
                    <header class="dest-detail-story__heading">
                        @if($destination->category)
                            <p>{{ $destination->localizedCategory() }}</p>
                        @endif
                        <h2>{{ __('app.dest_about') }}</h2>
                    </header>
                    <div class="dest-detail-story__copy">
                        <p>{{ $destination->localizedDescription() }}</p>
                    </div>
                @endif
            </article>

            @if($destination->localizedAdditionalInformation())
                <aside class="dest-detail-notes" data-destination-reveal>
                    <h2>{{ __('app.dest_additional') }}</h2>
                    <p>{{ $destination->localizedAdditionalInformation() }}</p>
                </aside>
            @endif
        </div>
    </section>

    <section class="dest-detail-reviews" aria-labelledby="destination-reviews-title" data-destination-reveal>
        <div class="dest-detail-reviews__inner">
            <header class="dest-detail-reviews__heading">
                <h2 id="destination-reviews-title">{{ __('app.dest_reviews') }}</h2>
                @if($reviewCount > 0)
                    <div class="dest-detail-rating">
                        <span class="dest-detail-rating__stars" aria-label="{{ $averageRating }} {{ __('app.dest_rating_of') }} 5">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star {{ $i <= round($averageRating) ? 'is-filled' : '' }}" aria-hidden="true"></i>
                            @endfor
                        </span>
                        <strong>{{ number_format($averageRating, 1) }}</strong>
                        <span>({{ $reviewCount }})</span>
                    </div>
                @endif
            </header>

            <div class="dest-detail-reviews__list">
                @forelse($reviews as $u)
                    <article class="dest-detail-review">
                        <div class="dest-detail-review__byline">
                            <span class="dest-detail-review__avatar" aria-hidden="true">
                                {{ strtoupper(substr($u->booking?->user?->name ?? __('app.dest_visitor'), 0, 1)) }}
                            </span>
                            <strong>{{ $u->booking?->user?->name ?? __('app.dest_visitor') }}</strong>
                            <span class="dest-detail-review__stars" aria-label="{{ __('app.dest_reviews') }} {{ $u->rating }} {{ __('app.dest_rating_of') }} 5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-solid fa-star {{ $i <= $u->rating ? 'is-filled' : '' }}" aria-hidden="true"></i>
                                @endfor
                            </span>
                        </div>
                        @if($u->comment)
                            <p>{{ $u->comment }}</p>
                        @endif
                        <time datetime="{{ $u->created_at->toDateString() }}">{{ $u->created_at->diffForHumans() }}</time>
                    </article>
                @empty
                    <p class="dest-detail-reviews__empty">{{ __('app.dest_no_reviews') }}</p>
                @endforelse
            </div>
        </div>
    </section>

    @if($relatedDestinations->count() > 0)
        <section class="dest-detail-related" aria-labelledby="destination-related-title" data-destination-reveal>
            <div class="dest-detail-related__inner">
                <h2 id="destination-related-title">{{ __('app.dest_related') }}</h2>
                <div class="dest-detail-related__list">
                    @foreach($relatedDestinations as $terkait)
                        @php $relatedPhoto = $terkait->photos->first(); @endphp
                        <a href="{{ route('destinations.show', $terkait->slug) }}" class="dest-detail-related__link">
                            <img src="{{ $relatedPhoto ? $relatedPhoto->url : asset('images/destinations/home.webp') }}"
                                 alt="{{ $terkait->localizedName() }}" width="480" height="360"
                                 loading="lazy" decoding="async">
                            <span class="dest-detail-related__copy">
                                <strong>{{ $terkait->localizedName() }}</strong>
                                <span>{{ $terkait->location ?? 'Bali' }}</span>
                                <span>{{ $terkait->formatted_ticket_price }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>

<script>
    (() => {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const targets = document.querySelectorAll('[data-destination-reveal]');

        if (!reduceMotion && 'IntersectionObserver' in window && targets.length) {
            document.body.classList.add('destination-detail-motion-ready');
            const observer = new IntersectionObserver((entries, currentObserver) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    currentObserver.unobserve(entry.target);
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
            targets.forEach((target) => observer.observe(target));
        }

        const track = document.querySelector('[data-gallery-track]');
        if (track) {
            const slides = Array.from(track.querySelectorAll('.dest-detail-gallery__item'));
            const counter = document.querySelector('[data-gallery-counter]');
            const previousButton = document.querySelector('[data-gallery-previous]');
            const nextButton = document.querySelector('[data-gallery-next]');
            let activeIndex = 0;
            let frame = 0;

            function updateControls() {
                if (previousButton) previousButton.disabled = activeIndex === 0;
                if (nextButton) nextButton.disabled = activeIndex === slides.length - 1;
            }

            function syncGallery() {
                frame = 0;
                const trackRect = track.getBoundingClientRect();
                const center = trackRect.left + trackRect.width / 2;
                activeIndex = slides.reduce((closest, slide, index) => {
                    const rect = slide.getBoundingClientRect();
                    const distance = Math.abs(rect.left + rect.width / 2 - center);
                    return distance < closest.distance ? { index, distance } : closest;
                }, { index: 0, distance: Infinity }).index;
                if (counter) {
                    counter.textContent = `${activeIndex + 1} ${counter.dataset.labelOf} ${slides.length}`;
                }
                updateControls();
            }

            function scheduleSync() {
                if (!frame) frame = window.requestAnimationFrame(syncGallery);
            }

            function goToSlide(offset) {
                const nextIndex = Math.max(0, Math.min(slides.length - 1, activeIndex + offset));
                slides[nextIndex]?.scrollIntoView({
                    behavior: reduceMotion ? 'instant' : 'smooth',
                    block: 'nearest',
                    inline: 'center',
                });
                activeIndex = nextIndex;
                updateControls();
                scheduleSync();
            }

            track.addEventListener('scroll', scheduleSync, { passive: true });
            previousButton?.addEventListener('click', () => goToSlide(-1));
            nextButton?.addEventListener('click', () => goToSlide(1));
            updateControls();

            if (!reduceMotion && 'IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries, currentObserver) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;
                        entry.target.classList.add('is-image-visible');
                        currentObserver.unobserve(entry.target);
                    });
                }, { threshold: 0.18, rootMargin: '0px 8% 0px 8%' });
                slides.forEach((slide) => imageObserver.observe(slide));
            }

            track.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    goToSlide(-1);
                }
                if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    goToSlide(1);
                }
            });
        }

        const hero = document.querySelector('.dest-detail-hero');
        const heroImage = hero?.querySelector('.dest-detail-hero__image');
        if (hero && heroImage && !reduceMotion && window.matchMedia('(min-width: 761px)').matches) {
            let parallaxFrame = 0;
            const updateHero = () => {
                if (parallaxFrame) return;
                parallaxFrame = window.requestAnimationFrame(() => {
                    parallaxFrame = 0;
                    const bounds = hero.getBoundingClientRect();
                    const offset = Math.max(0, Math.min(36, window.scrollY * 0.035));
                    if (bounds.bottom > 0) heroImage.style.setProperty('--dest-parallax-y', `${offset}px`);
                });
            };
            window.addEventListener('scroll', updateHero, { passive: true });
        }
    })();
</script>

@endsection
