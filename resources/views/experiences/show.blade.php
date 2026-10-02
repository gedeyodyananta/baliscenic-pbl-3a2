@extends('layouts.app')
@section('title', $exp['title'] . ' Experience | Avondora Travels')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/experiences.css') }}">
@endsection

@section('content')

<section class="expd-hero td-hero" style="background-image: url('{{ asset($exp['image']) }}');">
    <div class="td-hero-overlay"></div>
    <div class="container td-hero-content">
        <span class="expd-hero-badge"><i class="fa-solid {{ $exp['icon'] }}"></i> Curated Experience</span>
        <h1 class="expd-hero-title">{{ $exp['title'] }}</h1>
        <p class="expd-hero-subtitle">{{ $exp['subtitle'] }}</p>
    </div>
</section>

<section class="container">
    <div class="td-layout">

        <div class="td-main-content">

            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-compass"></i> Overview</h3>
                <p class="td-overview-text">{{ $exp['overview'] }}</p>
            </div>

            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-star"></i> Experience Highlights</h3>
                <div class="td-highlights-grid">
                    @foreach($exp['highlights'] as $i => $highlight)
                        <div class="td-highlight-card">
                            <span class="td-highlight-icon"><i class="fa-solid fa-check"></i></span>
                            <span class="td-highlight-text">{{ $highlight }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if(!empty($exp['activities']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-person-hiking"></i> Signature Activities</h3>
                <div class="expd-activities-grid">
                    @foreach($exp['activities'] as $activity)
                        <div class="expd-activity">
                            <h5>{{ $activity['name'] }}</h5>
                            <p>{{ $activity['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($exp['gallery']))
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-images"></i> Experience Gallery</h3>
                <div class="td-gallery-grid">
                    @foreach($exp['gallery'] as $idx => $gimg)
                        <div class="td-gallery-item {{ $idx === 0 ? 'td-gallery-wide' : ($idx === 2 ? 'td-gallery-tall' : '') }}">
                            <img src="{{ asset($gimg) }}" alt="{{ $exp['title'] }} — {{ $idx + 1 }}" loading="lazy">
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($dayTours->isNotEmpty())
            <div class="td-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-sun"></i> Related Day Tours</h3>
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

            @if(!empty($exp['tagline']))
            <div class="td-section td-reveal">
                <div class="td-closing">
                    <p>{{ $exp['tagline'] }}</p>
                    <span class="td-closing-brand">Crafted by Avondora Travels</span>
                </div>
            </div>
            @endif

        </div>

        <aside class="td-booking-sidebar">
            <div class="expd-sidebar-box">
                <h4>Book This Experience</h4>
                <p>Ready to build a tailor-made itinerary centred on {{ $exp['title'] }}? Tell us your dates and preferences — we handle the rest.</p>
                <a href="{{ url('/plan') }}" class="btn btn-gold" style="width:100%; text-align:center; font-size:13px;">Plan My Experience</a>
                <a href="{{ url('/contact') }}" class="btn" style="width:100%; text-align:center; font-size:12px; margin-top:10px; background:rgba(255,255,255,0.12); color:white; border:1px solid rgba(255,255,255,0.3);">Contact Us</a>
            </div>
        </aside>

    </div>
</section>

@if(count($relatedExps))
<section class="section-padding" style="background:var(--bg-warm); border-top:1px solid var(--border-color);">
    <div class="container">
        <h3 class="td-sec-title" style="font-size:24px; justify-content:center; margin-bottom:32px;">Explore More Experiences</h3>
        <div class="expd-related-grid">
            @foreach($relatedExps as $rSlug => $rexp)
                <a href="{{ url('/experiences/' . $rSlug) }}" class="expd-related-card">
                    <div class="expd-related-img">
                        <img src="{{ asset($rexp['image']) }}" alt="{{ $rexp['title'] }}" loading="lazy">
                    </div>
                    <div class="expd-related-body">
                        <h4><i class="fa-solid {{ $rexp['icon'] }}"></i>{{ $rexp['title'] }}</h4>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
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
