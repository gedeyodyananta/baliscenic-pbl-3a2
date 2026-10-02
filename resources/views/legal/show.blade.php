@extends('layouts.app')

@section('title', ($page['title'] ?? 'Legal') . ' | Avondora Travels')
@section('meta_description', $page['meta_description'] ?? '')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
@endsection

@section('structured_data')
<script type="application/ld+json">
{!! \App\Support\StructuredData::encode(
    \App\Support\StructuredData::breadcrumbList([
        ['name' => 'Home', 'url' => url('/')],
        ['name' => $page['title'], 'url' => url()->current()],
    ])
) !!}
</script>
@endsection

@section('content')

<section class="lg-hero">
    <div class="lg-hero-bg"></div>
    <div class="lg-hero-overlay"></div>
    <div class="container lg-hero-content">
        <span class="lg-hero-label">Legal</span>
        <h1 class="lg-hero-title">{{ $page['title'] }}</h1>
        @if(!empty($page['updated']))
            <p class="lg-hero-meta">Last updated: {{ $page['updated'] }}</p>
        @endif
    </div>
</section>

<section class="lg-body">
    <div class="container lg-wrap">
        <article class="lg-prose">
            @foreach($page['sections'] ?? [] as $section)
                <section class="lg-section">
                    <h2>{{ $section['heading'] }}</h2>
                    @foreach($section['paragraphs'] ?? [] as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                    @if(!empty($section['list']))
                        <ul>
                            @foreach($section['list'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach

            @if($slug === 'privacy' || $slug === 'terms')
            <div class="lg-contact-box">
                <h3>Contact Avondora Travels</h3>
                <p>
                    <strong>{{ $siteSettings['company_name'] ?? 'Avondora Travels' }}</strong><br>
                    Email: <a href="mailto:{{ $siteSettings['contact_email'] ?? 'info@avondoratravels.com' }}">{{ $siteSettings['contact_email'] ?? 'info@avondoratravels.com' }}</a><br>
                    Phone: <a href="tel:{{ preg_replace('/\s+/', '', $siteSettings['contact_phone'] ?? '') }}">{{ $siteSettings['contact_phone'] ?? '' }}</a><br>
                    {{ $siteSettings['contact_address'] ?? '28/5 Kumara Mawatha, Kanuwana-Kurunduwatta, Ja-Ela, Sri Lanka 11350' }}
                </p>
                <a href="{{ url('/contact') }}" class="btn btn-gold">Contact Us</a>
            </div>
            @endif
        </article>

        <aside class="lg-aside">
            <div class="lg-aside-card">
                <h4>Related</h4>
                <ul>
                    @if($slug !== 'privacy')
                        <li><a href="{{ url('/privacy-policy') }}">Privacy Policy</a></li>
                    @endif
                    @if($slug !== 'terms')
                        <li><a href="{{ url('/terms-and-conditions') }}">Terms &amp; Conditions</a></li>
                    @endif
                    <li><a href="{{ url('/contact') }}">Contact Us</a></li>
                    <li><a href="{{ url('/plan') }}">Plan Your Journey</a></li>
                </ul>
            </div>
        </aside>
    </div>
</section>

@endsection
