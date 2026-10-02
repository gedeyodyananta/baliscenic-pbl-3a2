@extends('layouts.app')
@section('title', 'Curated Luxury Journeys | Avondora Travels — Sri Lanka & Maldives')

@section('meta_description', 'Six hand-crafted multi-day luxury journeys across Sri Lanka — heritage, wildlife, highlands, honeymoon escapes and coastal bliss. Private tailor-made tours by Anton Nimesh.')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/journeys.css') }}">
@endsection

@section('content')

{{-- Hero --}}
<section class="td-hero jn-hero">
    <div class="jn-hero-bg" style="background-image: url('{{ asset($intro['hero_image'] ?? 'images/homepage/Images for Russia/D Heritage/_MG_5770.jpg') }}');"></div>
    <div class="td-hero-overlay"></div>
    <div class="jn-hero-shine"></div>
    <div class="jn-hero-content td-hero-content">
        <p class="td-hero-brand">By Avondora Travels</p>
        <h1 class="td-hero-title">{{ $intro['title'] ?? 'Curated Luxury Journeys' }}</h1>
        <p style="font-size:16px; opacity:0.92; line-height:1.7; max-width:720px; margin:0 auto;">
            {{ $intro['subtitle'] ?? '' }}
        </p>
    </div>
</section>

{{-- Stats --}}
@if(!$hasFilters && count($stats))
<section class="container">
    <div class="jn-stats">
        @foreach($stats as $stat)
            <div class="jn-stat jn-reveal">
                <div class="jn-stat-value">{{ $stat['value'] }}</div>
                <div class="jn-stat-label">{{ $stat['label'] }}</div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- Search --}}
<section class="container jn-search-wrap">
    <div class="jn-search-card jn-reveal">
        <form action="{{ url('/journeys') }}" method="GET" class="jn-search-form">
            <div class="jn-input-group">
                <label><i class="fa-solid fa-magnifying-glass"></i> Search Journey</label>
                <input type="text" name="search" class="jn-control" placeholder="Heritage, safari, waterfalls, honeymoon..." value="{{ request('search') }}">
            </div>
            <div class="jn-input-group">
                <label>Category</label>
                <select name="category" class="jn-control">
                    <option value="">All Categories</option>
                    @foreach(array_keys($categories) as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="jn-input-group">
                <label>Duration</label>
                <select name="duration" class="jn-control">
                    <option value="">Any Duration</option>
                    <option value="1-7" {{ request('duration') === '1-7' ? 'selected' : '' }}>1–7 Days</option>
                    <option value="8-10" {{ request('duration') === '8-10' ? 'selected' : '' }}>8–10 Days</option>
                    <option value="11+" {{ request('duration') === '11+' ? 'selected' : '' }}>11+ Days</option>
                </select>
            </div>
            <div class="jn-input-group">
                <label>Starting Price</label>
                <select name="price" class="jn-control">
                    <option value="">Any Price</option>
                    <option value="under-1500" {{ request('price') === 'under-1500' ? 'selected' : '' }}>Under $1,500</option>
                    <option value="1500-2000" {{ request('price') === '1500-2000' ? 'selected' : '' }}>$1,500 – $2,000</option>
                    <option value="2000+" {{ request('price') === '2000+' ? 'selected' : '' }}>$2,000+</option>
                </select>
            </div>
            <div class="jn-input-group">
                <label>Travel Style</label>
                <select name="travel_style" class="jn-control">
                    <option value="">Any Style</option>
                    @foreach(['Heritage', 'Adventure', 'Luxury', 'Romance', 'Honeymoon', 'Leisure', 'Explorer'] as $style)
                        <option value="{{ $style }}" {{ request('travel_style') === $style ? 'selected' : '' }}>{{ $style }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-jn-search">
                <i class="fa-solid fa-search"></i> Search
            </button>
        </form>
    </div>
</section>

{{-- Category browse --}}
@if(!$hasFilters)
<section class="container jn-browse-section">
    <div class="section-header jn-reveal">
        <span class="section-label">Browse by Interest</span>
        <h2 class="section-title">Find Your Perfect Journey</h2>
    </div>
    <div class="jn-browse-grid">
        @foreach($categories as $catName => $cat)
            <a href="{{ url('/journeys?category=' . urlencode($catName)) }}" class="jn-browse-card jn-reveal">
                <img src="{{ asset($cat['image']) }}" alt="{{ $catName }} journeys" loading="lazy">
                <div class="jn-browse-overlay">
                    <i class="fa-solid {{ $cat['icon'] }}"></i>
                    <h3>{{ $catName }}</h3>
                    <span>{{ $cat['desc'] }}</span>
                </div>
            </a>
        @endforeach
    </div>
</section>

{{-- Sticky category nav --}}
<nav class="jn-cat-nav">
    <div class="container jn-cat-nav-inner">
        <a href="{{ url('/journeys') }}" class="jn-cat-pill active">
            <i class="fa-solid fa-compass"></i> All Journeys
        </a>
        @foreach($categories as $catName => $cat)
            <a href="{{ url('/journeys?category=' . urlencode($catName)) }}" class="jn-cat-pill">
                <i class="fa-solid {{ $cat['icon'] }}"></i> {{ $catName }}
            </a>
        @endforeach
    </div>
</nav>
@endif

{{-- Featured journeys --}}
@if(!$hasFilters && $featuredTours->isNotEmpty())
<section class="container jn-featured-section">
    <div class="section-header jn-reveal">
        <span class="section-label">Signature Collection</span>
        <h2 class="section-title">Featured Journeys</h2>
        <p style="color:var(--gray-dark); font-size:14px; margin-top:8px;">Our most requested multi-day itineraries — each fully private and tailor-made</p>
    </div>
    <div class="jn-featured-grid">
        @foreach($featuredTours as $i => $tour)
            @php
                $meta = $items[$tour->slug] ?? [];
                $cardImg = $meta['card_image'] ?? $tour->image_path;
                $excerpt = $meta['excerpt'] ?? ($tourMedia[$tour->slug]['tagline'] ?? Str::limit($tour->overview, 120));
            @endphp
            <a href="{{ url('/tours/' . $tour->slug) }}" class="jn-featured-card jn-reveal jn-reveal-d{{ min($i + 1, 3) }}">
                <img src="{{ asset($cardImg) }}" alt="{{ $tour->title }}" loading="lazy">
                <div class="jn-featured-overlay"></div>
                @if($i === 0)
                    <span class="jn-featured-badge">Most Popular</span>
                @endif
                <div class="jn-featured-body">
                    @if(!empty($meta['theme']))
                        <span class="jn-featured-theme">{{ $meta['theme'] }}</span>
                    @endif
                    <h3>{{ $tour->title }}</h3>
                    @if($tour->subtitle)
                        <p class="jn-featured-subtitle">{{ $tour->subtitle }}</p>
                    @endif
                    <p class="jn-featured-excerpt">{{ Str::limit($excerpt, 130) }}</p>
                    <div class="jn-featured-meta">
                        <span><i class="fa-solid fa-calendar-days"></i> {{ $tour->duration_days }}D / {{ $tour->duration_nights }}N</span>
                        <span><i class="fa-solid fa-star"></i> {{ number_format($tour->rating, 1) }}</span>
                        <span><i class="fa-solid fa-tag"></i> {{ $tour->category }}</span>
                    </div>
                    <div class="jn-featured-price"><small>From </small>${{ number_format($tour->price) }}</div>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- All journeys --}}
<section class="container jn-tours-section">
    <div class="section-header jn-reveal">
        <span class="section-label">{{ $hasFilters ? 'Search Results' : 'Complete Collection' }}</span>
        <h2 class="section-title">{{ $hasFilters ? 'Matching Journeys' : 'More Signature Journeys' }}</h2>
        @if($hasFilters)
            <p style="color:var(--gray-dark); font-size:14px; margin-top:8px;">
                @if($tours instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    {{ $tours->total() }} {{ Str::plural('journey', $tours->total()) }} found
                @else
                    {{ $tours->count() }} {{ Str::plural('journey', $tours->count()) }} found
                @endif
                · <a href="{{ url('/journeys') }}" style="color:var(--accent); font-weight:600;">Reset filters</a>
            </p>
        @else
            <p style="color:var(--gray-dark); font-size:14px; margin-top:8px;">Each journey includes private transport, expert guides, and handpicked accommodations</p>
        @endif
    </div>

    @php
        $tourList = $tours instanceof \Illuminate\Pagination\LengthAwarePaginator ? $tours->items() : $tours;
        if (!$hasFilters && $featuredTours->isNotEmpty()) {
            $featuredIds = $featuredTours->pluck('id')->all();
            $tourList = collect($tourList)->reject(fn ($t) => in_array($t->id, $featuredIds))->values()->all();
        }
    @endphp

    @if(empty($tourList) || (is_countable($tourList) && count($tourList) === 0))
        <div class="jn-empty jn-reveal">
            <i class="fa-solid fa-compass"></i>
            <h3 style="margin-bottom:8px;">No Journeys Found</h3>
            <p style="color:var(--gray-dark); margin-bottom:20px;">Try adjusting your filters or contact us for a bespoke itinerary.</p>
            <a href="{{ url('/journeys') }}" class="btn btn-gold">View All Journeys</a>
        </div>
    @else
        <div class="jn-tours-grid">
            @foreach($tourList as $tour)
                @php
                    $meta = $items[$tour->slug] ?? [];
                    $cardImg = $meta['card_image'] ?? $tour->image_path;
                    $excerpt = $meta['excerpt'] ?? ($tourMedia[$tour->slug]['tagline'] ?? Str::limit($tour->overview, 140));
                @endphp
                <a href="{{ url('/tours/' . $tour->slug) }}" class="jn-tour-card">
                    <div class="jn-tour-img">
                        <img src="{{ asset($cardImg) }}" alt="{{ $tour->title }}" loading="lazy">
                        <span class="jn-tour-category">{{ $tour->category }}</span>
                        <span class="jn-tour-duration">{{ $tour->duration_days }}D / {{ $tour->duration_nights }}N</span>
                    </div>
                    <div class="jn-tour-body">
                        @if(!empty($meta['theme']))
                            <span class="jn-tour-theme">{{ $meta['theme'] }}</span>
                        @endif
                        @if($tour->subtitle)
                            <p class="jn-tour-subtitle">{{ $tour->subtitle }}</p>
                        @endif
                        <h3 class="jn-tour-title">{{ $tour->title }}</h3>
                        <p class="jn-tour-excerpt">{{ Str::limit($excerpt, 155) }}</p>
                        <div class="jn-tour-highlights">
                            @foreach(array_slice($tour->highlights, 0, 3) as $hl)
                                <span class="jn-tour-chip">{{ Str::limit($hl, 38) }}</span>
                            @endforeach
                        </div>
                        <div class="jn-tour-footer">
                            <div>
                                <span class="jn-tour-rating"><i class="fa-solid fa-star"></i> {{ number_format($tour->rating, 1) }}</span>
                                <span class="jn-tour-cta">View Itinerary <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                            <div class="jn-tour-price-block">
                                <span class="jn-tour-price-lbl">From</span>
                                <span class="jn-tour-price">${{ number_format($tour->price) }}</span>
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        @if($tours instanceof \Illuminate\Pagination\LengthAwarePaginator && $tours->hasPages())
            <div class="jn-pagination">{{ $tours->links() }}</div>
        @endif
    @endif
</section>

{{-- Why Avondora --}}
<section class="jn-why-section">
    <div class="container">
        <div class="section-header jn-reveal">
            <span class="section-label">The Avondora Difference</span>
            <h2 class="section-title">Why Travel With Us?</h2>
        </div>
        <div class="jn-why-grid">
            @foreach($whyUs as $item)
                <div class="jn-why-card jn-reveal">
                    <i class="fa-solid {{ $item['icon'] }}"></i>
                    <h4>{{ $item['title'] }}</h4>
                    <p>{{ $item['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="container jn-faq-section">
    <div class="section-header jn-reveal">
        <span class="section-label">Planning Your Trip</span>
        <h2 class="section-title">Frequently Asked Questions</h2>
    </div>
    <div class="jn-faq-grid">
        @foreach($faqs as $faq)
            <details class="jn-faq-item jn-reveal">
                <summary>{{ $faq['question'] }} <i class="fa-solid fa-chevron-down"></i></summary>
                <p class="jn-faq-answer">{{ $faq['answer'] }}</p>
            </details>
        @endforeach
    </div>
</section>

{{-- CTA --}}
<section class="jn-cta-section" style="background-image: url('{{ asset('images/homepage/Images for Russia/C Beach/Anantara Tangalle - Dining by Design.jpg') }}');">
    <div class="jn-cta-overlay"></div>
    <div class="jn-cta-content jn-reveal">
        <h2>Ready to Begin Your Journey?</h2>
        <p>Contact Avondora Travels today and start planning your bespoke dream holiday across Sri Lanka and the Maldives.</p>
        <div class="jn-cta-btns">
            <a href="{{ url('/plan') }}" class="btn btn-gold">Plan Your Holiday <i class="fa-solid fa-calendar-days" style="margin-left:8px;"></i></a>
            <a href="{{ url('/contact') }}" class="btn" style="background:white;color:var(--primary);border:2px solid white;font-weight:700;padding:12px 28px;border-radius:999px;">Contact Avondora <i class="fa-solid fa-paper-plane" style="margin-left:8px;"></i></a>
        </div>
    </div>
</section>

@endsection

@section('scripts')
<script>
document.querySelectorAll('.jn-reveal').forEach(el => {
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                e.target.classList.add('jn-visible');
                io.unobserve(e.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
    io.observe(el);
});
</script>
@endsection
