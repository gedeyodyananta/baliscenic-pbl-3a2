@extends('layouts.app')

@section('title', __('app.nav_destinations') . ', Bali Scenic')
@section('meta_description', __('app.dest_hero_subtitle'))
@section('body_class', 'page-destinations')
@section('main_class', 'main-destinations')


@section('styles')
    <link rel="preload" as="image" href="{{ asset('images/destinations/mount-batur-sunrise.webp') }}" fetchpriority="high">

    <x-stylesheet file="destination-pages.css" />
@endsection

@section('content')
<section class="dest-explore-hero" aria-labelledby="dest-hero-title">
    <div class="dest-explore-hero__image" aria-hidden="true">
        <img src="{{ asset('images/destinations/mount-batur-sunrise.webp') }}"
             alt="" width="1920" height="1440"
             fetchpriority="high" decoding="async">
    </div>
    <div class="dest-explore-hero__scrim" aria-hidden="true"></div>
    <div class="dest-explore-hero__content container-page">
        <h1 id="dest-hero-title" class="dest-explore-hero__title">{{ __('app.dest_hero_title') }}</h1>
        <p class="dest-explore-hero__intro">{{ __('app.dest_hero_subtitle') }}</p>
        <div class="dest-explore-search-slot">
            <form action="{{ route('destinations.index') }}" method="GET" class="dest-explore-search" role="search"
                  data-destination-live-search data-results-error="{{ __('app.dest_search_error') }}">
                @if(request()->filled('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                @if(($sort ?? 'recommended') !== 'recommended')
                    <input type="hidden" name="sort" value="{{ $sort }}">
                @endif
                <i class="fa-solid fa-magnifying-glass dest-explore-search__icon" aria-hidden="true"></i>
                <input type="search" id="dest-search" name="search" value="{{ request('search') }}"
                       aria-label="{{ __('app.search') }}" aria-controls="destinations"
                       placeholder="{{ __('app.dest_search_placeholder') }}" autocomplete="off">
                <button type="button" class="dest-explore-search__clear" aria-label="{{ __('app.dest_clear_search') }}" hidden>
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </div>
</section>

<section class="dest-explore-discovery" aria-labelledby="dest-results-title">
    <div class="container-page dest-explore-discovery__inner">
        <header class="dest-explore-intro">
            <div class="dest-explore-intro__heading">
                <p class="dest-explore-eyebrow">{{ __('app.dest_section_eyebrow') }}</p>
                <h2 id="dest-results-title">{{ __('app.dest_section_title') }}</h2>
            </div>
        </header>

        <div class="dest-explore-controls">
            <div class="dest-explore-filter-area">
                @if($categories->isNotEmpty())
                    <nav class="dest-explore-filters" aria-label="{{ __('app.dest_filter_label') }}">
                        @php
                            $activeSort = ($sort ?? 'recommended') !== 'recommended' ? $sort : null;
                        @endphp
                        <a href="{{ route('destinations.index', array_filter(['search' => request('search'), 'sort' => $activeSort], fn ($value) => $value !== null && $value !== '')) }}"
                           class="dest-explore-filter @if(!request()->filled('category')) is-active @endif"
                           data-destination-filter data-category=""
                           @if(!request()->filled('category')) aria-current="page" @endif>
                            {{ __('app.dest_filter_all') }}
                        </a>
                        @foreach($categories as $category)
                            <a href="{{ route('destinations.index', array_filter(['search' => request('search'), 'category' => $category, 'sort' => $activeSort], fn ($value) => $value !== null && $value !== '')) }}"
                               class="dest-explore-filter @if(request('category') === $category) is-active @endif"
                               data-destination-filter data-category="{{ $category }}"
                               @if(request('category') === $category) aria-current="page" @endif>
                                {{ \App\Models\Destination::translateCategory($category) }}
                            </a>
                        @endforeach
                        @if(request()->filled('category'))
                            <a href="{{ route('destinations.index') }}" class="dest-explore-reset dest-explore-reset--mobile" data-destination-reset>
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                {{ __('app.dest_reset') }}
                            </a>
                        @endif
                    </nav>
                @endif

                <div class="dest-explore-controls__meta">
                    @if(request()->hasAny(['search', 'category']) || ($sort ?? 'recommended') !== 'recommended')
                        <a href="{{ route('destinations.index') }}" @class(['dest-explore-reset', 'dest-explore-reset--desktop']) data-destination-reset>
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            {{ __('app.dest_reset') }}
                        </a>
                    @endif

                    <form action="{{ route('destinations.index') }}" method="GET" class="dest-explore-sort" data-destination-sort-form>
                        @if(request()->filled('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                        @endif
                        @if(request()->filled('category'))
                            <input type="hidden" name="category" value="{{ request('category') }}">
                        @endif
                        <label for="dest-sort" class="dest-explore-sort__label">{{ __('app.dest_sort_by') }}</label>
                        <select id="dest-sort" name="sort" class="dest-explore-sort__select"
                                aria-label="{{ __('app.dest_sort_label') }}"
                                data-destination-sort>
                            @foreach(\App\Http\Controllers\DestinationsController::SORT_OPTIONS as $option)
                                <option value="{{ $option }}" @selected(($sort ?? 'recommended') === $option)>{{ __('app.dest_sort_' . $option) }}</option>
                            @endforeach
                        </select>
                    </form>

                    <p class="dest-explore-count" role="status" aria-live="polite">
                        {{ trans_choice('app.dest_result_count', $destinations->total(), ['count' => $destinations->total()]) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="dest-explore-results" id="destinations" aria-label="{{ __('app.nav_destinations') }}">
    <div class="container-page dest-explore-results__inner">
        @if($destinations->isEmpty())
            <div class="dest-explore-empty" role="status">
                <p>{{ __('app.dest_not_found') }}</p>
                <a href="{{ route('destinations.index') }}" @class(['dest-explore-reset--desktop' => ! request()->filled('category')]) data-destination-reset>{{ __('app.dest_reset') }}</a>
            </div>
        @else
            <div class="dest-explore-list">
                @foreach($destinations as $dest)
                    @php
                        $image = $dest->cardImageUrl($localDestinationImages);
                        $closed = $dest->isTemporarilyClosed();
                        $location = $dest->displayLocation('');
                        $category = trim((string) $dest->localizedCategory());
                    @endphp
                    <article class="dest-explore-item{{ $loop->first ? ' dest-explore-item--lead' : '' }}">
                        <a href="{{ route('destinations.show', $dest->slug) }}"
                           class="dest-explore-media"
                           aria-label="{{ __('app.dest_view_details', ['name' => $dest->localizedName()]) }}">
                            @if($image)
                                <img src="{{ $image }}" alt="{{ $dest->localizedName() }}"
                                     width="1200" height="900" loading="lazy" decoding="async">
                            @endif
                        </a>

                        <div class="dest-explore-copy">
                            <p class="dest-explore-context destination-card-location">
                                {{ $location }}@if($location !== '' && $category !== '') - @endif{{ $category }}
                            </p>
                            <div class="dest-explore-title-row">
                                <h3>
                                    <a href="{{ route('destinations.show', $dest->slug) }}">
                                        {{ $dest->localizedName() }}
                                    </a>
                                </h3>
                                <x-save-destination-button :destination="$dest" :saved="in_array($dest->id, $savedDestinationIds, true)" />
                            </div>
                            <x-destination-rating :destination="$dest" class="dest-explore-rating" />
                            @if($dest->localizedDescription())
                                <p class="dest-explore-description">{{ Str::limit($dest->localizedDescription(), 150) }}</p>
                            @endif
                            <div class="dest-explore-details">
                                <p class="dest-explore-price">
                                    <span>{{ __('app.dest_starting_from') }}</span>
                                    <strong>{{ $dest->formatted_ticket_price }}</strong>
                                    <span>{{ __('app.per_person') }}</span>
                                </p>
                                <div class="dest-explore-action">
                                    <span class="dest-explore-availability{{ $closed ? ' is-closed' : '' }}">
                                        {{ $closed ? __('app.availability_temporarily_closed') : __('app.availability_available') }}
                                    </span>
                                    <a class="dest-explore-details-link" href="{{ route('destinations.show', $dest->slug) }}"
                                       aria-label="{{ __('app.dest_view_details', ['name' => $dest->localizedName()]) }}">
                                        {{ __('app.dest_view_details_short') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($destinations->hasPages())
                <nav class="dest-explore-pagination" aria-label="{{ __('app.dest_pagination_label') }}">
                    {{ $destinations->withQueryString()->links('pagination::tailwind') }}
                </nav>
            @endif
        @endif
    </div>
</section>
@endsection

@section('scripts')
    <script type="module" src="{{ asset('js/destination-filters.js') }}?v={{ filemtime(public_path('js/destination-filters.js')) }}"></script>
@endsection
