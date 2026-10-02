@extends('layouts.app')
@section('title', 'Day Tours | Book Online — Avondora Travels Sri Lanka')

@section('meta_description', 'Book private day tours online while in Sri Lanka. Sigiriya, Kandy, Yala safari, Ella, Galle, whale watching and more — curated by Avondora Travels.')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/day-tours.css') }}">
@endsection

@section('content')

{{-- Hero --}}
<section class="td-hero dt-hero" style="background-image: url('{{ asset($intro['hero_image'] ?? 'images/homepage/galle/sea sunset (3).jpeg') }}');">
    <div class="td-hero-overlay"></div>
    <div class="dt-hero-content td-hero-content">
        <p class="td-hero-brand">By Avondora Travels</p>
        <h1 class="td-hero-title">{{ $intro['title'] ?? 'Explore Sri Lanka One Day at a Time' }}</h1>
        <p style="font-size:16px; opacity:0.92; line-height:1.65; max-width:640px; margin:0 auto;">
            {{ $intro['subtitle'] ?? '' }}
        </p>
        <div class="dt-hero-note">
            <i class="fa-solid fa-location-dot"></i>
            Designed for travellers already in Sri Lanka — book directly while staying at your hotel
        </div>
    </div>
</section>

{{-- Search & Filters --}}
<section class="container dt-search-wrap">
    <div class="dt-search-card">
        <form action="{{ url('/day-tours') }}" method="GET" class="dt-search-form">
            <div class="dt-input-group">
                <label><i class="fa-solid fa-magnifying-glass"></i> Search Day Tour</label>
                <input type="text" name="search" class="dt-control" placeholder="Sigiriya, Galle, Safari..." value="{{ request('search') }}">
            </div>
            <div class="dt-input-group">
                <label>Category</label>
                <select name="category" class="dt-control">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="dt-input-group">
                <label>Destination</label>
                <select name="destination" class="dt-control">
                    <option value="">Any Destination</option>
                    @foreach(['Sigiriya','Kandy','Galle','Yala','Ella','Bentota','Colombo','Nuwara Eliya'] as $dest)
                        <option value="{{ $dest }}" {{ request('destination') === $dest ? 'selected' : '' }}>{{ $dest }}</option>
                    @endforeach
                </select>
            </div>
            <div class="dt-input-group">
                <label>Price</label>
                <select name="price" class="dt-control">
                    <option value="">Any Price</option>
                    <option value="under-75" {{ request('price') === 'under-75' ? 'selected' : '' }}>Under $75</option>
                    <option value="75-100" {{ request('price') === '75-100' ? 'selected' : '' }}>$75 – $100</option>
                    <option value="100+" {{ request('price') === '100+' ? 'selected' : '' }}>$100+</option>
                </select>
            </div>
            <div class="dt-input-group">
                <label>Duration</label>
                <select name="duration" class="dt-control">
                    <option value="">Any Duration</option>
                    <option value="under-8" {{ request('duration') === 'under-8' ? 'selected' : '' }}>Under 8 Hours</option>
                    <option value="8-10" {{ request('duration') === '8-10' ? 'selected' : '' }}>8–10 Hours</option>
                    <option value="full-day" {{ request('duration') === 'full-day' ? 'selected' : '' }}>Full Day</option>
                </select>
            </div>
            <button type="submit" class="btn-dt-search">
                <i class="fa-solid fa-search"></i> Search
            </button>
        </form>
    </div>
</section>

{{-- Category pills --}}
@if(!$hasFilters)
<nav class="dt-cat-nav">
    <div class="container dt-cat-nav-inner">
        <a href="{{ url('/day-tours') }}" class="dt-cat-pill {{ !request('category') ? 'active' : '' }}">
            <i class="fa-solid fa-compass"></i> All Tours
        </a>
        @foreach($categories as $cat)
            <a href="{{ url('/day-tours?category=' . urlencode($cat)) }}" class="dt-cat-pill {{ request('category') === $cat ? 'active' : '' }}">
                <i class="fa-solid fa-tag"></i> {{ $cat }}
            </a>
        @endforeach
    </div>
</nav>
@endif

{{-- Featured --}}
@if(!$hasFilters && $featuredTours->isNotEmpty())
<section class="container dt-featured-section">
    <div class="section-header td-reveal">
        <span class="section-label">Most Recommended</span>
        <h2 class="section-title">Popular Day Excursions</h2>
        <p style="color:var(--gray-dark); font-size:14px; margin-top:8px;">Handpicked favourites for travellers booking on the go</p>
    </div>
    <div class="dt-featured-grid">
        @foreach($featuredTours as $ft)
            @php $meta = $items[$ft->slug] ?? []; @endphp
            <a href="{{ url('/day-tours/' . $ft->slug) }}" class="dt-featured-card td-reveal">
                <img src="{{ asset($ft->image_path) }}" alt="{{ $ft->title }}" loading="lazy">
                <div class="dt-featured-overlay"></div>
                @if(!empty($meta['badge']))
                    <span class="dt-featured-badge">{{ $meta['badge'] }}</span>
                @endif
                <div class="dt-featured-body">
                    <h3>{{ $ft->title }}</h3>
                    <p>{{ Str::limit($meta['tagline'] ?? $ft->description, 100) }}</p>
                    <div class="dt-featured-meta">
                        <span><i class="fa-solid fa-clock"></i> {{ $ft->duration_hours }}</span>
                        <span><i class="fa-solid fa-star"></i> {{ number_format($ft->rating, 1) }}</span>
                        <span><i class="fa-solid fa-map-pin"></i> {{ $ft->destination }}</span>
                    </div>
                    <div class="dt-featured-price">
                        <small>From</small> ${{ number_format($ft->price, 0) }}
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- All tours grid --}}
<section class="container">
    <div class="section-header td-reveal">
        <span class="section-label">Browse Single Day Trips</span>
        <h2 class="section-title">{{ $hasFilters ? 'Search Results' : 'All Day Tours' }}</h2>
        @if($hasFilters)
            <p style="color:var(--gray-dark); font-size:14px; margin-top:8px;">
                {{ $dayTours->count() }} {{ Str::plural('tour', $dayTours->count()) }} found
                · <a href="{{ url('/day-tours') }}" style="color:var(--accent); font-weight:600;">Reset filters</a>
            </p>
        @endif
    </div>

    @if($dayTours->isEmpty())
        <div class="dt-empty td-reveal">
            <i class="fa-solid fa-compass"></i>
            <p style="color:var(--gray-dark); font-size:15px; margin-bottom:20px;">No day tours match your filters. Try adjusting your search criteria.</p>
            <a href="{{ url('/day-tours') }}" class="btn btn-gold">View All Day Tours</a>
        </div>
    @else
        <div class="dt-tours-grid">
            @foreach($dayTours as $dt)
                @php $meta = $items[$dt->slug] ?? []; @endphp
                <a href="{{ url('/day-tours/' . $dt->slug) }}" class="dt-card td-reveal">
                    <div class="dt-card-img">
                        <img src="{{ asset($dt->image_path) }}" alt="{{ $dt->title }}" loading="lazy">
                        <span class="dt-card-cat">{{ $dt->category }}</span>
                    </div>
                    <div class="dt-card-body">
                        <h3 class="dt-card-title">{{ $dt->title }}</h3>
                        <p class="dt-card-desc">{{ Str::limit($meta['tagline'] ?? $dt->description, 95) }}</p>
                        <div class="dt-card-details">
                            <span><i class="fa-solid fa-clock"></i> {{ $dt->duration_hours }}</span>
                            <span><i class="fa-solid fa-star"></i> {{ number_format($dt->rating, 1) }}</span>
                            <span><i class="fa-solid fa-map-pin"></i> {{ $dt->destination }}</span>
                        </div>
                        <div class="dt-card-footer">
                            <div class="dt-card-price">
                                <span>From</span>
                                ${{ number_format($dt->price, 0) }}
                            </div>
                            <span class="btn btn-gold dt-book-cta">Book Now <i class="fa-solid fa-arrow-right" style="margin-left:4px;"></i></span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</section>

{{-- Why book --}}
<section class="dt-why-section">
    <div class="container">
        <div class="section-header td-reveal">
            <span class="section-label">Your Peace of Mind</span>
            <h2 class="section-title">Why Book with Avondora?</h2>
        </div>
        <div class="dt-why-grid">
            @foreach($whyBook as $item)
                <div class="dt-why-card td-reveal">
                    <i class="fa-solid {{ $item['icon'] }}"></i>
                    <h4>{{ $item['title'] }}</h4>
                    <p>{{ $item['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- FAQ --}}
<section class="container dt-faq-section">
    <div class="section-header td-reveal">
        <span class="section-label">Got Questions?</span>
        <h2 class="section-title">Frequently Asked Questions</h2>
    </div>
    <div class="dt-faq-grid">
        @foreach($faqs as $faq)
            <details class="dt-faq-item td-reveal">
                <summary>{{ $faq['question'] }} <i class="fa-solid fa-chevron-down"></i></summary>
                <p class="dt-faq-answer">{{ $faq['answer'] }}</p>
            </details>
        @endforeach
    </div>
</section>

{{-- CTA --}}
<section class="dt-cta-section" style="background-image: url('{{ asset('images/homepage/sigiriya/Sigiriya 03.jpg') }}');">
    <div class="dt-cta-overlay"></div>
    <div class="dt-cta-content">
        <h2>Ready for Your Next Adventure?</h2>
        <p>Book your perfect day tour today and explore Sri Lanka with local experts — ideal for hotel-only visitors.</p>
        <a href="{{ url('/contact') }}" class="btn btn-gold">
            Contact Avondora <i class="fa-solid fa-phone" style="margin-left:8px;"></i>
        </a>
    </div>
</section>

@endsection

@section('scripts')
<script>
document.querySelectorAll('.td-reveal').forEach(el => {
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('td-visible'); io.unobserve(e.target); }
        });
    }, { threshold: 0.08 });
    io.observe(el);
});
</script>
@endsection
