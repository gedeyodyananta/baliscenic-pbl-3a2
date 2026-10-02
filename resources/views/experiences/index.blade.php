@extends('layouts.app')
@section('title', 'Experiences | Avondora Travels — Beyond Ordinary Travel')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/experiences.css') }}">
@endsection

@section('content')

<section class="exp-hero td-hero" style="background-image: url('{{ asset('images/homepage/Images for Russia/A Wild Life/tiger@yala copy.jpg') }}');">
    <div class="td-hero-overlay"></div>
    <div class="exp-hero-content td-hero-content">
        <p class="td-hero-brand">By Avondora Travels</p>
        <h1 class="td-hero-title">{{ $intro['title'] ?? 'Experiences Beyond Ordinary Travel' }}</h1>
        <p style="font-size:16px; opacity:0.92; line-height:1.65;">{{ $intro['subtitle'] ?? '' }}</p>
    </div>
</section>

{{-- Quick browse cards --}}
<section class="container">
    <div class="section-header" style="padding-top:48px;">
        <span class="section-label">Browse by Interest</span>
        <h2 class="section-title">What Do You Want to Experience?</h2>
    </div>
    <div class="exp-browse-grid">
        @foreach($categories as $catSlug)
            @php $cat = $items[$catSlug] ?? null; @endphp
            @if($cat)
                <a href="#{{ $catSlug }}" class="exp-browse-card">
                    <img src="{{ asset($cat['image']) }}" alt="{{ $cat['title'] }}" loading="lazy">
                    <div class="exp-browse-overlay">
                        <i class="fa-solid {{ $cat['icon'] }}"></i>
                        <h3>{{ $cat['title'] }}</h3>
                        <span>{{ $cat['subtitle'] }}</span>
                    </div>
                </a>
            @endif
        @endforeach
    </div>
</section>

{{-- Sticky category nav --}}
<nav class="exp-cat-nav">
    <div class="container exp-cat-nav-inner">
        @foreach($categories as $catSlug)
            @php $cat = $items[$catSlug] ?? null; @endphp
            @if($cat)
                <a href="#{{ $catSlug }}" class="exp-cat-pill">
                    <i class="fa-solid {{ $cat['icon'] }}"></i> {{ $cat['title'] }}
                </a>
            @endif
        @endforeach
    </div>
</nav>

<div class="container">
    @foreach($categories as $catSlug)
        @php $cat = $items[$catSlug] ?? null; @endphp
        @if(!$cat) @continue @endif

        <section class="exp-category-section td-reveal" id="{{ $catSlug }}">
            <div class="exp-category-header">
                <div class="exp-category-img">
                    <img src="{{ asset($cat['image']) }}" alt="{{ $cat['title'] }}" loading="lazy">
                    <span class="exp-category-icon"><i class="fa-solid {{ $cat['icon'] }}"></i></span>
                </div>
                <div>
                    <span class="exp-cat-label"><i class="fa-solid {{ $cat['icon'] }}" style="margin-right:6px;"></i> Experience Category</span>
                    <h2 class="exp-cat-title">{{ $cat['title'] }}</h2>
                    <p class="exp-cat-subtitle">{{ $cat['subtitle'] }}</p>
                    <p class="exp-cat-desc">{{ $cat['overview'] }}</p>
                    <div class="exp-cat-highlights">
                        @foreach(array_slice($cat['highlights'], 0, 4) as $hl)
                            <div class="exp-cat-highlight">
                                <i class="fa-solid fa-check"></i>
                                <span>{{ $hl }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="exp-cat-actions">
                        <a href="{{ url('/experiences/' . $catSlug) }}" class="btn btn-gold">Explore {{ $cat['title'] }} <i class="fa-solid fa-arrow-right" style="margin-left:8px;"></i></a>
                        <a href="{{ url('/plan') }}" class="btn btn-outline">Plan This Experience</a>
                    </div>
                </div>
            </div>
        </section>
    @endforeach
</div>

{{-- Why travel with us --}}
<section class="container">
    <div class="section-header td-reveal">
        <span class="section-label">Avondora Standards</span>
        <h2 class="section-title">Why Travel With Us?</h2>
    </div>
    <div class="exp-why-grid">
        @foreach($whyUs as $item)
            <div class="exp-why-card td-reveal">
                <i class="fa-solid {{ $item['icon'] }}"></i>
                <h4>{{ $item['title'] }}</h4>
                <p>{{ $item['text'] }}</p>
            </div>
        @endforeach
    </div>
</section>

<section class="tours-cta-section" style="background-image: url('{{ asset('images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg') }}');">
    <div class="tours-cta-overlay"></div>
    <div class="tours-cta-content container">
        <h2>Ready for an Experience of a Lifetime?</h2>
        <p>Let Avondora Travels craft a fully personalised journey around your passions and travel style.</p>
        <div class="tours-cta-btns">
            <a href="{{ url('/plan') }}" class="btn btn-gold">Plan Your Experience <i class="fa-solid fa-calendar-check" style="margin-left:8px;"></i></a>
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

    var sections = document.querySelectorAll('.exp-category-section');
    var pills = document.querySelectorAll('.exp-cat-pill');
    if (sections.length && pills.length) {
        window.addEventListener('scroll', function () {
            var scrollY = window.scrollY + 160;
            sections.forEach(function (sec) {
                if (scrollY >= sec.offsetTop && scrollY < sec.offsetTop + sec.offsetHeight) {
                    pills.forEach(function (p) { p.classList.remove('active'); });
                    var link = document.querySelector('.exp-cat-pill[href="#' + sec.id + '"]');
                    if (link) link.classList.add('active');
                }
            });
        }, { passive: true });
    }
});
</script>

@endsection
