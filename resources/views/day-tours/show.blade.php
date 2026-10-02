@extends('layouts.app')
@section('title', $dayTour->title . ' | Book Day Tour — Avondora Travels')

@section('meta_description', Str::limit($tagline ?? $dayTour->description, 155))

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/day-tours.css') }}">
@endsection

@section('content')

{{-- Lightbox --}}
<div class="dtd-lightbox" id="dtdLightbox">
    <button class="dtd-lb-close" onclick="closeLightbox()" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    <button class="dtd-lb-nav dtd-lb-prev" onclick="lbNav(-1)" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
    <img id="dtdLightboxImg" src="" alt="Gallery">
    <button class="dtd-lb-nav dtd-lb-next" onclick="lbNav(1)" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
    <span class="dtd-lb-counter" id="dtdLbCounter"></span>
</div>

{{-- Hero --}}
<section class="dtd-hero">
    <div class="dtd-hero-bg" style="background-image: url('{{ asset($dayTour->image_path) }}');"></div>
    <div class="dtd-hero-overlay"></div>
    <div class="dtd-hero-shine"></div>
    <div class="container dtd-hero-content">
        <div class="dtd-hero-breadcrumb">
            <a href="{{ url('/') }}">Home</a><span>/</span>
            <a href="{{ url('/day-tours') }}">Day Tours</a><span>/</span>
            <span style="color:rgba(255,255,255,.8);">{{ $dayTour->title }}</span>
        </div>
        @if($badge)
            <span class="td-hero-lbl">✦ {{ $badge }}</span>
        @else
            <span class="td-hero-lbl">✦ Day Excursion</span>
        @endif
        <h1 class="dtd-hero-title">{{ $dayTour->title }}</h1>
        @if($tagline)
            <p class="dtd-hero-tagline">{{ $tagline }}</p>
        @endif
        <div class="td-hero-meta">
            <span><i class="fa-solid fa-map-location-dot"></i> {{ $dayTour->destination }}, Sri Lanka</span>
            <span><i class="fa-solid fa-clock"></i> {{ $dayTour->duration_hours }}</span>
            <span><i class="fa-solid fa-wallet"></i> From ${{ number_format($dayTour->price, 0) }} per guest</span>
            <span><i class="fa-solid fa-calendar"></i> {{ $dayTour->availability }}</span>
        </div>
        <div class="dtd-hero-cta-row">
            <a href="#reserve-spot" class="btn btn-gold">Reserve Your Spot <i class="fa-solid fa-calendar-check" style="margin-left:8px;"></i></a>
            <div class="dtd-hero-rating-badge">
                <span class="stars">★★★★★</span>
                <span><strong>{{ number_format($dayTour->rating, 1) }}</strong> · {{ $dayTour->reviews_count }} Reviews</span>
            </div>
        </div>
    </div>
</section>

{{-- Main content --}}
<section class="container">
    @if(session('success'))
        <div class="dtd-success-banner" style="margin-top:32px;">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="dtd-layout">
        <div>
            {{-- Overview --}}
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-circle-info"></i> Overview</h3>
                <div class="dtd-overview-grid">
                    <div class="dtd-overview-text"><p>{{ $dayTour->description }}</p></div>
                    <div class="dtd-overview-box">
                        <div class="dtd-overview-item"><span>Duration</span><span>{{ $dayTour->duration_hours }}</span></div>
                        <div class="dtd-overview-item"><span>Availability</span><span>{{ $dayTour->availability }}</span></div>
                        <div class="dtd-overview-item"><span>Price</span><span>${{ number_format($dayTour->price, 0) }} USD</span></div>
                        <div class="dtd-overview-item"><span>Category</span><span>{{ $dayTour->category }}</span></div>
                        <div class="dtd-overview-item"><span>Guide</span><span>Driver Guide (EN)</span></div>
                        <div class="dtd-overview-item"><span>Group</span><span>Private Tour</span></div>
                    </div>
                </div>
            </div>

            {{-- Highlights --}}
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-award"></i> Tour Highlights</h3>
                <div class="dtd-highlights-grid">
                    @foreach($dayTour->highlights as $hl)
                        <div class="dtd-highlight-card">
                            <div class="dtd-highlight-icon"><i class="fa-solid fa-check"></i></div>
                            <span>{{ $hl }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Schedule --}}
            @if(count($schedule))
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-hourglass-start"></i> Tour Schedule</h3>
                <div class="dtd-schedule-timeline">
                    @foreach($schedule as $i => $step)
                        <div class="dtd-schedule-item td-reveal">
                            <div class="dtd-schedule-node"></div>
                            <span class="dtd-schedule-time">{{ $step['time'] }}</span>
                            <p class="dtd-schedule-desc">{{ $step['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Inclusions --}}
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-list-check"></i> Inclusions & Exclusions</h3>
                <div class="td-inc-exc-grid">
                    <div class="td-inc-exc-box td-included">
                        <h4><i class="fa-solid fa-circle-check" style="color:#1daa60;"></i> What's Included</h4>
                        <ul>
                            @foreach($inclusions as $item)
                                <li><i class="fa-solid fa-check"></i> {{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="td-inc-exc-box td-excluded">
                        <h4><i class="fa-solid fa-circle-xmark" style="color:#e04a4a;"></i> What's Excluded</h4>
                        <ul>
                            @foreach($exclusions as $item)
                                <li><i class="fa-solid fa-xmark"></i> {{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Gallery --}}
            @if(count($gallery))
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-images"></i> Excursion Gallery</h3>
                <div class="td-gallery-grid" id="dtdGallery">
                    @foreach($gallery as $idx => $img)
                        <div class="td-gallery-item {{ $idx === 0 ? 'td-gallery-wide td-gallery-tall' : ($idx === 3 ? 'td-gallery-wide' : '') }}" onclick="openLightbox({{ $idx }})" role="button" tabindex="0" aria-label="View image {{ $idx + 1 }}">
                            <img src="{{ asset($img) }}" alt="{{ $dayTour->title }} — photo {{ $idx + 1 }}" loading="lazy">
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Video --}}
            @if($video)
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-circle-play"></i> Cinematic Video</h3>
                <div class="dtd-video-wrap">
                    <video controls playsinline preload="metadata" poster="{{ asset($dayTour->image_path) }}">
                        <source src="{{ asset($video) }}" type="video/mp4">
                    </video>
                </div>
            </div>
            @endif

            {{-- Map --}}
            @if($mapEmbed)
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-map-location-dot"></i> Location</h3>
                <div class="dtd-map-wrap">
                    <iframe src="{{ $mapEmbed }}" allowfullscreen loading="lazy" title="{{ $dayTour->destination }} map"></iframe>
                </div>
            </div>
            @endif

            {{-- Reviews --}}
            <div class="dtd-section td-reveal">
                <h3 class="td-sec-title"><i class="fa-solid fa-comments"></i> Guest Reviews</h3>
                <div class="dtd-reviews-list">
                    @foreach($reviews as $review)
                        <div class="dtd-review-card td-reveal">
                            <div class="dtd-review-header">
                                <div>
                                    <div class="dtd-review-author">{{ $review['author'] }}</div>
                                    <div class="dtd-review-flag">{{ $review['flag'] }}</div>
                                </div>
                                <span class="dtd-review-stars">★★★★★</span>
                            </div>
                            <p class="dtd-review-text">"{{ $review['text'] }}"</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Booking sidebar --}}
        <div class="dtd-booking-sidebar" id="reserve-spot">
            <div class="dtd-booking-card">
                <span class="dtd-booking-label">Starting From</span>
                <div class="dtd-booking-price">${{ number_format($dayTour->price, 0) }} <span>/ guest</span></div>
                <div class="dtd-booking-divider"></div>
                <form action="{{ url('/book-day-tour') }}" method="POST" class="dtd-booking-form">
                    @csrf
                    <input type="hidden" name="day_tour_id" value="{{ $dayTour->id }}">
                    <div class="filter-input-group">
                        <label>Preferred Date</label>
                        <input type="date" name="travel_date" class="filter-control" required min="{{ date('Y-m-d', strtotime('+1 day')) }}" value="{{ old('travel_date') }}">
                    </div>
                    <x-traveller-counts
                        :show-infants="false"
                        :required="true"
                        adults-id="dtAdults"
                        children-id="dtChildren"
                        class="dtd-traveller-row"
                    />
                    <div class="filter-input-group">
                        <label>Children's Ages <span class="field-hint">(if any)</span></label>
                        <input type="text" name="children_ages" class="filter-control" placeholder="e.g. 6, 9" value="{{ old('children_ages') }}">
                    </div>
                    <div class="filter-input-group">
                        <label>Full Name</label>
                        <input type="text" name="customer_name" class="filter-control" placeholder="John Doe" required value="{{ old('customer_name') }}">
                    </div>
                    <div class="filter-input-group">
                        <label>Email</label>
                        <input type="email" name="customer_email" class="filter-control" placeholder="john@example.com" required value="{{ old('customer_email') }}">
                    </div>
                    <div class="filter-input-group">
                        <label>Phone / WhatsApp</label>
                        <input type="tel" name="customer_phone" class="filter-control" placeholder="+1 234 567 8900" required value="{{ old('customer_phone') }}">
                    </div>
                    <div class="filter-input-group">
                        <label>Pickup Hotel</label>
                        <input type="text" name="special_requirements" class="filter-control" placeholder="e.g. Cinnamon Grand Colombo" value="{{ old('special_requirements') }}">
                    </div>
                    <button type="submit" class="btn btn-gold" style="width:100%;font-size:13.5px;padding:14px 0;margin-top:6px;">
                        Reserve Your Spot Now <i class="fa-solid fa-arrow-right" style="margin-left:6px;"></i>
                    </button>
                </form>
                <div class="dtd-booking-trust">
                    <div class="dtd-trust-badge"><i class="fa-solid fa-shield-halved"></i> Secure Booking</div>
                    <div class="dtd-trust-badge"><i class="fa-solid fa-rotate-left"></i> Free Cancellation</div>
                    <div class="dtd-trust-badge"><i class="fa-solid fa-headset"></i> 24/7 Support</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Related tours --}}
@if($relatedDayTours->isNotEmpty())
<section class="dtd-related-section">
    <div class="container">
        <h2 class="dtd-related-title">You May Also Love</h2>
        <p class="dtd-related-subtitle">Explore more curated day excursions across Sri Lanka</p>
        <div class="dt-tours-grid" style="padding:0;">
            @foreach($relatedDayTours as $related)
                <a href="{{ url('/day-tours/' . $related->slug) }}" class="dt-card td-reveal">
                    <div class="dt-card-img">
                        <img src="{{ asset($related->image_path) }}" alt="{{ $related->title }}" loading="lazy">
                        <span class="dt-card-cat">{{ $related->category }}</span>
                    </div>
                    <div class="dt-card-body">
                        <h3 class="dt-card-title" style="font-size:16px;">{{ $related->title }}</h3>
                        <div class="dt-card-details" style="margin-bottom:12px;">
                            <span><i class="fa-solid fa-clock"></i> {{ $related->duration_hours }}</span>
                            <span><i class="fa-solid fa-star"></i> {{ number_format($related->rating, 1) }}</span>
                        </div>
                        <div class="dt-card-footer">
                            <div class="dt-card-price">${{ number_format($related->price, 0) }}</div>
                            <span class="btn btn-gold dt-book-cta" style="font-size:11px;padding:8px 14px;">View Tour</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Mobile bar --}}
<div class="dtd-mobile-bar">
    <div>
        <span style="font-size:10px;color:var(--gray-dark);display:block;letter-spacing:1px;text-transform:uppercase;">From</span>
        <span style="font-size:22px;font-weight:800;color:var(--primary);font-family:var(--font-serif);">${{ number_format($dayTour->price, 0) }}</span>
    </div>
    <a href="#reserve-spot" class="btn btn-gold" style="font-size:13px;padding:12px 24px;">Reserve Spot</a>
</div>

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

const lbImgs = Array.from(document.querySelectorAll('#dtdGallery .td-gallery-item img')).map(i => i.src);
let lbIdx = 0;

function openLightbox(idx) {
    if (!lbImgs.length) return;
    lbIdx = idx;
    document.getElementById('dtdLightboxImg').src = lbImgs[idx];
    document.getElementById('dtdLbCounter').textContent = (idx + 1) + ' / ' + lbImgs.length;
    document.getElementById('dtdLightbox').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeLightbox() {
    document.getElementById('dtdLightbox').classList.remove('open');
    document.body.style.overflow = '';
}
function lbNav(dir) {
    lbIdx = (lbIdx + dir + lbImgs.length) % lbImgs.length;
    document.getElementById('dtdLightboxImg').src = lbImgs[lbIdx];
    document.getElementById('dtdLbCounter').textContent = (lbIdx + 1) + ' / ' + lbImgs.length;
}
document.getElementById('dtdLightbox').addEventListener('click', e => {
    if (e.target === document.getElementById('dtdLightbox')) closeLightbox();
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowRight') lbNav(1);
    if (e.key === 'ArrowLeft') lbNav(-1);
});
</script>
@endsection
