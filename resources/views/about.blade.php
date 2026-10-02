@extends('layouts.app')

@section('title', 'About Us | Avondora Travels — Our Story, Founder & Mission')

@section('meta_description', 'Learn about Avondora Travels — founded by Anton Nimesh with 16+ years experience. Specialist inbound tour operator for luxury private journeys across Sri Lanka & Maldives.')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/about.css') }}">
@endsection

@section('content')

{{-- Hero --}}
<section class="ab-hero">
    <div class="ab-hero-bg" style="background-image: url('{{ asset($intro['hero_image'] ?? 'images/homepage/Images for Russia/D Heritage/_MG_5770.jpg') }}');"></div>
    <div class="ab-hero-overlay"></div>
    <div class="ab-hero-shine"></div>
    <div class="ab-hero-content">
        <span class="ab-hero-label">{{ $intro['label'] ?? 'Inbound Tour Operator' }}</span>
        <h1 class="ab-hero-title">{{ $intro['title'] ?? 'About Avondora Travels' }}</h1>
        <p class="ab-hero-sub">{{ $intro['subtitle'] ?? '' }}</p>
        @if(!empty($intro['tagline']))
            <p class="ab-hero-tagline">{{ $intro['tagline'] }}</p>
        @endif
        <div class="ab-hero-actions">
            <a href="{{ url('/journeys') }}" class="btn btn-gold">
                <i class="fa-solid fa-compass"></i> Explore Our Journeys
            </a>
            <a href="{{ url('/contact') }}" class="btn" style="background:rgba(255,255,255,0.12); color:white; border:1.5px solid rgba(255,255,255,0.35); padding:13px 28px; border-radius:999px; font-weight:700; backdrop-filter:blur(8px);">
                Contact Us
            </a>
        </div>
    </div>
    @if(count($stats))
    <div class="ab-stats">
        @foreach($stats as $i => $stat)
            @if($i > 0)<div class="ab-stat-div"></div>@endif
            <div class="ab-stat">
                <span class="ab-stat-num">{{ $stat['value'] }}</span>
                <span class="ab-stat-label">{{ $stat['label'] }}</span>
            </div>
        @endforeach
    </div>
    @endif
</section>

{{-- Our Story --}}
<section class="ab-story-section container" id="our-story">
    <div class="ab-story-grid">
        <div class="ab-story-images ab-reveal-left">
            <div class="ab-story-img-main">
                <img src="{{ asset($story['images']['main'] ?? 'images/homepage/Images for Russia/D Heritage/DSC_5364.jpg') }}" alt="Sri Lanka heritage and culture" loading="lazy">
            </div>
            <div class="ab-story-img-accent">
                <img src="{{ asset($story['images']['accent'] ?? 'images/homepage/nuwaraeliya/shutterstock_426154384- tea estate hill.jpg') }}" alt="Ceylon tea highlands" loading="lazy">
            </div>
            <div class="ab-story-year-badge">
                <span>{{ $story['established'] ?? '2008' }}</span>
                <span>Est. Year</span>
            </div>
        </div>
        <div class="ab-reveal-right">
            <span class="section-label">{{ $story['title'] ?? 'Our Story' }}</span>
            <h2 class="section-title">{{ $story['heading'] ?? 'Founded with Vision' }}</h2>
            @foreach($story['paragraphs'] ?? [] as $para)
                <p style="color:var(--gray-dark); line-height:1.9; margin-bottom:16px;">{{ $para }}</p>
            @endforeach
            @if(!empty($story['quote']))
            <blockquote class="ab-story-quote">
                {{ $story['quote'] }}
                @if(!empty($story['quote_author']))
                    <cite>— {{ $story['quote_author'] }}</cite>
                @endif
            </blockquote>
            @endif
            <div class="ab-story-tags">
                @foreach($story['tags'] ?? [] as $tag)
                    <div class="ab-story-tag"><i class="fa-solid {{ $tag['icon'] }}"></i> {{ $tag['label'] }}</div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- What We Do --}}
<section class="ab-services-section" id="services">
    <div class="container">
        <div class="section-header centered ab-reveal">
            <span class="section-label">{{ $services['title'] ?? 'What We Do' }}</span>
            <h2 class="section-title">{{ $services['heading'] ?? 'Complete Travel Solutions' }}</h2>
            <p class="section-description">{{ $services['subtitle'] ?? '' }}</p>
        </div>
        <div class="ab-services-grid">
            @foreach($services['items'] ?? [] as $i => $svc)
                <div class="ab-service-card ab-reveal ab-reveal-d{{ min($i % 3 + 1, 3) }}">
                    <div class="ab-service-bg" style="background-image:url('{{ asset($svc['image']) }}');"></div>
                    <div class="ab-service-overlay"></div>
                    <div class="ab-service-body">
                        <div class="ab-service-icon"><i class="fa-solid {{ $svc['icon'] }}"></i></div>
                        <h4>{{ $svc['title'] }}</h4>
                        <p>{{ $svc['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Founder --}}
<section class="ab-founder-section" id="founder">
    <div class="container">
        <div class="section-header ab-reveal">
            <span class="section-label">The Man Behind the Journey</span>
            <h2 class="section-title">Meet Our Founder</h2>
        </div>
        <div class="ab-founder-wrap">
            <div class="ab-founder-frame ab-reveal-left">
                <img src="{{ asset($founder['image'] ?? 'images/homepage/Images for Russia/D Heritage/H (49).jpg') }}" alt="{{ $founder['name'] ?? 'Anton Nimesh' }} — Founder, Avondora Travels" loading="lazy">
                <div class="ab-founder-badge">
                    <h3>{{ $founder['name'] ?? 'Anton Nimesh' }}</h3>
                    <span>{{ $founder['role'] ?? 'Founder & Managing Director' }}</span>
                </div>
            </div>
            <div class="ab-reveal-right">
                <div class="ab-exp-pill">
                    <i class="fa-solid fa-award"></i> {{ $founder['experience'] ?? '16+ Years Experience' }}
                </div>
                <h3 style="font-size:30px; margin-bottom:14px; font-family:var(--font-serif); color:var(--primary);">A Story Born from a Love for Sri Lanka</h3>
                @if(!empty($founder['quote']))
                <div class="ab-founder-quote">{{ $founder['quote'] }}</div>
                @endif
                @foreach($founder['bio'] ?? [] as $para)
                    <p style="color:var(--gray-dark); line-height:1.9; margin-bottom:14px;">{{ $para }}</p>
                @endforeach
                <div class="ab-founder-creds">
                    @foreach($founder['credentials'] ?? [] as $cred)
                        <div class="ab-founder-cred"><i class="fa-solid fa-check"></i> {{ $cred }}</div>
                    @endforeach
                </div>
                <div class="ab-founder-actions">
                    <a href="{{ $founder['whatsapp'] ?? 'https://wa.me/94703197352' }}" class="btn btn-gold" target="_blank" rel="noopener">
                        <i class="fa-brands fa-whatsapp"></i> Contact Avondora
                    </a>
                    <a href="{{ url($founder['contact_url'] ?? '/contact') }}" class="btn btn-outline">Send an Enquiry</a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Mission & Vision --}}
<section class="ab-mv-section container" id="mission-vision">
    <div class="section-header centered ab-reveal">
        <span class="section-label">What Drives Us</span>
        <h2 class="section-title">Our Mission &amp; Vision</h2>
        <p class="section-description">Two guiding principles that shape every journey we craft.</p>
    </div>
    <div class="ab-mv-grid">
        <div class="ab-mv-card ab-mv-mission ab-reveal ab-reveal-d1">
            <div class="ab-mv-header">
                <div class="ab-mv-icon"><i class="fa-solid fa-bullseye"></i></div>
                <div>
                    <h3>{{ $mission['title'] ?? 'Our Mission' }}</h3>
                    <p>{{ $mission['subtitle'] ?? '' }}</p>
                </div>
            </div>
            <div class="ab-mv-body">
                <p>{{ $mission['text'] ?? '' }}</p>
                <ul class="ab-mv-points">
                    @foreach($mission['points'] ?? [] as $point)
                        <li><i class="fa-solid fa-check-circle"></i> {{ $point }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="ab-mv-card ab-mv-vision ab-reveal ab-reveal-d2">
            <div class="ab-mv-header">
                <div class="ab-mv-icon"><i class="fa-solid fa-eye"></i></div>
                <div>
                    <h3>{{ $vision['title'] ?? 'Our Vision' }}</h3>
                    <p>{{ $vision['subtitle'] ?? '' }}</p>
                </div>
            </div>
            <div class="ab-mv-body">
                <p>{{ $vision['text'] ?? '' }}</p>
                <ul class="ab-mv-points">
                    @foreach($vision['points'] ?? [] as $point)
                        <li><i class="fa-solid fa-check-circle"></i> {{ $point }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- Our Commitment --}}
<section class="ab-commit-section" id="commitment">
    <div class="container">
        <div class="section-header centered ab-reveal">
            <span class="section-label">{{ $commitments['title'] ?? 'Our Commitment' }}</span>
            <h2 class="section-title">{{ $commitments['heading'] ?? 'What We Promise' }}</h2>
            <p class="section-description">{{ $commitments['subtitle'] ?? '' }}</p>
        </div>
        <div class="ab-commit-grid">
            @foreach($commitments['items'] ?? [] as $i => $c)
                <div class="ab-commit-card ab-reveal ab-reveal-d{{ min($i % 3 + 1, 3) }}">
                    <div class="ab-commit-icon"><i class="fa-solid {{ $c['icon'] }}"></i></div>
                    <div>
                        <h4>{{ $c['title'] }}</h4>
                        <p>{{ $c['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Why Avondora --}}
<section class="ab-why-section container" id="why-choose">
    <div class="section-header centered ab-reveal">
        <span class="section-label">{{ $whyUs['title'] ?? 'Why Avondora Travels' }}</span>
        <h2 class="section-title">{{ $whyUs['heading'] ?? 'Choosing Excellence' }}</h2>
        <p class="section-description">{{ $whyUs['subtitle'] ?? '' }}</p>
    </div>
    <div class="ab-why-grid">
        @foreach($whyUs['items'] ?? [] as $i => $w)
            <div class="ab-why-card ab-reveal ab-reveal-d{{ min($i % 3 + 1, 3) }}">
                <div class="ab-why-bg" style="background-image:url('{{ asset($w['image']) }}');"></div>
                <div class="ab-why-overlay"></div>
                <div class="ab-why-body">
                    <div class="ab-why-icon"><i class="fa-solid {{ $w['icon'] }}"></i></div>
                    <h4>{{ $w['title'] }}</h4>
                    <p>{{ $w['desc'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>

{{-- Network --}}
<section class="ab-network-section" id="network">
    <div class="container">
        <div class="section-header centered ab-reveal">
            <span class="section-label">{{ $network['title'] ?? 'Our Network' }}</span>
            <h2 class="section-title">{{ $network['heading'] ?? 'Trusted Partners' }}</h2>
            <p class="section-description">{{ $network['subtitle'] ?? '' }}</p>
        </div>
        <div class="ab-network-grid">
            @foreach($network['items'] ?? [] as $item)
                <div class="ab-network-chip ab-reveal">
                    <i class="fa-solid {{ $item['icon'] }}"></i>
                    {{ $item['name'] }}
                </div>
            @endforeach
        </div>
        <p class="ab-network-note ab-reveal">
            <i class="fa-solid fa-shield-halved" style="color:var(--accent); margin-right:6px;"></i>
            All partners are personally vetted by Anton Nimesh to ensure quality, reliability, and authentic local experiences.
        </p>
    </div>
</section>

{{-- CTA --}}
<section class="ab-cta-section" style="background-image: url('{{ asset($cta['image'] ?? 'images/homepage/Images for Russia/C Beach/Anantara Tangalle - Dining by Design.jpg') }}');">
    <div class="ab-cta-overlay"></div>
    <div class="ab-cta-inner ab-reveal">
        <span class="section-label" style="color:var(--accent);">Let's Begin Your Journey</span>
        <h2 class="ab-cta-title">{{ $cta['title'] ?? 'Ready to Explore Sri Lanka?' }}</h2>
        <p class="ab-cta-sub">{{ $cta['subtitle'] ?? '' }}</p>
        <div class="ab-cta-btns">
            <a href="{{ url('/plan') }}" class="btn btn-gold" style="font-size:15px; padding:15px 32px; display:inline-flex; align-items:center; gap:9px;">
                <i class="fa-solid fa-calendar-check"></i> Plan Your Journey
            </a>
            <a href="{{ $founder['whatsapp'] ?? 'https://wa.me/94703197352' }}" class="btn" target="_blank" rel="noopener"
               style="background:#25d366; color:white; font-size:15px; padding:13px 28px; display:inline-flex; align-items:center; gap:9px; border-radius:999px; font-weight:700;">
                <i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp
            </a>
        </div>
        @if(!empty($cta['trust']))
        <div class="ab-cta-trust">
            @foreach($cta['trust'] as $item)
                <span><i class="fa-solid fa-check"></i> {{ $item }}</span>
            @endforeach
        </div>
        @endif
    </div>
</section>

@endsection

@section('scripts')
<script>
document.querySelectorAll('.ab-reveal, .ab-reveal-left, .ab-reveal-right').forEach(el => {
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) {
                e.target.classList.add('ab-visible');
                io.unobserve(e.target);
            }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
    io.observe(el);
});
</script>
@endsection
