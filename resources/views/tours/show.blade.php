@extends('layouts.app')
@section('title', $tour->title . ' | Curated Luxury Journey — Avondora Travels')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
@endsection

@section('structured_data')
<script type="application/ld+json">
{!! \App\Support\StructuredData::encode(
    \App\Support\StructuredData::touristTrip($tour),
    \App\Support\StructuredData::breadcrumbList([
        ['name' => 'Home', 'url' => url('/')],
        ['name' => 'Journeys', 'url' => url('/journeys')],
        ['name' => $tour->title, 'url' => url('/tours/' . $tour->slug)],
    ])
) !!}
</script>
@endsection

@section('content')

@php
    $highlightIcons = ['fa-landmark', 'fa-mountain-sun', 'fa-paw', 'fa-heart', 'fa-train', 'fa-umbrella-beach', 'fa-mug-hot', 'fa-gem', 'fa-camera', 'fa-spa', 'fa-tree'];
@endphp

{{-- Hero --}}
<section class="td-hero">
    <div class="td-hero-bg bali-cinematic-hero" style="background-image: url('{{ asset($tour->image_path) }}');"></div>
    <div class="td-hero-overlay"></div>
    <div class="container td-hero-content">
        <p class="td-hero-brand">By Avondora Travels</p>
        <span class="td-hero-lbl">{{ $tour->category }} · {{ $tour->travel_style }}</span>
        <h1 class="td-hero-title">{{ $tour->title }}</h1>
        @if($tour->subtitle)
            <p class="td-hero-subtitle">{{ $tour->subtitle }}</p>
        @endif
        <div class="td-hero-meta">
            <span><i class="fa-solid fa-clock"></i> {{ $tour->duration_days }} Days / {{ $tour->duration_nights }} Nights</span>
            <span><i class="fa-solid fa-star"></i> {{ number_format($tour->rating, 1) }} ({{ $tour->reviews_count }} Reviews)</span>
            <span><i class="fa-solid fa-shield-halved"></i> Private Tailor-Made Tour</span>
        </div>
        <div class="td-hero-btns">
            <a href="#book-now" class="btn btn-gold">Book This Journey <i class="fa-solid fa-calendar-check" style="margin-left: 8px;"></i></a>
            <a href="{{ url('/contact') }}" class="btn" style="background: transparent; border: 2px solid rgba(255,255,255,0.85); color: white; font-weight: 600;">Enquire Now <i class="fa-solid fa-envelope" style="margin-left: 8px;"></i></a>
        </div>
    </div>
</section>

<section class="container">
    <div class="td-layout">

        <div class="td-main-content">

            {{-- Overview --}}
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-compass"></i> Overview</h3>
                <div class="td-overview-grid">
                    <div class="td-overview-text">
                        <p>{{ $tour->overview }}</p>
                    </div>
                    <div class="td-overview-box">
                        <h4>Journey Specifications</h4>
                        <div class="td-overview-item"><span>Duration</span><span>{{ $tour->duration_days }} Days / {{ $tour->duration_nights }} Nights</span></div>
                        <div class="td-overview-item"><span>Destination</span><span>Sri Lanka</span></div>
                        <div class="td-overview-item"><span>Category</span><span>{{ $tour->category }}</span></div>
                        <div class="td-overview-item"><span>Travel Style</span><span>{{ $tour->travel_style }}</span></div>
                        <div class="td-overview-item"><span>Starting Price</span><span>${{ number_format($tour->price) }} / person</span></div>
                        <div class="td-overview-item"><span>Operated By</span><span>Avondora Travels</span></div>
                    </div>
                </div>
            </div>

            {{-- Highlights --}}
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-award"></i> Tour Highlights</h3>
                <div class="td-highlights-grid">
                    @foreach($tour->highlights as $i => $highlight)
                        <div class="td-highlight-card">
                            <span class="td-highlight-icon"><i class="fa-solid {{ $highlightIcons[$i % count($highlightIcons)] }}"></i></span>
                            <span class="td-highlight-text">{{ $highlight }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Gallery --}}
            @if(count($gallery))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-images"></i> Journey Gallery</h3>
                <div class="td-gallery-grid">
                    @foreach($gallery as $idx => $img)
                        <div class="td-gallery-item {{ $idx === 0 ? 'td-gallery-wide' : ($idx === 2 ? 'td-gallery-tall' : '') }}">
                            <img src="{{ asset($img) }}" alt="{{ $tour->title }} — gallery {{ $idx + 1 }}" loading="lazy">
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Emerald Trails: extra sections --}}
            @if(!empty($media['why_love']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-heart"></i> Why You'll Love This Journey</h3>
                <div class="td-highlights-grid cols-2">
                    @foreach($media['why_love'] as $item)
                        <div class="td-highlight-card td-why-card">
                            <strong>{{ $item['title'] }}</strong>
                            <span>{{ $item['text'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($media['right_for']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-users"></i> Is This Tour Right for You?</h3>
                <div class="td-highlights-grid">
                    @foreach($media['right_for'] as $item)
                        <div class="td-highlight-card">
                            <span class="td-highlight-icon"><i class="fa-solid {{ $item['icon'] }}"></i></span>
                            <span class="td-highlight-text"><strong>{{ $item['title'] }}</strong> — {{ $item['text'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($media['included_experiences']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-star"></i> Included Experiences</h3>
                <ul class="td-inc-list">
                    @foreach($media['included_experiences'] as $experience)
                        <li><i class="fa-solid fa-check"></i> {{ $experience }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            {{-- Video section removed — gallery images only --}}

            {{-- Itinerary --}}
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-route"></i> Day-by-Day Itinerary</h3>
                <div class="td-timeline">
                    @foreach($tour->days as $day)
                        <div class="td-timeline-item">
                            <div class="td-timeline-node"></div>
                            <details class="td-day-details" {{ $day->day_number === 1 ? 'open' : '' }}>
                                <summary class="td-day-header">
                                    <span>Day {{ $day->day_number }} — {{ $day->title }}</span>
                                    <i class="fa-solid fa-chevron-down" style="font-size: 11px; color: var(--accent);"></i>
                                </summary>
                                <div class="td-day-content">
                                    <p>{{ $day->description }}</p>
                                    <div class="td-day-meta">
                                        @if($day->travel_time)
                                            <span><i class="fa-solid fa-route"></i> {{ $day->travel_time }}</span>
                                        @endif
                                        @if($day->overnight_location)
                                            <span><i class="fa-solid fa-moon"></i> Overnight: {{ $day->overnight_location }}</span>
                                        @endif
                                    </div>
                                </div>
                            </details>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Accommodations --}}
            @if(!empty($media['hotels']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-hotel"></i> Handpicked Accommodations</h3>
                <div class="td-hotels-grid">
                    @foreach($media['hotels'] as $hotel)
                        <div class="td-hotel-card">
                            <div class="td-hotel-img" style="background-image: url('{{ asset($hotel['img']) }}');"></div>
                            <h4>{{ $hotel['name'] }}</h4>
                            <span>{{ $hotel['type'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Map --}}
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-map-location-dot"></i> Journey Map</h3>
                <div class="td-map-wrap">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d4048039.0601369795!2d78.07727192257613!3d7.854045585098748!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae2593cf65a1e9d%3A0xe13da4b400e2d38c!2sSri%20Lanka!5e0!3m2!1sen!2slk!4v1714902123456!5m2!1sen!2slk" width="100%" height="100%" style="border:0;" allowfullscreen loading="lazy" title="Sri Lanka map"></iframe>
                </div>
            </div>

            {{-- Inclusions / Exclusions --}}
            <div class="td-section td-inc-exc-grid td-reveal">
                <div>
                    <h3 class="td-sec-title" style="margin-bottom: 16px;"><i class="fa-solid fa-circle-check"></i> What's Included</h3>
                    <ul class="td-inc-list">
                        @foreach($tour->inclusions as $inc)
                            <li><i class="fa-solid fa-check"></i> {{ $inc }}</li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h3 class="td-sec-title" style="margin-bottom: 16px;"><i class="fa-solid fa-circle-xmark" style="color:#c45c5c;"></i> What's Excluded</h3>
                    <ul class="td-exc-list">
                        @foreach($exclusions as $exc)
                            <li><i class="fa-solid fa-xmark"></i> {{ $exc }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- FAQ --}}
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-circle-question"></i> Frequently Asked Questions</h3>
                @foreach($faqs as $faq)
                    <div class="td-faq-item">
                        <details>
                            <summary class="td-faq-summary">{{ $faq['q'] }}</summary>
                            <div class="td-faq-content">{{ $faq['a'] }}</div>
                        </details>
                    </div>
                @endforeach
            </div>

            {{-- Closing tagline --}}
            @if(!empty($media['tagline']))
            <div class="td-section td-reveal">
                <div class="td-closing">
                    <p>{{ $media['tagline'] }}</p>
                    <span class="td-closing-brand">Operated by Avondora Travels</span>
                </div>
            </div>
            @endif

        </div>

        {{-- Booking sidebar --}}
        <div class="td-booking-sidebar" id="book-now">
            <div class="td-booking-card">
                <span class="td-book-price-lbl">Starting From</span>
                <span class="td-book-price-val">${{ number_format($tour->price) }} <span style="font-size: 13px; font-weight: 500;">/ person</span></span>
                <form action="{{ url('/plan') }}" method="GET" class="td-book-form">
                    <input type="hidden" name="journey_type" value="multi_day">
                    <input type="hidden" name="tour_id" value="{{ $tour->id }}">
                    <div class="filter-input-group">
                        <label>Preferred Date</label>
                        <input type="date" name="travel_date" class="filter-control" required min="{{ date('Y-m-d', strtotime('+1 day')) }}" value="{{ request('travel_date') }}">
                    </div>
                    <x-traveller-counts
                        :show-infants="false"
                        :required="true"
                        adults-id="tourAdults"
                        children-id="tourChildren"
                        class="td-traveller-row"
                    />
                    <button type="submit" class="btn btn-gold" style="width: 100%; font-size: 13px; padding: 14px 0; margin-top: 6px;">
                        Plan My Journey <i class="fa-solid fa-calendar-check" style="margin-left: 8px;"></i>
                    </button>
                </form>
            </div>
        </div>

    </div>
</section>

{{-- Related tours --}}
<section class="section-padding" style="background: var(--bg-warm); border-top: 1px solid var(--border-color);">
    <div class="container">
        <h3 class="td-sec-title" style="font-size: 26px; justify-content: center; margin-bottom: 36px;">Related Curated Journeys</h3>
        <div class="tours-grid" style="padding: 0;">
            @foreach($relatedTours as $related)
                <div class="tour-luxury-card">
                    <div class="tour-card-image-wrap">
                        <img src="{{ asset($related->image_path) }}" alt="{{ $related->title }}" loading="lazy">
                        <span class="tour-card-badge">{{ $related->category }}</span>
                        <span class="tour-card-duration">{{ $related->duration_days }} Days</span>
                    </div>
                    <div class="tour-card-body">
                        @if($related->subtitle)
                            <p class="tour-card-subtitle">{{ $related->subtitle }}</p>
                        @endif
                        <h3 class="tour-card-title">{{ $related->title }}</h3>
                        <p class="tour-card-highlights">{{ implode(' · ', array_slice($related->highlights, 0, 3)) }}</p>
                        <div class="tour-card-footer">
                            <div class="tour-card-rating"><i class="fa-solid fa-star"></i> {{ number_format($related->rating, 1) }}</div>
                            <div>
                                <span class="tour-card-price-lbl">From</span>
                                <span class="tour-card-price-val">${{ number_format($related->price) }}</span>
                            </div>
                            <a href="{{ url('/tours/' . $related->slug) }}" class="tour-card-link-btn">View <i class="fa-solid fa-chevron-right"></i></a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<div class="td-mobile-floating-bar">
    <div>
        <span style="font-size: 10px; color: var(--gray-dark); display: block;">From</span>
        <span class="td-mobile-price">${{ number_format($tour->price) }}</span>
    </div>
    <a href="#book-now" class="btn btn-gold" style="font-size: 13px; padding: 10px 20px;">Plan Journey</a>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var reveals = document.querySelectorAll('.td-reveal');
    if (!('IntersectionObserver' in window)) {
        reveals.forEach(function (el) { el.classList.add('td-visible'); });
        return;
    }
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('td-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach(function (el) { observer.observe(el); });
});
</script>

@endsection
