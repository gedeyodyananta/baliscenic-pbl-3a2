@extends('layouts.app')

@section('title', __('app.nav_destinations') . ', Bali Scenic')
@section('meta_description', __('app.dest_hero_subtitle'))
@section('body_class', 'page-destinations')
@section('page_intro_title', __('app.nav_destinations'))

@section('styles')
    <link rel="preload" as="image" href="{{ asset('images/volcanic-landscape.webp') }}" fetchpriority="high">
    <link rel="stylesheet" href="{{ asset('css/destinations.css') }}">
@endsection

@section('content')

{{-- Hero: full-bleed image, centered title, and search --}}
<section class="dest-hero" aria-labelledby="dest-hero-title">
    <div class="dest-hero-media" aria-hidden="true">
        <img src="{{ asset('images/volcanic-landscape.webp') }}"
             alt="Volcanic mountain landscape at dawn" width="2048" height="1365"
             fetchpriority="high" decoding="async">
    </div>
    <div class="dest-hero-shade" aria-hidden="true"></div>

    <div class="container-page dest-hero-inner">
        <h1 id="dest-hero-title" class="dest-hero-title">{{ __('app.dest_hero_title') }}</h1>
        <p class="dest-hero-subtitle">{{ __('app.dest_hero_subtitle') }}</p>

        <form action="{{ route('destinations.index') }}" method="GET" class="dest-hero-search" role="search">
            @if(request()->filled('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif

            <i class="fa-solid fa-magnifying-glass dest-hero-search-icon" aria-hidden="true"></i>
            <label for="dest-search" class="sr-only">{{ __('app.search') }}</label>
            <input type="text" id="dest-search" name="search"
                   value="{{ request('search') }}"
                   placeholder="{{ __('app.dest_search_placeholder') }}"
                   autocomplete="off">
            <button type="submit" class="dest-hero-search-btn">
                {{ __('app.search') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </form>
    </div>
</section>

{{-- Type filters --}}
<section class="dest-filter-bar" aria-label="{{ __('app.dest_filter_label') }}">
    <div class="container-page dest-filter-inner">
        @if($categories->count() > 0)
            <div class="dest-filter-chips" role="group" aria-label="{{ __('app.dest_filter_label') }}">
                <a href="{{ route('destinations.index', array_filter(['search' => request('search')], fn ($value) => $value !== null && $value !== '')) }}"
                   class="chip @if(!request()->filled('category')) chip-active @endif"
                   @if(!request()->filled('category')) aria-current="true" @endif>
                    {{ __('app.dest_filter_all') }}
                </a>

                @foreach($categories as $category)
                    <a href="{{ route('destinations.index', array_filter(['search' => request('search'), 'category' => $category], fn ($value) => $value !== null && $value !== '')) }}"
                       class="chip @if(request('category') === $category) chip-active @endif"
                       @if(request('category') === $category) aria-current="true" @endif>
                        {{ \App\Models\Destination::translateCategory($category) }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="dest-filter-meta">
            @if(request()->hasAny(['search', 'category']))
                <a href="{{ route('destinations.index') }}" class="dest-reset">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    {{ __('app.dest_reset') }}
                </a>
            @endif

            <span class="dest-result-count">
                {{ $destinations->total() }} {{ Str::plural('destination', $destinations->total()) }}
            </span>
        </div>
    </div>
</section>

{{-- Destination results --}}
<section class="dest-results" id="destinations">
    <div class="container-page dest-results-inner">

        <div class="dest-section-head">
            <div>
                <span class="t-eyebrow dest-section-eyebrow">{{ __('app.dest_section_eyebrow') }}</span>
                <h2 class="dest-section-title">{{ __('app.dest_section_title') }}</h2>
            </div>
            <p class="dest-section-desc">{{ __('app.dest_section_desc') }}</p>
        </div>

        @if($destinations->isEmpty())
            <div class="dest-empty-state">
                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                <p>{{ __('app.dest_not_found') }}</p>
                <a href="{{ route('destinations.index') }}">{{ __('app.dest_reset') }}</a>
            </div>
        @else
            <div class="dest-grid">
                @foreach($destinations as $dest)
                    @php
                        $photo = $dest->photos->first();
                        $icon = match ($dest->category) {
                            'Beach' => 'fa-umbrella-beach',
                            'Mountain' => 'fa-mountain',
                            'Rice Terrace' => 'fa-seedling',
                            'Waterfall' => 'fa-water',
                            default => 'fa-location-dot',
                        };
                    @endphp

                    <a href="{{ route('destinations.show', $dest->slug) }}"
                       class="dest-listing-card"
                       aria-label="{{ __('app.dest_view_details', ['name' => $dest->localizedName()]) }}">
                        <div class="dest-listing-media">
                            <img src="{{ $photo ? $photo->url : asset('images/home.webp') }}"
                                 alt="{{ $photo ? $dest->localizedName() : 'Bali nature landscape' }}"
                                 width="600" height="375"
                                 loading="lazy" decoding="async">

                            @if($dest->category)
                                <span class="dest-listing-badge">
                                    <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                                    {{ $dest->localizedCategory() }}
                                </span>
                            @endif

                            @if($dest->isTemporarilyClosed())
                                <span class="dest-listing-badge" style="top:auto;bottom:12px;background:rgba(180,83,9,0.92);color:#fff;">
                                    <i class="fa-solid fa-circle-pause" aria-hidden="true"></i>
                                    {{ __('app.availability_temporarily_closed') }}
                                </span>
                            @endif
                        </div>

                        <div class="dest-listing-body">
                            <p class="dest-listing-location">
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                <span>{{ $dest->location ?? 'Bali' }}, Bali</span>
                            </p>

                            <h3 class="dest-listing-title">{{ $dest->localizedName() }}</h3>

                            <div class="dest-listing-footer">
                                <div class="dest-listing-price">
                                    <span class="dest-listing-price-label">{{ __('app.dest_starting_from') }}</span>
                                    <span class="dest-listing-price-value">
                                        IDR {{ number_format((float) $dest->ticket_price, 0, ',', ',') }}
                                        <span class="dest-listing-price-unit">{{ __('app.per_person') }}</span>
                                    </span>
                                </div>

                                <span class="dest-listing-arrow" aria-hidden="true">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            @if($destinations->hasPages())
                <div class="dest-pagination">
                    {{ $destinations->withQueryString()->links('pagination::tailwind') }}
                </div>
            @endif
        @endif
    </div>
</section>

{{-- Closing call to action --}}
<section class="dest-cta">
    <div class="container-page">
        <div class="dest-cta-panel">
            <div class="dest-cta-copy">
                <span class="t-eyebrow dest-cta-eyebrow">{{ __('app.hp_story_eyebrow') }}</span>
                <h2>{{ __('app.about_cta_h') }}</h2>
                <p>{{ __('app.about_cta_p') }}</p>
            </div>

            <div class="dest-cta-actions">
                <a href="#destinations" class="dest-cta-btn dest-cta-btn--light">
                    {{ __('app.about_cta_btn') }}
                </a>
                <a href="{{ route('about') }}" class="dest-cta-btn dest-cta-btn--ghost">
                    {{ __('app.nav_about') }}
                </a>
            </div>
        </div>
    </div>
</section>

@endsection
