@extends('layouts.app')

@section('title', $destination->localizedName() . ', Bali Scenic')
@section('meta_description', Str::limit(($destination->localizedDescription() ?? ''), 160))

@section('body_class', 'page-destination-detail')

@section('styles')
    <x-stylesheet file="destination-pages.css" />
    <x-stylesheet file="destination-detail.css" />
@endsection

@section('content')
@php
    $photos = $destination->photos->filter(fn ($photo) => $photo->fileExists())->values();

    $dedicatedCoverUrl = $destination->cover_image && \Illuminate\Support\Facades\Storage::disk('public')->exists($destination->cover_image)
        ? asset('storage/' . $destination->cover_image)
        : null;
    $heroSrc = $dedicatedCoverUrl ?? $photos->first()?->url ?? ($localDestinationImages[$destination->slug] ?? null);
    $galleryPhotos = $dedicatedCoverUrl ? $photos : $photos->skip(1)->values();
    $photography = config('destination_photography.' . $destination->slug, []);
    $photoDetails = ($photography['existing'] ?? []) + ($photography['additions'] ?? []);
    $coverFile = $dedicatedCoverUrl ? $destination->cover_image : ($photos->first()?->image_path ?? $heroSrc);
    $coverDetails = $photoDetails[pathinfo($coverFile ?? '', PATHINFO_FILENAME)] ?? [];
    $locale = app()->getLocale();
    $credits = $photos->map(fn ($photo) => $photoDetails[pathinfo($photo->image_path, PATHINFO_FILENAME)] ?? [])
        ->filter(fn ($details) => isset($details['source']));
    $creditNotice = $credits->pluck('notice')->filter()->unique()->implode(', ');
    $visitHours = $destination->localizedOpeningHours();
    $visitDays = $destination->localizedOpenDays();
    $visitAddress = $destination->localizedAddress();
    $facilities = array_values(array_filter(array_map('trim', explode("\n", $destination->localizedFacilities() ?? ''))));
    $guidelines = array_values(array_filter(array_map('trim', explode("\n", $destination->localizedVisitorGuidelines() ?? ''))));
    $visitNotes = $destination->localizedAdditionalInformation();
    $hasVisitorNotes = $facilities !== [] || $guidelines !== [] || filled($visitNotes);
    $visitorNotesLabel = $facilities !== [] || $guidelines !== [] ? 'app.dest_visitor_info' : 'app.dest_additional';
@endphp

<section @class(['dest-show-hero dest-detail-hero', 'dest-detail-hero--kelingking' => $destination->slug === 'pantai-kelingking']) aria-labelledby="destination-title">
    @if($heroSrc)
        <img src="{{ $heroSrc }}" alt="{{ $coverDetails['alt'][$locale] ?? $destination->localizedName() }}"
             class="dest-detail-hero__image" width="{{ $coverDetails['size'][0] ?? 1600 }}"
             height="{{ $coverDetails['size'][1] ?? 900 }}" fetchpriority="high" decoding="async">
    @endif
    <div class="dest-detail-hero__scrim hero-navigation-shade" aria-hidden="true"></div>

    <div class="dest-detail-hero__content">
        @if($destination->category)
            <p class="dest-detail-hero__category">{{ $destination->localizedCategory() }}</p>
        @endif
        <h1 id="destination-title">{{ $destination->localizedName() }}</h1>
        <p class="dest-detail-hero__location">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            <span>{{ $destination->displayLocation('Bali') }}</span>
        </p>
        <x-destination-rating :destination="$destination" :count="$reviewCount" :average="$averageRating" variant="detail" href="#destination-reviews" class="dest-detail-hero__rating" />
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
                    @if($ticketDescription = $destination->localizedTicketDescription())
                        <p class="dest-detail-booking__message">{{ $ticketDescription }}</p>
                    @endif
                </div>

                <div class="dest-detail-booking__action">
                    <x-save-destination-button class="save-destination-button--inverse" :destination="$destination" :saved="in_array($destination->id, $savedDestinationIds, true)" />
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
                </div>
            </div>
        </div>
    </section>

    @if($visitHours || $visitDays || $visitAddress || $destination->maps_url)
        <section class="dest-visit-plan" aria-labelledby="dest-visit-plan-heading">
            <div class="dest-visit-plan__inner">
                <h2 id="dest-visit-plan-heading">{{ __('app.dest_plan_visit') }}</h2>
                <dl class="dest-visit-plan__facts">
                    @if($visitHours || $visitDays)
                        <div>
                            <dt>{{ __('app.dest_opening_hours') }}</dt>
                            <dd>
                                @if($visitDays)
                                    <span>{{ $visitDays }}</span>
                                @endif
                                @if($visitHours)
                                    <span>{{ $visitHours }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if($visitAddress || $destination->maps_url)
                        <div>
                            <dt>{{ __($visitAddress ? 'app.dest_address' : 'app.dest_getting_there') }}</dt>
                            <dd>
                                @if($visitAddress)
                                    <span>{{ $visitAddress }}</span>
                                @endif
                                @if($destination->maps_url)
                                    <a href="{{ $destination->maps_url }}" target="_blank" rel="noopener noreferrer">
                                        {{ __('app.dest_get_directions') }}
                                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
                @if($hasVisitorNotes)
                    <a class="dest-visit-plan__details" href="#dest-visitor-heading">
                        {{ __($visitorNotesLabel) }} <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </section>
    @endif

    @if($galleryPhotos->isNotEmpty() || $credits->isNotEmpty())
        <section class="dest-detail-gallery-section">
            @if($galleryPhotos->isNotEmpty())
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
                        @php
                            $file = pathinfo($photo->image_path, PATHINFO_FILENAME);
                            $details = $photoDetails[$file] ?? [];
                            $desktopSize = ['min(76vw, 1020px)', 'min(58vw, 760px)', 'min(68vw, 900px)'][$idx % 3];
                        @endphp
                        <figure class="dest-detail-gallery__item" role="group"
                                aria-label="{{ $idx + 1 }} {{ __('app.dest_gallery_of') }} {{ $galleryPhotos->count() }}">
                            <img src="{{ $photo->url }}"
                                 @isset($details['small'])
                                     srcset="{{ asset('images/destinations/gallery/' . $file . '-640.webp') }} {{ $details['small'] }}w, {{ $photo->url }} {{ $details['size'][0] }}w"
                                     sizes="(max-width: 640px) min(82vw, 460px), {{ $desktopSize }}"
                                 @endisset
                                 @isset($details['position'])
                                     style="object-position: {{ $details['position'] }}"
                                 @endisset
                                 alt="{{ $details['alt'][$locale] ?? $destination->localizedName() }}"
                                 width="{{ $details['size'][0] ?? ($idx === 0 ? 1600 : 1200) }}"
                                 height="{{ $details['size'][1] ?? ($idx === 0 ? 1000 : 800) }}"
                                 loading="lazy" decoding="async">
                        </figure>
                    @endforeach
                </div>
            @endif
            @if($credits->isNotEmpty())
                <details class="dest-detail-gallery__credits">
                    <summary>{{ __('app.dest_gallery_credits') }}{{ $creditNotice ? ' · ' . $creditNotice : '' }}</summary>
                    <ul>
                        @foreach($credits as $credit)
                            <li>
                                <a href="{{ $credit['source'] }}">{{ $credit['title'] }}</a>
                                · {{ $credit['notice'] ?? $credit['author'] }}
                                · <a href="{{ $credit['license_url'] }}">{{ $credit['license'] }}</a>
                                · {{ __($credit['change'] ?? 'app.dest_gallery_credit_resized') }}
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </section>
    @endif

    @if($destination->localizedDescription() || $hasVisitorNotes)
    <section class="dest-detail-information" aria-label="{{ $destination->localizedName() }}">
        <div class="dest-detail-information__inner">

            {{-- About --}}
            @if($destination->localizedDescription())
                <article class="dest-detail-story">
                    <header class="dest-detail-story__heading">
                        @if($destination->category)
                            <p>{{ $destination->localizedCategory() }}</p>
                        @endif
                        <h2>{{ __('app.dest_about') }}</h2>
                    </header>
                    <div class="dest-detail-story__copy">
                        <p>{{ $destination->localizedDescription() }}</p>
                    </div>
                </article>
            @endif

            @if($hasVisitorNotes)
                <section class="dest-visitor-section" aria-labelledby="dest-visitor-heading">
                    <h2 id="dest-visitor-heading" class="dest-visitor-section__title">{{ __($visitorNotesLabel) }}</h2>

                    @if($facilities !== [] || $guidelines !== [])
                        <div class="dest-visitor-grid">
                            @if($facilities !== [])
                                <div class="dest-visitor-col">
                                    <p class="dest-vi-col-label">
                                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                                        {{ __('app.dest_facilities') }}
                                    </p>
                                    <ul class="dest-vi-facility-grid" aria-label="{{ __('app.dest_facilities') }}">
                                        @foreach($facilities as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if($guidelines !== [])
                                <div class="dest-visitor-col">
                                    <p class="dest-vi-col-label">
                                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                        {{ __('app.dest_visitor_guidelines') }}
                                    </p>
                                    <ul class="dest-vi-guidelines-list" aria-label="{{ __('app.dest_visitor_guidelines') }}">
                                        @foreach($guidelines as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($visitNotes)
                        <div class="dest-vi-notes">
                            <p>{{ $visitNotes }}</p>
                        </div>
                    @endif
                </section>
            @endif

        </div>
    </section>
    @endif

    <section class="dest-detail-reviews" id="destination-reviews" aria-labelledby="destination-reviews-title">
        <div class="dest-detail-reviews__inner">
            <header class="dest-detail-reviews__heading">
                <h2 id="destination-reviews-title">{{ __('app.dest_reviews') }}</h2>
                @if($reviewCount > 0)
                    <div class="dest-detail-rating">
                        <span class="dest-detail-rating__stars" role="img" aria-label="{{ $averageRating }} {{ __('app.dest_rating_of') }} 5">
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
                    @php
                        $reviewer = $u->is_demo ? __('review.demo_review') : ($u->booking?->user?->name ?? __('app.dest_visitor'));
                    @endphp
                    <article class="dest-detail-review" @if($u->is_demo) data-demo-review @endif>
                        <div class="dest-detail-review__byline">
                            <span class="dest-detail-review__avatar" aria-hidden="true">
                                {{ strtoupper(substr($reviewer, 0, 1)) }}
                            </span>
                            <strong>{{ $reviewer }}</strong>
                            <span class="dest-detail-review__stars" role="img" aria-label="{{ __('app.dest_reviews') }} {{ $u->rating }} {{ __('app.dest_rating_of') }} 5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-solid fa-star {{ $i <= $u->rating ? 'is-filled' : '' }}" aria-hidden="true"></i>
                                @endfor
                            </span>
                        </div>
                        @if($u->comment)
                            <p @if($u->is_demo) lang="{{ $u->locale }}" @endif>{{ $u->comment }}</p>
                        @endif
                        @if($u->is_demo)
                            <p class="review-disclosure">{{ __('review.demo_disclosure') }}</p>
                        @else
                            @if($u->booking?->hasReviewPaymentEvidence())
                                <p class="review-disclosure">{{ __('review.verified_booking') }}</p>
                            @endif
                            @if($u->rewardVoucher)
                                <p class="review-disclosure">{{ __('app.review_incentive_disclosure') }}</p>
                            @endif
                            <x-review-report :review="$u" />
                            <time datetime="{{ $u->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->toDateString() }}">{{ $u->created_at->diffForHumans() }}</time>
                        @endif
                    </article>
                @empty
                    <p class="dest-detail-reviews__empty">{{ __('app.dest_no_reviews') }}</p>
                @endforelse
            </div>
            @if($reviews->hasPages())
                <div class="dest-explore-pagination">
                    <nav aria-label="{{ __('app.dest_pagination_label') }}">
                        @if($reviews->onFirstPage())
                            <span aria-disabled="true"><span>{!! __('pagination.previous') !!}</span></span>
                        @else
                            <a href="{{ $reviews->previousPageUrl() }}" rel="prev">{!! __('pagination.previous') !!}</a>
                        @endif
                        @if($reviews->hasMorePages())
                            <a href="{{ $reviews->nextPageUrl() }}" rel="next">{!! __('pagination.next') !!}</a>
                        @else
                            <span aria-disabled="true"><span>{!! __('pagination.next') !!}</span></span>
                        @endif
                    </nav>
                </div>
            @endif
        </div>
    </section>

    @if($relatedDestinations->count() > 0)
        <section class="dest-detail-related" aria-labelledby="destination-related-title">
            <div class="dest-detail-related__inner">
                <h2 id="destination-related-title">{{ __('app.dest_related') }}</h2>
                <div class="dest-detail-related__list">
                    @foreach($relatedDestinations as $terkait)
                        @php
                            $relatedImage = $terkait->cardImageUrl($localDestinationImages);
                        @endphp
                        <article class="dest-detail-related__item">
                            <a href="{{ route('destinations.show', $terkait->slug) }}" class="dest-detail-related__link">
                                @if($relatedImage)
                                    <img src="{{ $relatedImage }}" alt="{{ $terkait->localizedName() }}"
                                         width="480" height="360" loading="lazy" decoding="async">
                                @else
                                    <span class="dest-detail-related__placeholder" aria-hidden="true"></span>
                                @endif
                                <span class="dest-detail-related__copy">
                                    <strong>{{ $terkait->localizedName() }}</strong>
                                    <span>{{ $terkait->displayLocation('Bali') }}</span>
                                    <x-destination-rating :destination="$terkait" class="dest-detail-related__rating" />
                                    <span>{{ $terkait->formatted_ticket_price }}</span>
                                </span>
                            </a>
                            <x-save-destination-button class="save-destination-button--inverse" :destination="$terkait" :saved="in_array($terkait->id, $savedDestinationIds, true)" />
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>

<script>
    (() => {
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const track = document.querySelector('[data-gallery-track]');
        if (track) {
            const slides = Array.from(track.querySelectorAll('.dest-detail-gallery__item'));
            const counter = document.querySelector('[data-gallery-counter]');
            const previousButton = document.querySelector('[data-gallery-previous]');
            const nextButton = document.querySelector('[data-gallery-next]');
            let activeIndex = 0;
            let requestedIndex = null;
            let frame = 0;

            function updateControls() {
                if (previousButton) previousButton.disabled = activeIndex === 0;
                if (nextButton) nextButton.disabled = activeIndex === slides.length - 1;
            }

            function updateGallery() {
                if (counter) {
                    const label = `${activeIndex + 1} ${counter.dataset.labelOf} ${slides.length}`;
                    if (counter.textContent.trim() !== label) counter.textContent = label;
                }
                updateControls();
            }

            function slidePositions() {
                const trackLeft = track.getBoundingClientRect().left;
                const padding = parseFloat(getComputedStyle(track).scrollPaddingInlineStart) || 0;
                const startsAtEdge = getComputedStyle(slides[0]).scrollSnapAlign === 'start';
                const maxScroll = track.scrollWidth - track.clientWidth;

                return slides.map((slide) => {
                    const { left, width } = slide.getBoundingClientRect();
                    const alignment = startsAtEdge ? padding : (track.clientWidth - width) / 2;
                    const position = track.scrollLeft + left - trackLeft - alignment;
                    return Math.max(0, Math.min(maxScroll, position));
                });
            }

            function syncGallery() {
                frame = 0;
                const positions = slidePositions();
                if (requestedIndex !== null) {
                    if (Math.abs(positions[requestedIndex] - track.scrollLeft) > 1) return;
                    activeIndex = requestedIndex;
                    requestedIndex = null;
                } else if (Math.abs(positions[activeIndex] - track.scrollLeft) > 1) {
                    activeIndex = positions.reduce((closest, position, index) => {
                        return Math.abs(position - track.scrollLeft) < Math.abs(positions[closest] - track.scrollLeft)
                            ? index : closest;
                    }, activeIndex);
                }
                updateGallery();
            }

            function scheduleSync() {
                if (!frame) frame = window.requestAnimationFrame(syncGallery);
            }

            function goToSlide(offset) {
                const currentIndex = requestedIndex ?? activeIndex;
                const nextIndex = Math.max(0, Math.min(slides.length - 1, currentIndex + offset));
                if (nextIndex === currentIndex) return;
                requestedIndex = nextIndex;
                track.scrollTo({
                    left: slidePositions()[nextIndex],
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
                });
                scheduleSync();
            }

            function followTrack() {
                requestedIndex = null;
                scheduleSync();
            }

            track.addEventListener('scroll', scheduleSync, { passive: true });
            track.addEventListener('pointerdown', followTrack, { passive: true });
            track.addEventListener('wheel', followTrack, { passive: true });
            track.addEventListener('scrollend', followTrack);
            window.addEventListener('resize', followTrack, { passive: true });
            previousButton?.addEventListener('click', () => goToSlide(-1));
            nextButton?.addEventListener('click', () => goToSlide(1));
            updateControls();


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

    })();
</script>

@endsection
