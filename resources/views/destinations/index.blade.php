@extends('layouts.app')
@section('title', 'Destinations | Avondora Travels — Sri Lanka & Maldives')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/destinations.css') }}">
@endsection

@section('content')

<section class="dest-hero td-hero" style="background-image: url('{{ asset('images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg') }}');">
    <div class="td-hero-overlay dest-hero-overlay"></div>
    <div class="dest-hero-content td-hero-content">
        <p class="dest-hero-brand">By Avondora Travels</p>
        <h1 class="td-hero-title">Discover Our Destinations</h1>
        <p style="font-size:16px; opacity:0.92; line-height:1.65;">From ancient kingdoms and misty tea highlands to leopard safaris, colonial forts, and Maldives island escapes — explore the Indian Ocean's most captivating destinations.</p>
    </div>
</section>

{{-- Region quick navigation --}}
<nav class="dest-region-nav">
    <div class="container dest-region-nav-inner">
        @foreach($regions as $region)
            @if($region['id'] !== 'maldives')
                <a href="#{{ $region['id'] }}" class="dest-region-pill">
                    <i class="fa-solid {{ $region['icon'] }}"></i> {{ $region['title'] }}
                </a>
            @endif
        @endforeach
        <a href="#maldives" class="dest-region-pill">
            <i class="fa-solid fa-island-tropical"></i> Maldives
        </a>
    </div>
</nav>

<div class="container">
    @foreach($regions as $region)
        @if($region['id'] === 'maldives')
            @continue
        @endif

        <section class="dest-region-section td-reveal" id="{{ $region['id'] }}">
            <div class="dest-region-header">
                <div class="dest-region-img">
                    <img src="{{ asset($region['image']) }}" alt="{{ $region['title'] }}" loading="lazy">
                </div>
                <div>
                    <span class="dest-region-label"><i class="fa-solid {{ $region['icon'] }}" style="margin-right:6px;"></i> Explore Region</span>
                    <h2 class="dest-region-title">{{ $region['title'] }}</h2>
                    <p class="dest-region-subtitle">{{ $region['subtitle'] }}</p>
                    <p class="dest-region-desc">{{ $region['description'] }}</p>
                </div>
            </div>

            <div class="dest-cards-grid">
                @foreach($region['places'] as $placeSlug)
                    @php $place = $places[$placeSlug] ?? null; @endphp
                    @if($place)
                        <a href="{{ url('/destinations/' . $placeSlug) }}" class="dest-card">
                            <div class="dest-card-img">
                                <img src="{{ asset($place['image']) }}" alt="{{ $place['title'] }}" loading="lazy">
                                <span class="dest-card-badge">{{ $place['type'] }}</span>
                            </div>
                            <div class="dest-card-body">
                                <span class="dest-card-type">{{ $region['title'] }}</span>
                                <h3 class="dest-card-title">{{ $place['title'] }}</h3>
                                <p class="dest-card-excerpt">{{ $place['excerpt'] }}</p>
                                <span class="dest-card-link">Explore Destination <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- Maldives spotlight --}}
    @php $maldives = $places['maldives'] ?? null; @endphp
    @if($maldives)
    <section class="dest-maldives-spotlight td-reveal" id="maldives">
        <div class="dest-maldives-content">
            <span class="dest-region-label" style="color:var(--accent);">Paradise Extended</span>
            <h2>{{ $maldives['title'] }}</h2>
            <p>{{ $maldives['about'] }}</p>
            <div class="dest-maldives-features">
                <div class="dest-maldives-feat"><i class="fa-solid fa-hotel"></i> Luxury Resorts</div>
                <div class="dest-maldives-feat"><i class="fa-solid fa-water"></i> Water Villas</div>
                <div class="dest-maldives-feat"><i class="fa-solid fa-fish"></i> Snorkelling & Diving</div>
                <div class="dest-maldives-feat"><i class="fa-solid fa-spa"></i> Spa Retreats</div>
            </div>
            <a href="{{ url('/destinations/maldives') }}" class="btn btn-gold">Explore Maldives <i class="fa-solid fa-arrow-right" style="margin-left:8px;"></i></a>
            <a href="{{ url('/plan') }}" class="btn" style="margin-left:12px; background:transparent; border:2px solid rgba(255,255,255,0.6); color:white; font-weight:600;">Plan Combined Journey</a>
        </div>
        <div class="dest-maldives-img">
            <img src="{{ asset($maldives['image']) }}" alt="Maldives" loading="lazy">
        </div>
    </section>
    @endif
</div>

{{-- Why visit --}}
<section class="container" style="padding: 60px 0 20px;">
    <div class="section-header td-reveal">
        <span class="section-label">Outstanding Diversity</span>
        <h2 class="section-title">Why Visit Sri Lanka?</h2>
    </div>
    <div class="dest-why-grid">
        @foreach($whyVisit as $item)
            <div class="dest-why-card td-reveal">
                <i class="fa-solid {{ $item['icon'] }}"></i>
                <h4>{{ $item['title'] }}</h4>
                <p>{{ $item['text'] }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- Map --}}
<section class="container td-reveal" style="padding: 50px 0 70px;">
    <div class="section-header">
        <span class="section-label">Visualise Your Journey</span>
        <h2 class="section-title">Island Travel Map</h2>
    </div>
    <div class="td-map-wrap" style="height:420px;">
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d4048039.0601369795!2d78.07727192257613!3d7.854045585098748!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae2593cf65a1e9d%3A0xe13da4b400e2d38c!2sSri%20Lanka!5e0!3m2!1sen!2slk!4v1714902123456!5m2!1sen!2slk" width="100%" height="100%" style="border:0;" allowfullscreen loading="lazy" title="Sri Lanka map"></iframe>
    </div>
</section>

<section class="tours-cta-section" style="background-image: url('{{ asset('images/homepage/Images for Russia/C Beach/Anantara Tangalle - Dining by Design.jpg') }}');">
    <div class="tours-cta-overlay"></div>
    <div class="tours-cta-content container">
        <h2>Ready to Explore Our Destinations?</h2>
        <p>Let Avondora Travels craft a fully customised private itinerary across Sri Lanka and the Maldives.</p>
        <div class="tours-cta-btns">
            <a href="{{ url('/plan') }}" class="btn btn-gold">Plan Your Journey <i class="fa-solid fa-calendar-check" style="margin-left:8px;"></i></a>
            <a href="{{ url('/contact') }}" class="btn" style="background:white; color:var(--primary); border:2px solid white; font-weight:700; padding:12px 28px; border-radius:6px;">Contact Us</a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var reveals = document.querySelectorAll('.td-reveal');
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('td-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.06, rootMargin: '0px 0px -30px 0px' });
        reveals.forEach(function (el) { observer.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('td-visible'); });
    }

    // Highlight active region pill on scroll
    var sections = document.querySelectorAll('.dest-region-section, .dest-maldives-spotlight');
    var pills = document.querySelectorAll('.dest-region-pill');
    if (sections.length && pills.length) {
        window.addEventListener('scroll', function () {
            var scrollY = window.scrollY + 160;
            sections.forEach(function (sec) {
                if (scrollY >= sec.offsetTop && scrollY < sec.offsetTop + sec.offsetHeight) {
                    pills.forEach(function (p) { p.classList.remove('active'); });
                    var link = document.querySelector('.dest-region-pill[href="#' + sec.id + '"]');
                    if (link) link.classList.add('active');
                }
            });
        }, { passive: true });
    }
});
</script>

@endsection
