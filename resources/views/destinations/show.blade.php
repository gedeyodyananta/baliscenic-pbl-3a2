@extends('layouts.app')
@section('title', $dest['title'] . ' | Destination Guide — Avondora Travels')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/destinations.css') }}">
@endsection

@section('content')

<section class="destd-hero td-hero" style="background-image: url('{{ asset($dest['image']) }}');">
    <div class="td-hero-overlay destd-hero-overlay"></div>
    <div class="container td-hero-content">
        <span class="destd-hero-region"><i class="fa-solid fa-map-pin"></i> {{ $regionTitle }}</span>
        <h1 class="destd-hero-title">{{ $dest['title'] }}</h1>
        <p class="destd-hero-subtitle">{{ $dest['subtitle'] }}</p>
    </div>
</section>

<section class="container">
    <div class="destd-layout">

        <div class="destd-main">

            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-compass"></i> About {{ $dest['title'] }}</h3>
                <p class="td-overview-text">{{ $dest['about'] }}</p>
            </div>

            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-star"></i> Top Attractions</h3>
                <div class="destd-attractions-grid">
                    @foreach($dest['attractions'] as $attraction)
                        <div class="destd-attraction">
                            <i class="fa-solid fa-check"></i>
                            <span>{{ $attraction }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if(!empty($dest['gallery']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-images"></i> Captured Moments</h3>
                <div class="td-gallery-grid">
                    @foreach($dest['gallery'] as $idx => $gimg)
                        <div class="td-gallery-item {{ $idx === 0 ? 'td-gallery-wide' : ($idx === 2 ? 'td-gallery-tall' : '') }}">
                            <img src="{{ asset($gimg) }}" alt="{{ $dest['title'] }} — {{ $idx + 1 }}" loading="lazy">
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($dest['video']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-circle-play"></i> Cinematic Preview</h3>
                <div class="td-video-wrap">
                    <video controls playsinline preload="metadata" poster="{{ asset($dest['image']) }}">
                        <source src="{{ asset($dest['video']) }}" type="video/mp4">
                    </video>
                </div>
            </div>
            @endif

            @if(!empty($dest['hotels']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-hotel"></i> Suggested Luxury Stays</h3>
                <div class="td-hotels-grid">
                    @foreach($dest['hotels'] as $hotel)
                        <div class="td-hotel-card">
                            <div class="td-hotel-img" style="background-image: url('{{ asset($hotel['img']) }}');"></div>
                            <h4>{{ $hotel['name'] }}</h4>
                            <span>{{ $hotel['type'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($dayTours->isNotEmpty())
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-sun"></i> Day Tours in {{ $dest['title'] }}</h3>
                <div class="destd-packages-row">
                    @foreach($dayTours as $dt)
                        <a href="{{ url('/day-tours/' . $dt->slug) }}" class="destd-day-tour-mini">
                            <img src="{{ asset($dt->image_path) }}" alt="{{ $dt->title }}" loading="lazy">
                            <div>
                                <h5>{{ $dt->title }}</h5>
                                <span>From ${{ number_format($dt->price, 0) }} · {{ $dt->duration_hours ?? $dt->duration }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if($tours->isNotEmpty())
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-route"></i> Recommended Journeys</h3>
                <div class="tours-grid" style="padding:0;">
                    @foreach($tours as $tour)
                        <div class="tour-luxury-card">
                            <a href="{{ url('/tours/' . $tour->slug) }}" class="tour-card-image-wrap" style="display:block;text-decoration:none;">
                                <img src="{{ asset($tour->image_path) }}" alt="{{ $tour->title }}" loading="lazy">
                                <span class="tour-card-badge">{{ $tour->category }}</span>
                                <span class="tour-card-duration">{{ $tour->duration_days }}D / {{ $tour->duration_nights }}N</span>
                            </a>
                            <div class="tour-card-body">
                                @if($tour->subtitle)
                                    <p class="tour-card-subtitle">{{ $tour->subtitle }}</p>
                                @endif
                                <h3 class="tour-card-title"><a href="{{ url('/tours/' . $tour->slug) }}" style="color:inherit;text-decoration:none;">{{ $tour->title }}</a></h3>
                                <div class="tour-card-footer">
                                    <span class="tour-card-price-val">${{ number_format($tour->price) }}</span>
                                    <a href="{{ url('/tours/' . $tour->slug) }}" class="tour-card-link-btn">View Journey <i class="fa-solid fa-chevron-right"></i></a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-lightbulb"></i> Travel Tips</h3>
                <div class="destd-tips-grid">
                    <div class="destd-tip">
                        <h5>Best Time to Visit</h5>
                        <p>{{ $dest['tips']['best_time'] }}</p>
                    </div>
                    <div class="destd-tip">
                        <h5>What to Wear</h5>
                        <p>{{ $dest['tips']['wear'] }}</p>
                    </div>
                    <div class="destd-tip">
                        <h5>Opening Hours</h5>
                        <p>{{ $dest['tips']['hours'] }}</p>
                    </div>
                    <div class="destd-tip">
                        <h5>Weather</h5>
                        <p>{{ $dest['tips']['weather'] }}</p>
                    </div>
                </div>
            </div>

            @if(!empty($dest['tagline']))
            <div class="td-section td-reveal">
                <div class="td-closing">
                    <p>{{ $dest['tagline'] }}</p>
                    <span class="td-closing-brand">Operated by Avondora Travels</span>
                </div>
            </div>
            @endif

        </div>

        <aside class="destd-sidebar">
            <div class="destd-sidebar-box">
                <h4>Plan Your Visit</h4>
                <p>Combine {{ $dest['title'] }} with other incredible destinations across Sri Lanka. Every Avondora journey is 100% tailor-made.</p>
                <a href="{{ url('/plan') }}" class="btn btn-gold" style="width:100%; text-align:center; font-size:13px;">Plan My Journey</a>
                <a href="{{ url('/contact') }}" class="btn" style="width:100%; text-align:center; font-size:12px; margin-top:10px; background:rgba(255,255,255,0.12); color:white; border:1px solid rgba(255,255,255,0.3);">Contact Us</a>
                <div class="destd-sidebar-meta">
                    <span>Region</span>
                    <p>{{ $regionTitle }}</p>
                    <span>Experience Type</span>
                    <p>{{ $dest['type'] }}</p>
                    @if(!empty($dest['is_maldives']))
                        <span>Extension</span>
                        <p>Sri Lanka + Maldives combined itineraries available</p>
                    @endif
                </div>
            </div>
        </aside>

    </div>
</section>

@if(count($relatedDests))
<section class="section-padding" style="background:var(--bg-warm); border-top:1px solid var(--border-color);">
    <div class="container">
        <h3 class="td-sec-title" style="font-size:24px; justify-content:center; margin-bottom:32px;">More Destinations to Explore</h3>
        <div class="destd-related-grid">
            @foreach($relatedDests as $rSlug => $rdest)
                <a href="{{ url('/destinations/' . $rSlug) }}" class="destd-related-card">
                    <div class="destd-related-img">
                        <img src="{{ asset($rdest['image']) }}" alt="{{ $rdest['title'] }}" loading="lazy">
                    </div>
                    <div class="destd-related-body">
                        <h4>{{ $rdest['title'] }}</h4>
                        <span>{{ $rdest['subtitle'] }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.td-reveal').forEach(function (el, i) {
        el.style.transitionDelay = (i * 0.04) + 's';
    });
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('td-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });
        document.querySelectorAll('.td-reveal').forEach(function (el) { observer.observe(el); });
    } else {
        document.querySelectorAll('.td-reveal').forEach(function (el) { el.classList.add('td-visible'); });
    }
});
</script>

@endsection
