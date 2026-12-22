@extends('layouts.app')

@section('title', __('app.nav_destinations') . ', Bali Scenic')
@section('meta_description', __('app.dest_hero_subtitle'))
@section('body_class', 'page-destinations')
@section('main_class', 'main-destinations !pt-0')

@section('styles')
    <link rel="preload" as="image" href="{{ asset('images/destinations/mount-batur-sunrise.webp') }}" fetchpriority="high">
@endsection

@php
    $focusForestCls = 'focus-visible:outline-3 focus-visible:outline-[var(--dest-forest)] focus-visible:outline-offset-3';
    $filterBaseCls = 'inline-flex min-h-[44px] items-center justify-center py-[0.55rem] px-[0.2rem] max-[720px]:px-[0.1rem] border-0 border-b-2 border-transparent text-[var(--dest-muted)] cursor-pointer font-sans text-[14px]/[1.3] max-[720px]:text-[13px] font-semibold no-underline transition-[color] duration-[160ms] ease-out motion-reduce:transition-none hover:text-[var(--dest-forest-deep)] ' . $focusForestCls;
@endphp

@section('content')
<section class="dest-explore-hero" aria-labelledby="dest-hero-title">
    <div class="absolute -z-[1] inset-0" aria-hidden="true">
        <img class="w-full h-full object-cover object-[center_44%] max-[720px]:object-[58%_center]"
             src="{{ asset('images/destinations/mount-batur-sunrise.webp') }}"
             alt="" width="1920" height="1440"
             fetchpriority="high" decoding="async">
    </div>
    <div class="dest-explore-hero__scrim absolute z-0 inset-0 bg-[rgba(0,25,15,0.68)] max-[720px]:bg-[rgba(0,25,15,0.72)]" aria-hidden="true"></div>
    <div class="container-page relative z-[1] py-[clamp(5.5rem,11vh,9rem)] pb-[clamp(2rem,5vh,4.25rem)] max-[720px]:py-24 max-[720px]:pb-8">
        <h1 id="dest-hero-title" class="max-w-[850px] m-0 text-[#fbf9f6] public-hero-title">{{ __('app.dest_hero_title') }}</h1>
        <p class="max-w-[580px] max-[720px]:max-w-[38ch] mb-0 text-white public-hero-description">{{ __('app.dest_hero_subtitle') }}</p>
        <div class="min-h-[48px] mt-[1.35rem]">
            <form action="{{ route('destinations.index') }}" method="GET" class="dest-explore-search box-border relative flex w-[min(100%,360px)] h-12 items-center gap-3 border-b border-bali-sage text-[var(--dest-ivory)] transition-[border-bottom-color] duration-[180ms] ease-out" role="search"
                  data-destination-live-search data-results-error="{{ __('app.dest_search_error') }}">
                @if(request()->filled('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                @if(($sort ?? 'recommended') !== 'recommended')
                    <input type="hidden" name="sort" value="{{ $sort }}">
                @endif
                <i class="fa-solid fa-magnifying-glass flex-[0_0_16px] text-[0.875rem] text-center" aria-hidden="true"></i>
                <input type="search" id="dest-search" name="search" value="{{ request('search') }}"
                       class="w-full min-w-0 h-full px-3 border-0 outline-0 bg-transparent text-inherit font-sans text-[16px]/[1.5] font-normal"
                       aria-label="{{ __('app.search') }}" aria-controls="destinations"
                       placeholder="{{ __('app.dest_search_placeholder') }}" autocomplete="off">
                <button type="button" class="dest-explore-search__clear focus-visible:outline-2 focus-visible:outline-current focus-visible:-outline-offset-2" aria-label="{{ __('app.dest_clear_search') }}" hidden>
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </form>
        </div>
    </div>
</section>

<section class="dest-explore-discovery" aria-labelledby="dest-results-title">
    <div class="container-page dest-explore-discovery__inner py-[clamp(1.75rem,3.4vw,3rem)] pb-1 max-[720px]:py-6 max-[720px]:pb-1">
        <header class="block mb-[clamp(0.9rem,1.8vw,1.5rem)] max-[720px]:mb-3">
            <div class="max-w-[760px]">
                <h2 id="dest-results-title" class="m-0 text-[var(--dest-ink)] max-[720px]:max-w-[14ch] public-section-title">{{ __('app.dest_section_title') }}</h2>
            </div>
        </header>

        <div class="relative z-[2] border-t border-outline-strong bg-transparent">
            <div class="block pt-6 max-[720px]:pt-5">
                <div class="flex flex-wrap max-[720px]:flex-col items-center max-[720px]:items-start justify-between gap-[0.75rem_1.25rem] max-[720px]:gap-1">
                    @if($categories->isNotEmpty())
                        <nav class="dest-explore-filters" aria-label="{{ __('app.dest_filter_label') }}">
                            @php
                                $activeSort = ($sort ?? 'recommended') !== 'recommended' ? $sort : null;
                            @endphp
                            <a href="{{ route('destinations.index', array_filter(['search' => request('search'), 'sort' => $activeSort], fn ($value) => $value !== null && $value !== '')) }}"
                               class="{{ $filterBaseCls }}"
                               data-destination-filter data-category=""
                               @if(!request()->filled('category')) aria-current="page" @endif>
                                {{ __('app.dest_filter_all') }}
                            </a>
                            @foreach($categories as $category)
                                <a href="{{ route('destinations.index', array_filter(['search' => request('search'), 'category' => $category, 'sort' => $activeSort], fn ($value) => $value !== null && $value !== '')) }}"
                                   class="{{ $filterBaseCls }}"
                                   data-destination-filter data-category="{{ $category }}"
                                   @if(request('category') === $category) aria-current="page" @endif>
                                    {{ \App\Models\Destination::translateCategory($category) }}
                                </a>
                            @endforeach
                            @if(request()->filled('category'))
                                <a href="{{ route('destinations.index') }}" class="{{ $filterBaseCls }} gap-[0.4rem] hidden max-[720px]:inline-flex dest-explore-reset--mobile" data-destination-reset>
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    {{ __('app.dest_reset') }}
                                </a>
                            @endif
                        </nav>
                    @endif

                    <div class="dest-explore-controls__meta flex flex-wrap items-center justify-end gap-[0.75rem_1rem]">
                        @if(request()->hasAny(['search', 'category']) || ($sort ?? 'recommended') !== 'recommended')
                            <a href="{{ route('destinations.index') }}" @class([$filterBaseCls . ' gap-[0.4rem] dest-explore-reset', 'dest-explore-reset--desktop']) data-destination-reset>
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                {{ __('app.dest_reset') }}
                            </a>
                        @endif

                        <form action="{{ route('destinations.index') }}" method="GET" class="dest-explore-sort relative inline-flex items-center gap-[0.625rem] m-0" data-destination-sort-form>
                            @if(request()->filled('search'))
                                <input type="hidden" name="search" value="{{ request('search') }}">
                            @endif
                            @if(request()->filled('category'))
                                <input type="hidden" name="category" value="{{ request('category') }}">
                            @endif
                            <label for="dest-sort" class="dest-explore-sort__label text-[var(--dest-forest-deep)] font-serif text-[15px]/[1.3] font-medium whitespace-nowrap">{{ __('app.dest_sort_by') }}</label>
                            <select id="dest-sort" name="sort" class="dest-explore-sort__select"
                                    aria-label="{{ __('app.dest_sort_label') }}"
                                    data-destination-sort>
                                @foreach(\App\Http\Controllers\DestinationsController::SORT_OPTIONS as $option)
                                    <option value="{{ $option }}" @selected(($sort ?? 'recommended') === $option)>{{ __('app.dest_sort_' . $option) }}</option>
                                @endforeach
                            </select>
                        </form>

                        <p class="dest-explore-count m-0 text-[var(--dest-forest-deep)] font-serif text-[15px]/[1.3] font-medium whitespace-nowrap" role="status" aria-live="polite">
                            {{ trans_choice('app.dest_result_count', $destinations->total(), ['count' => $destinations->total()]) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="dest-explore-results bg-[var(--dest-ivory)] scroll-mt-8" id="destinations" aria-label="{{ __('app.nav_destinations') }}">
    <div class="container-page py-3 pb-[clamp(4rem,8vw,7rem)] max-[720px]:py-6 max-[720px]:pb-16">
        @if($destinations->isEmpty())
            <div class="dest-explore-empty grid min-h-[240px] justify-items-start content-center gap-4 py-8 border-y border-outline-strong text-left" role="status">
                <p class="m-0 text-[var(--dest-ink)] font-serif text-[clamp(1.75rem,3vw,2.5rem)]">{{ __('app.dest_not_found') }}</p>
                <a href="{{ route('destinations.index') }}" @class(['inline-flex min-h-[44px] items-center text-[var(--dest-forest)] font-sans text-[13px]/[1.4] font-bold no-underline hover:text-[var(--dest-forest-deep)] ' . $focusForestCls, 'dest-explore-reset--desktop' => ! request()->filled('category')]) data-destination-reset>{{ __('app.dest_reset') }}</a>
            </div>
        @else
            <div class="grid grid-cols-2 max-[720px]:grid-cols-1 items-start gap-x-[clamp(1.5rem,4vw,4rem)] gap-y-[clamp(3rem,6vw,5rem)] max-[720px]:gap-x-0 max-[720px]:gap-y-10">
                @foreach($destinations as $dest)
                    @php
                        $image = $dest->cardImageUrl($localDestinationImages);
                        $closed = $dest->isTemporarilyClosed();
                        $location = $dest->displayLocation('');
                        $category = trim((string) $dest->localizedCategory());
                    @endphp
                    <article class="dest-explore-item flex flex-col min-w-0{{ $loop->first ? ' dest-explore-item--lead' : '' }}">
                        <a href="{{ route('destinations.show', $dest->slug) }}"
                           class="group relative block w-full overflow-hidden bg-[var(--dest-beige)] aspect-[4/3] {{ $focusForestCls }}"
                           aria-label="{{ __('app.dest_view_details', ['name' => $dest->localizedName()]) }}">
                            @if($image)
                                <img class="block w-full h-full object-cover transition-transform duration-[220ms] ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none group-hover:scale-[1.02] group-focus-visible:scale-[1.02]" src="{{ $image }}" alt="{{ $dest->localizedName() }}"
                                     width="1200" height="900" loading="lazy" decoding="async">
                            @endif
                        </a>

                        <div class="flex flex-col w-full min-w-0 pt-5 max-[720px]:pt-4">
                            <p class="dest-explore-context destination-card-location m-0 mb-3 text-[var(--dest-muted)]">
                                {{ $location }}@if($location !== '' && $category !== '') · @endif{{ $category }}
                            </p>
                            <div class="flex items-start justify-between gap-4">
                                <h3 class="min-w-0 m-0 text-[var(--dest-ink)] [overflow-wrap:anywhere] public-card-title">
                                    <a href="{{ route('destinations.show', $dest->slug) }}" class="text-inherit no-underline hover:text-[var(--dest-forest)] {{ $focusForestCls }}">
                                        {{ $dest->localizedName() }}
                                    </a>
                                </h3>
                                <x-save-destination-button :destination="$dest" :saved="in_array($dest->id, $savedDestinationIds, true)" />
                            </div>
                            <x-destination-rating :destination="$dest" class="dest-explore-rating" />
                            @if($dest->localizedDescription())
                                <p class="max-w-[58ch] mt-3 mb-0 text-[var(--dest-muted)] font-sans text-[14px]/[1.65]">{{ Str::limit($dest->localizedDescription(), 150) }}</p>
                            @endif
                            <div class="flex max-[720px]:grid max-[720px]:grid-cols-[minmax(0,1fr)_auto] max-[720px]:grid-rows-[auto_auto] items-end max-[720px]:items-start justify-between flex-wrap gap-4 max-[720px]:gap-[0.5rem_1rem] mt-6 max-[720px]:mt-5 pt-4 border-t border-outline-strong">
                                <p class="grid gap-[0.2rem] m-0 text-[var(--dest-muted)] font-sans text-[13px]/[1.45] font-medium max-[720px]:col-start-1 max-[720px]:row-start-1 max-[720px]:min-w-0">
                                    <span>{{ __('app.dest_starting_from') }}</span>
                                    <strong class="text-[var(--dest-forest)] text-[18px]/[1.3] font-bold">{{ $dest->formatted_ticket_price }}</strong>
                                    <span>{{ __('app.per_person') }}</span>
                                </p>
                                <div class="grid justify-items-end gap-2 ms-auto max-[720px]:col-start-2 max-[720px]:row-start-1">
                                    <span class="font-sans text-[12px]/[1.4] font-bold text-right {{ $closed ? 'text-[#704700]' : 'text-[var(--dest-forest)]' }}">
                                        {{ $closed ? __('app.availability_temporarily_closed') : __('app.availability_available') }}
                                    </span>
                                    <a class="inline-flex min-h-[44px] items-center text-right text-[var(--dest-forest)] font-sans text-[13px]/[1.4] font-bold no-underline hover:text-[var(--dest-forest-deep)] max-[720px]:col-span-full max-[720px]:row-start-2 max-[720px]:justify-self-end {{ $focusForestCls }}" href="{{ route('destinations.show', $dest->slug) }}"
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
                <nav class="dest-explore-pagination flex justify-center mt-[clamp(2.5rem,5vw,4rem)] [&_button:focus-visible]:outline-3 [&_button:focus-visible]:outline-[var(--dest-forest)] [&_button:focus-visible]:outline-offset-3 [&_a:focus-visible]:outline-3 [&_a:focus-visible]:outline-[var(--dest-forest)] [&_a:focus-visible]:outline-offset-3" aria-label="{{ __('app.dest_pagination_label') }}">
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
