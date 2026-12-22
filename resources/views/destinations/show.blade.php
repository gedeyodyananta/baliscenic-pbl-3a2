@extends('layouts.app')

@section('title', $destination->localizedName() . ', Bali Scenic')
@section('meta_description', Str::limit(($destination->localizedDescription() ?? ''), 160))

@section('body_class', 'page-destination-detail')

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

<section @class([
    'dest-show-hero dest-detail-hero relative isolate flex min-h-[min(100svh,1120px)] items-end overflow-hidden bg-[var(--bs-primary-dark)] pt-[10rem] pb-[9rem] text-[var(--bs-on-primary)] max-[900px]:min-h-[min(820px,92svh)] max-[900px]:py-[9rem] max-[640px]:min-h-[min(760px,90svh)] max-[640px]:pt-[8rem] max-[640px]:pb-[3.5rem]',
    'dest-detail-hero--kelingking' => $destination->slug === 'pantai-kelingking',
]) aria-labelledby="destination-title">
    @if($heroSrc)
        <img src="{{ $heroSrc }}" alt="{{ $coverDetails['alt'][$locale] ?? $destination->localizedName() }}"
             class="dest-detail-hero__image absolute inset-0 -z-2 block h-full w-full object-cover" width="{{ $coverDetails['size'][0] ?? 1600 }}"
             height="{{ $coverDetails['size'][1] ?? 900 }}" fetchpriority="high" decoding="async">
    @endif
    <div class="dest-detail-hero__scrim hero-navigation-shade absolute inset-0 -z-1 h-full w-full" aria-hidden="true"></div>

    <div class="container-page dest-detail-hero__content relative z-1">
        @if($destination->category)
            <p class="dest-detail-hero__category m-0 mb-[1.1rem] font-sans text-[0.78rem] leading-[1.4] font-bold tracking-[0.16em] text-[var(--bs-secondary)] uppercase">{{ $destination->localizedCategory() }}</p>
        @endif
        <h1 id="destination-title" class="m-0 max-w-[14ch] text-[var(--bs-on-primary)] public-hero-title">{{ $destination->localizedName() }}</h1>
        <p class="dest-detail-hero__location m-0 mt-[1.5rem] flex items-center gap-[0.65rem] font-sans text-[0.95rem] leading-[1.5] font-semibold text-white/96 max-[640px]:mt-[1.1rem] max-[640px]:text-[0.88rem]">
            <i class="fa-solid fa-location-dot text-[var(--bs-secondary)]" aria-hidden="true"></i>
            <span>{{ $destination->displayLocation('Bali') }}</span>
        </p>
        <x-destination-rating :destination="$destination" :count="$reviewCount" :average="$averageRating" variant="detail" href="#destination-reviews" class="dest-detail-hero__rating" />
        @if($destination->localizedDescription())
            <p class="dest-detail-hero__intro m-0 mt-[1.1rem] max-w-[43rem] public-body text-white/94 max-[640px]:mt-[0.8rem]">{{ Str::limit($destination->localizedDescription(), 180) }}</p>
        @endif
    </div>
</section>

<div class="dest-detail-main bg-[var(--bs-surface-ivory)]">
    <section class="dest-detail-booking-band relative z-2" aria-label="{{ __('app.ticket_price') }}" id="destination-booking">
        <div class="container-page">
            <div class="dest-detail-booking grid items-center bg-[var(--bs-primary-dark)] text-[var(--bs-on-primary)]">
                <div class="dest-detail-booking__price min-w-0 min-[901px]:flex min-[901px]:flex-col min-[901px]:justify-center max-[640px]:border-b max-[640px]:border-white/20">
                    <span class="dest-detail-booking__label block font-sans text-[0.72rem] leading-[1.4] font-semibold tracking-[0.12em] text-white/74 uppercase">{{ __('app.ticket_price') }}</span>
                    <p class="m-0 mt-[0.35rem] font-serif text-[clamp(2rem,3vw,2.8rem)] leading-[1.1] font-semibold tracking-[-0.025em] text-[var(--bs-on-primary)] max-[640px]:mr-[0.35rem] max-[640px]:inline-block max-[640px]:text-[2rem]">{{ $destination->formatted_ticket_price }}</p>
                    <span class="dest-detail-booking__unit mt-[0.35rem] block font-sans text-[0.84rem] leading-[1.5] font-normal text-white/78 max-[640px]:inline-block">{{ __('app.per_person') }}</span>
                </div>

                <div class="dest-detail-booking__availability min-w-0 border-l border-white/20 min-[901px]:flex min-[901px]:flex-col min-[901px]:justify-center max-[640px]:border-0">
                    @if($destination->isTemporarilyClosed())
                        <p class="dest-detail-booking__status dest-detail-booking__status--closed m-0 mt-[0.65rem] flex items-center gap-[0.6rem] font-sans text-[0.98rem] leading-[1.5] font-semibold text-[var(--bs-on-primary)] min-[901px]:mt-0">
                            <i class="fa-solid fa-circle-pause text-[var(--bs-secondary)]" aria-hidden="true"></i>
                            {{ __('app.availability_temporarily_closed') }}
                        </p>
                        <p class="dest-detail-booking__message m-0 mt-[0.45rem] font-sans text-[0.84rem] leading-[1.55] font-normal text-white/84">{{ __('app.dest_temporarily_closed_desc') }}</p>
                    @else
                        <p class="dest-detail-booking__status m-0 mt-[0.65rem] flex items-center gap-[0.6rem] font-sans text-[0.98rem] leading-[1.5] font-semibold text-[var(--bs-on-primary)] min-[901px]:mt-0">
                            <i class="fa-solid fa-circle-check text-[var(--bs-secondary)]" aria-hidden="true"></i>
                            {{ __('app.availability_available') }}
                        </p>
                    @endif
                    @if($ticketDescription = $destination->localizedTicketDescription())
                        <p class="dest-detail-booking__message m-0 mt-[0.45rem] font-sans text-[0.84rem] leading-[1.55] font-normal text-white/84">{{ $ticketDescription }}</p>
                    @endif
                </div>

                <div class="dest-detail-booking__action min-w-0 border-l border-white/20 max-[900px]:col-span-full max-[900px]:border-t max-[900px]:border-l-0 max-[900px]:border-white/20 max-[640px]:col-auto max-[640px]:border-0">
                    <x-save-destination-button class="save-destination-button--inverse mb-[0.75rem]" :destination="$destination" :saved="in_array($destination->id, $savedDestinationIds, true)" />
                    @if(!$destination->isTemporarilyClosed())
                        @auth
                            <a href="{{ route('bookings.create', ['destination_id' => $destination->id]) }}" class="dest-detail-booking__cta flex min-h-[52px] items-center justify-center gap-[0.65rem] bg-[var(--bs-surface-ivory)] px-[1.1rem] py-[0.85rem] text-center font-sans text-[0.85rem] leading-[1.4] font-bold tracking-[0.035em] text-[var(--bs-primary-dark)] no-underline transition-colors duration-[180ms] ease-in-out hover:bg-[var(--bs-secondary)] hover:text-[var(--bs-primary-dark)] active:bg-[var(--bs-secondary)] active:brightness-[0.92]">
                                <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                                {{ __('app.dest_book_btn') }}
                            </a>
                        @else
                            <a href="{{ route('login', ['booking_destination' => $destination->slug]) }}" class="dest-detail-booking__cta flex min-h-[52px] items-center justify-center gap-[0.65rem] bg-[var(--bs-surface-ivory)] px-[1.1rem] py-[0.85rem] text-center font-sans text-[0.85rem] leading-[1.4] font-bold tracking-[0.035em] text-[var(--bs-primary-dark)] no-underline transition-colors duration-[180ms] ease-in-out hover:bg-[var(--bs-secondary)] hover:text-[var(--bs-primary-dark)] active:bg-[var(--bs-secondary)] active:brightness-[0.92]">
                                <i class="fa-solid fa-user" aria-hidden="true"></i>
                                {{ __('app.dest_login_book') }}
                            </a>
                            <p class="dest-detail-booking__register m-0 mt-[0.65rem] text-center font-sans text-[0.8rem] leading-[1.5] font-normal text-white/86">
                                {{ __('app.dest_no_account') }}
                                <a href="{{ route('register') }}" class="font-bold text-[var(--bs-on-primary)] underline-offset-[0.18em]">{{ __('app.dest_register') }}</a>
                            </p>
                        @endauth
                    @endif
                </div>
            </div>
        </div>
    </section>

    <nav class="bg-[var(--bs-surface)] border-b border-[var(--bs-outline)]" aria-label="{{ __('app.all_destinations') }}">
        <div class="mx-auto w-[min(100%-4rem,1280px)] max-[640px]:w-[calc(100%-2rem)] py-1.5 min-[1024px]:box-border min-[1024px]:w-full min-[1024px]:max-w-[var(--container-page)] min-[1024px]:px-[var(--page-gutter)]">
            <x-back-link :href="route('destinations.index')" class="dest-detail-nav-strip__link text-[var(--bs-primary)] hover:text-[var(--bs-primary-dark)] transition-colors duration-150 !mb-0">{{ __('app.all_destinations') }}</x-back-link>
        </div>
    </nav>

    @if($visitHours || $visitDays || $visitAddress || $destination->maps_url)
        <section class="dest-visit-plan bg-[var(--bs-primary-dark)] text-[var(--bs-on-primary)]" aria-labelledby="dest-visit-plan-heading">
            <div class="container-page dest-visit-plan__inner grid grid-cols-[minmax(9rem,0.7fr)_minmax(0,2fr)] items-start gap-x-[clamp(1.25rem,3vw,2.75rem)] gap-y-[0.75rem] border-t border-white/24 pt-[clamp(1.1rem,2.3vw,1.75rem)] pb-[0.5rem] max-[900px]:grid-cols-[minmax(8.5rem,0.8fr)_minmax(0,2fr)] max-[640px]:grid-cols-[minmax(0,1fr)] max-[640px]:gap-y-[0.5rem]">
                <h2 id="dest-visit-plan-heading" class="m-0 text-inherit public-section-title public-section-title--compact">{{ __('app.dest_plan_visit') }}</h2>
                <dl class="dest-visit-plan__facts m-0 grid grid-cols-[repeat(auto-fit,minmax(min(100%,10rem),1fr))] gap-x-[clamp(1rem,2.25vw,2.2rem)] gap-y-[0.5rem] [overflow-wrap:anywhere]">
                    @if($visitHours || $visitDays)
                        <div>
                            <dt class="mb-[0.2rem] font-sans text-[0.75rem] leading-[1.45] font-bold text-[var(--bs-secondary)]">{{ __('app.dest_opening_hours') }}</dt>
                            <dd class="m-0 font-sans text-[0.88rem] leading-[1.55] font-normal">
                                @if($visitDays)
                                    <span class="block">{{ $visitDays }}</span>
                                @endif
                                @if($visitHours)
                                    <span class="block">{{ $visitHours }}</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if($visitAddress || $destination->maps_url)
                        <div>
                            <dt class="mb-[0.2rem] font-sans text-[0.75rem] leading-[1.45] font-bold text-[var(--bs-secondary)]">{{ __($visitAddress ? 'app.dest_address' : 'app.dest_getting_there') }}</dt>
                            <dd class="m-0 font-sans text-[0.88rem] leading-[1.55] font-normal">
                                @if($visitAddress)
                                    <span class="block">{{ $visitAddress }}</span>
                                @endif
                                @if($destination->maps_url)
                                    <a href="{{ $destination->maps_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[44px] items-center gap-[0.45rem] font-sans text-[0.83rem] leading-[1.45] font-semibold text-[var(--bs-on-primary)] underline underline-offset-[0.2em] hover:decoration-2">
                                        {{ __('app.dest_get_directions') }}
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[0.68rem]" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </section>
    @endif

    @if($galleryPhotos->isNotEmpty() || $credits->isNotEmpty())
        <section class="dest-detail-gallery-section overflow-hidden bg-[var(--bs-primary-dark)] py-[clamp(4rem,7vw,7rem)] text-[var(--bs-on-primary)] min-[901px]:pt-[clamp(2.75rem,4.4vw,4.5rem)] max-[640px]:pt-[2rem] max-[640px]:pb-[3.75rem]">
            @if($galleryPhotos->isNotEmpty())
                <header class="container-page dest-detail-gallery__heading mb-[1.8rem] grid grid-cols-[minmax(0,1fr)_auto] items-end gap-x-[2rem] gap-y-[0.8rem] max-[640px]:mb-[1.2rem] max-[640px]:grid-cols-[minmax(0,1fr)] max-[640px]:gap-[0.6rem]">
                    <p class="col-start-1 m-0 font-sans text-[0.74rem] leading-[1.5] font-bold tracking-[0.13em] text-[var(--bs-secondary)] uppercase">{{ __('app.dest_gallery_label') }}</p>
                    <h2 class="col-start-1 m-0 text-[var(--bs-on-primary)] public-section-title">{{ $destination->localizedName() }}</h2>
                    <div class="dest-detail-gallery__controls col-start-2 row-span-2 row-start-1 flex items-center gap-[0.8rem] pb-[0.2rem] max-[640px]:col-start-1 max-[640px]:row-span-1 max-[640px]:row-auto max-[640px]:mt-[0.7rem]" role="group" aria-label="{{ __('app.dest_gallery_controls') }}">
                        @if($galleryPhotos->count() > 1)
                            <button type="button" data-gallery-previous aria-label="{{ __('app.dest_gallery_previous') }}" class="grid h-[48px] w-[48px] cursor-pointer place-items-center border border-white/50 bg-transparent text-[var(--bs-on-primary)] transition-[color,background-color,border-color,transform] duration-[160ms] ease-in-out max-[640px]:h-[46px] max-[640px]:w-[46px]">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            </button>
                        @endif
                        <span class="dest-detail-gallery__counter min-w-[4.7rem] text-center font-sans text-[0.82rem] leading-[1.4] font-medium text-[var(--bs-on-primary)] tabular-nums" aria-live="polite" aria-atomic="true"
                              data-gallery-counter data-label-of="{{ __('app.dest_gallery_of') }}">
                            1 {{ __('app.dest_gallery_of') }} {{ $galleryPhotos->count() }}
                        </span>
                        @if($galleryPhotos->count() > 1)
                            <button type="button" data-gallery-next aria-label="{{ __('app.dest_gallery_next') }}" class="grid h-[48px] w-[48px] cursor-pointer place-items-center border border-white/50 bg-transparent text-[var(--bs-on-primary)] transition-[color,background-color,border-color,transform] duration-[160ms] ease-in-out max-[640px]:h-[46px] max-[640px]:w-[46px]">
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>
                </header>
                <div class="dest-detail-gallery flex snap-x snap-mandatory gap-[clamp(0.8rem,1.8vw,1.6rem)] overflow-x-auto overscroll-x-contain" data-gallery-track role="region" aria-roledescription="carousel"
                     aria-label="{{ __('app.dest_gallery_label') }}" tabindex="0">
                    @foreach($galleryPhotos as $idx => $photo)
                        @php
                            $file = pathinfo($photo->image_path, PATHINFO_FILENAME);
                            $details = $photoDetails[$file] ?? [];
                            $desktopSize = ['min(76vw, 1020px)', 'min(58vw, 760px)', 'min(68vw, 900px)'][$idx % 3];
                        @endphp
                        <figure class="dest-detail-gallery__item relative m-0 overflow-hidden bg-[var(--bs-surface-container-highest)]" role="group"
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
                                 class="block h-full w-full object-cover transition-transform duration-[220ms] [transition-timing-function:cubic-bezier(.2,.65,.3,1)]"
                                 loading="lazy" decoding="async">
                        </figure>
                    @endforeach
                </div>
            @endif
            @if($credits->isNotEmpty())
                <details class="container-page dest-detail-gallery__credits mt-[0.6rem] font-sans text-[0.875rem] leading-[1.5] font-medium [&_a]:text-inherit [&_a]:underline">
                    <summary class="w-fit min-h-[44px] cursor-pointer py-[0.65rem]">{{ __('app.dest_gallery_credits') }}{{ $creditNotice ? ' · ' . $creditNotice : '' }}</summary>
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
    <section class="dest-detail-information bg-[var(--bs-surface)] py-[clamp(4.5rem,9vw,9rem)] max-[640px]:py-[3.75rem]" aria-label="{{ $destination->localizedName() }}">
        <div class="container-page dest-detail-information__inner max-[900px]:gap-x-[2rem]">

            {{-- About --}}
            @if($destination->localizedDescription())
                <article class="dest-detail-story max-w-[72ch]">
                    <header class="dest-detail-story__heading">
                        @if($destination->category)
                            <p class="m-0 mb-[1rem] font-sans text-[0.72rem] leading-[1.5] font-bold tracking-[0.14em] text-[var(--bs-primary)] uppercase">{{ $destination->localizedCategory() }}</p>
                        @endif
                        <h2 class="m-0 text-[var(--bs-primary-dark)] public-section-title">{{ __('app.dest_about') }}</h2>
                    </header>
                    <div class="dest-detail-story__copy mt-[clamp(1.5rem,3vw,2.6rem)] max-w-[68ch] max-[640px]:mt-[1.25rem]">
                        <p class="m-0 public-body whitespace-pre-line text-[var(--bs-on-surface)]">{{ $destination->localizedDescription() }}</p>
                    </div>
                </article>
            @endif

            @if($hasVisitorNotes)
                <section class="dest-visitor-section mt-[clamp(3rem,6vw,5rem)] border-t border-[var(--bs-outline)] pt-[clamp(2.5rem,5vw,4rem)] first:mt-0 first:border-t-0 first:pt-0" aria-labelledby="dest-visitor-heading">
                    <h2 id="dest-visitor-heading" class="dest-visitor-section__title m-0 mb-[clamp(1.6rem,3vw,2.4rem)] scroll-mt-[4.5rem] text-[var(--bs-primary-dark)] public-section-title">{{ __($visitorNotesLabel) }}</h2>

                    @if($facilities !== [] || $guidelines !== [])
                        <div class="dest-visitor-grid grid grid-cols-[repeat(auto-fit,minmax(min(100%,24rem),1fr))] items-start gap-x-[clamp(2rem,4vw,4rem)] gap-y-[clamp(1.5rem,3vw,2.5rem)]">
                            @if($facilities !== [])
                                <div class="dest-visitor-col">
                                    <p class="dest-vi-col-label m-0 mb-[0.9rem] flex items-center gap-[0.5rem] font-sans text-[0.7rem] leading-[1.4] font-bold tracking-[0.1em] text-[var(--bs-primary-dark)] uppercase">
                                        <i class="fa-solid fa-layer-group text-[0.95rem] text-[var(--bs-primary)]" aria-hidden="true"></i>
                                        {{ __('app.dest_facilities') }}
                                    </p>
                                    <ul class="dest-vi-facility-grid m-0 flex list-none flex-wrap gap-x-[0.55rem] gap-y-[0.45rem] p-0 [&_li]:rounded-[var(--bs-radius-pill)] [&_li]:border [&_li]:border-[var(--bs-outline-strong)] [&_li]:px-[0.7rem] [&_li]:py-[0.3rem] [&_li]:font-sans [&_li]:text-[0.82rem] [&_li]:leading-[1.4] [&_li]:font-normal [&_li]:text-[var(--bs-on-surface-var)] [&_li]:[overflow-wrap:anywhere]" aria-label="{{ __('app.dest_facilities') }}">
                                        @foreach($facilities as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if($guidelines !== [])
                                <div class="dest-visitor-col">
                                    <p class="dest-vi-col-label m-0 mb-[0.9rem] flex items-center gap-[0.5rem] font-sans text-[0.7rem] leading-[1.4] font-bold tracking-[0.1em] text-[var(--bs-primary-dark)] uppercase">
                                        <i class="fa-solid fa-circle-info text-[0.95rem] text-[var(--bs-primary)]" aria-hidden="true"></i>
                                        {{ __('app.dest_visitor_guidelines') }}
                                    </p>
                                    <ul class="dest-vi-guidelines-list m-0 list-disc py-0 pr-0 pl-[1.1rem] [&_li]:pl-[0.2rem] [&_li]:font-sans [&_li]:text-[0.9rem] [&_li]:leading-[1.7] [&_li]:font-normal [&_li]:text-[var(--bs-on-surface)] [&_li+li]:mt-[0.35rem]" aria-label="{{ __('app.dest_visitor_guidelines') }}">
                                        @foreach($guidelines as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($visitNotes)
                        <div class="dest-vi-notes mt-[1.8rem] max-w-[68ch] border-t border-[var(--bs-outline)] pt-[1.4rem]">
                            <p class="m-0 font-sans text-[0.95rem] leading-[1.8] font-normal whitespace-pre-line text-[var(--bs-on-surface)]">{{ $visitNotes }}</p>
                        </div>
                    @endif
                </section>
            @endif

        </div>
    </section>
    @endif

    <section class="dest-detail-reviews bg-[var(--bs-surface-container-lowest)] py-[clamp(4rem,8vw,7rem)] max-[640px]:py-[3.5rem]" id="destination-reviews" aria-labelledby="destination-reviews-title">
        <div class="container-page dest-detail-reviews__inner">
            <header class="dest-detail-reviews__heading flex items-end justify-between gap-[1.5rem] border-b border-[rgba(23,69,47,0.22)] pb-[1.6rem] max-[640px]:flex-col max-[640px]:items-start max-[640px]:gap-[1rem]">
                <h2 id="destination-reviews-title" class="m-0 text-[var(--bs-primary-dark)] public-section-title">{{ __('app.dest_reviews') }}</h2>
                @if($reviewCount > 0)
                    <div class="dest-detail-rating flex items-center gap-[0.55rem] font-sans text-[0.9rem] leading-[1.4] font-medium text-[var(--bs-on-surface)]">
                        <span class="dest-detail-rating__stars inline-flex gap-[0.18rem] text-[var(--bs-charcoal-muted)]" role="img" aria-label="{{ $averageRating }} {{ __('app.dest_rating_of') }} 5">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star {{ $i <= round($averageRating) ? 'is-filled text-[var(--bs-rating)]' : '' }}" aria-hidden="true"></i>
                            @endfor
                        </span>
                        <strong>{{ number_format($averageRating, 1) }}</strong>
                        <span>{{ trans_choice('app.dest_review_count', $reviewCount) }}</span>
                    </div>
                @endif
            </header>

            <div class="dest-detail-reviews__list grid grid-cols-[repeat(auto-fit,minmax(min(100%,320px),1fr))] gap-x-[2.5rem] gap-y-0 max-[640px]:grid-cols-[minmax(0,1fr)]">
                @forelse($reviews as $u)
                    @php
                        $reviewer = $u->is_demo ? __('review.demo_review') : ($u->booking?->user?->name ?? __('app.dest_visitor'));
                    @endphp
                    <article class="dest-detail-review border-b border-[rgba(23,69,47,0.15)] py-[1.6rem]" @if($u->is_demo) data-demo-review @endif>
                        <div class="dest-detail-review__byline flex items-center gap-[0.7rem] font-sans text-[0.9rem] leading-[1.5] font-semibold text-[var(--bs-on-surface)]">
                            <span class="dest-detail-review__avatar grid h-[2.5rem] w-[2.5rem] flex-[0_0_2.5rem] place-items-center bg-[var(--bs-primary)] text-[var(--bs-on-primary)]" aria-hidden="true">
                                {{ strtoupper(substr($reviewer, 0, 1)) }}
                            </span>
                            <strong>{{ $reviewer }}</strong>
                            <span class="dest-detail-review__stars ml-auto inline-flex gap-[0.18rem] text-[0.75rem] text-[var(--bs-charcoal-muted)]" role="img" aria-label="{{ __('app.dest_reviews') }} {{ $u->rating }} {{ __('app.dest_rating_of') }} 5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-solid fa-star {{ $i <= $u->rating ? 'is-filled text-[var(--bs-rating)]' : '' }}" aria-hidden="true"></i>
                                @endfor
                            </span>
                        </div>
                        @if($u->comment)
                            <p class="m-0 mt-[1rem] font-sans text-[0.95rem] leading-[1.7] font-normal text-[var(--bs-on-surface-var)]" @if($u->is_demo) lang="{{ $u->locale }}" @endif>{{ $u->comment }}</p>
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
                            <time class="mt-[0.65rem] block font-sans text-[0.78rem] leading-[1.5] font-normal text-[var(--bs-on-surface-var)]" datetime="{{ $u->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->toDateString() }}">{{ $u->created_at->diffForHumans() }}</time>
                        @endif
                    </article>
                @empty
                    <p class="dest-detail-reviews__empty py-[1.5rem] font-sans text-[0.95rem] leading-[1.7] font-normal text-[var(--bs-on-surface-var)]">{{ __('app.dest_no_reviews') }}</p>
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
            <div class="container-page dest-detail-related__inner">
                <h2 id="destination-related-title" class="m-0 mb-[2.2rem] text-[var(--bs-on-primary)] public-section-title">{{ __('app.dest_related') }}</h2>
                <div class="dest-detail-related__list grid grid-cols-3 gap-[clamp(1rem,2vw,1.8rem)] max-[640px]:grid-cols-[minmax(0,1fr)] max-[640px]:gap-[1.8rem]">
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
                const padding = parseFloat(getComputedStyle(track).paddingInlineStart) || 0;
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
