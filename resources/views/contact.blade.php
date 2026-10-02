@extends('layouts.app')
@section('title', 'Contact Us | Avondora Travels — Start Planning Your Trip')

@section('meta_description', 'Contact Avondora Travels to plan your tailor-made Sri Lanka or Maldives journey. Phone, WhatsApp, email — reply within 24 hours.')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/contact.css') }}">
@endsection

@section('content')

{{-- Hero --}}
<section class="ct-hero">
    <div class="ct-hero-bg" style="background-image: url('{{ asset($intro['hero_image'] ?? 'images/homepage/colombo city tour/Galleface.jpg') }}');"></div>
    <div class="ct-hero-overlay"></div>
    <div class="ct-hero-shine"></div>
    <div class="ct-hero-content">
        <span class="ct-hero-label">{{ $intro['label'] ?? 'Get In Touch' }}</span>
        <h1 class="ct-hero-title">{{ $intro['title'] ?? 'Contact Us' }}</h1>
        <p class="ct-hero-sub">{{ $intro['subtitle'] ?? '' }}</p>
    </div>
</section>

{{-- Contact channels --}}
<section class="container ct-channels-section">
    <div class="ct-channels-grid">
        @foreach($channels as $i => $channel)
            @if(!empty($channel['link']))
                <a href="{{ $channel['link'] }}" class="ct-channel-card ct-reveal ct-reveal-d{{ min($i + 1, 3) }}" @if(str_starts_with($channel['link'], 'http')) target="_blank" rel="noopener" @endif>
            @else
                <div class="ct-channel-card ct-reveal ct-reveal-d{{ min($i + 1, 3) }}">
            @endif
                <div class="ct-channel-icon"><i class="{{ str_contains($channel['icon'], 'fa-brands') ? $channel['icon'] : 'fa-solid ' . $channel['icon'] }}"></i></div>
                <h4>{{ $channel['title'] }}</h4>
                <p>{!! implode('<br>', $channel['lines']) !!}</p>
            @if(!empty($channel['link']))
                </a>
            @else
                </div>
            @endif
        @endforeach
    </div>
</section>

{{-- Form + Office --}}
<section class="container ct-main-section">
    <div class="ct-main-grid">
        {{-- Inquiry form --}}
        <div class="ct-form-card ct-reveal">
            <h2 class="ct-form-title">Send Us an Enquiry</h2>
            <p class="ct-form-desc">Tell us about your dream trip and we'll reply with tailored options within 24 hours.</p>

            @if(session('success'))
                <div class="ct-success-banner">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <form action="{{ route('contact.submit') }}" method="POST">
                @csrf

                <div class="ct-form-grid">
                    <div class="ct-form-group">
                        <label>Full Name *</label>
                        <input type="text" name="name" class="ct-form-control" placeholder="John Doe" required value="{{ old('name') }}">
                    </div>
                    <div class="ct-form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" class="ct-form-control" placeholder="john@example.com" required value="{{ old('email') }}">
                    </div>
                    <div class="ct-form-group">
                        <label>Phone / WhatsApp *</label>
                        <input type="tel" name="phone" class="ct-form-control" placeholder="+44 7700 900000" required value="{{ old('phone') }}">
                    </div>
                    <div class="ct-form-group">
                        <label>Country *</label>
                        <select name="country" class="ct-form-control" required>
                            <option value="">— Select your country —</option>
                            @foreach(\App\Support\FormOptions::get('countries') as $country)
                                <option value="{{ $country }}" @selected(old('country', request('country')) === $country)>{{ $country }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ct-form-group">
                        <label>Journey Type *</label>
                        <select name="journey_type" class="ct-form-control" id="journeyType" required>
                            @foreach(\App\Support\FormOptions::get('journey_types') as $value => $label)
                                <option value="{{ $value }}" @selected(old('journey_type', request('journey_type', 'general')) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ct-form-group">
                        <label>Preferred Travel Date</label>
                        <input type="date" name="travel_date" class="ct-form-control" min="{{ date('Y-m-d', strtotime('+1 day')) }}" value="{{ old('travel_date', request('travel_date')) }}">
                    </div>

                    <x-traveller-counts
                        class="ct-form-full"
                        group-class="ct-form-group"
                        control-class="ct-form-control"
                        adults-id="ctAdults"
                        children-id="ctChildren"
                        infants-id="ctInfants"
                        :required="true"
                    />

                    <div class="ct-form-group">
                        <label>Children's Ages <span class="field-hint">(if travelling with children)</span></label>
                        <input type="text" name="children_ages" class="ct-form-control" placeholder="e.g. 5, 8" value="{{ old('children_ages') }}">
                    </div>

                    <div class="ct-form-group">
                        <label>Estimated Budget <span class="field-hint">(optional)</span></label>
                        <select name="budget" class="ct-form-control">
                            <option value="">— Select budget range —</option>
                            @foreach(\App\Support\FormOptions::get('budget_ranges') as $value => $label)
                                <option value="{{ $value }}" @selected(old('budget') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ct-form-group" id="tourSelectWrap" style="{{ old('journey_type') === 'multi_day' ? '' : 'display:none;' }}">
                        <label>Interested Journey</label>
                        <select name="tour_id" class="ct-form-control">
                            <option value="">— Select Journey (Optional) —</option>
                            @foreach($tours as $t)
                                <option value="{{ $t->id }}" {{ old('tour_id') == $t->id ? 'selected' : '' }}>{{ $t->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ct-form-group" id="dayTourSelectWrap" style="{{ old('journey_type') === 'day_tour' ? '' : 'display:none;' }}">
                        <label>Interested Day Tour</label>
                        <select name="day_tour_id" class="ct-form-control">
                            <option value="">— Select Day Tour (Optional) —</option>
                            @foreach($dayTours as $dt)
                                <option value="{{ $dt->id }}" {{ old('day_tour_id') == $dt->id ? 'selected' : '' }}>{{ $dt->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="ct-form-group ct-form-full">
                        <label>Your Message / Requirements *</label>
                        <textarea name="preferences" class="ct-form-control" rows="5" placeholder="Travel dates, hotel preferences, interests (culture, wildlife, beach), dietary requirements, budget range..." required style="resize:vertical; min-height:130px;">{{ old('preferences') }}</textarea>
                    </div>
                </div>

                <div class="ct-form-actions">
                    <button type="submit" class="btn btn-gold" style="font-size:14px; padding:14px 32px;">
                        Send Enquiry <i class="fa-solid fa-paper-plane" style="margin-left:8px;"></i>
                    </button>
                    <a href="{{ url('/plan') }}" class="btn btn-outline" style="font-size:13px;">Use Journey Planner</a>
                </div>
            </form>
        </div>

        {{-- Office panel --}}
        <div class="ct-office-panel ct-reveal ct-reveal-d2">
            <div class="ct-office-image">
                <img src="{{ asset($office['side_image'] ?? 'images/homepage/shutterstock_584014687.jpg') }}" alt="Plan your Sri Lanka journey with Avondora" loading="lazy">
                <span class="ct-office-image-label">Plan With Confidence</span>
            </div>
            <div class="ct-office-card">
                <h4>{{ $office['title'] ?? 'Head Office' }}</h4>
                <p>{{ $office['description'] ?? '' }}</p>
                <div class="ct-office-hours">
                    <strong>{{ $office['hours_title'] ?? 'Working Hours' }}</strong>
                    <span>{{ $office['hours'] ?? '' }}<br>{{ $office['hours_note'] ?? '' }}</span>
                </div>
                <div class="ct-map-wrap">
                    <iframe src="{{ $office['map_embed'] ?? '' }}" allowfullscreen loading="lazy" title="Colombo office map"></iframe>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Trust bar --}}
@if(count($trust))
<section class="container">
    <div class="ct-trust-bar">
        @foreach($trust as $item)
            <div class="ct-trust-item ct-reveal">
                <i class="fa-solid {{ $item['icon'] }}"></i>
                {{ $item['text'] }}
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- Photo strip — unique images --}}
@if(count($gallery))
<section class="container ct-gallery-section">
    <div class="section-header centered ct-reveal" style="margin-bottom:28px;">
        <span class="section-label">Sri Lanka Awaits</span>
        <h2 class="section-title" style="font-size:28px;">Your Journey Starts Here</h2>
    </div>
    <div class="ct-gallery-grid">
        @foreach($gallery as $i => $img)
            <div class="ct-gallery-item ct-reveal ct-reveal-d{{ min($i + 1, 3) }}">
                <img src="{{ asset($img) }}" alt="Sri Lanka travel inspiration {{ $i + 1 }}" loading="lazy">
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- WhatsApp --}}
<section class="container ct-wa-section">
    <div class="ct-wa-card ct-reveal">
        <div class="ct-wa-icon"><i class="fa-brands fa-whatsapp"></i></div>
        <div class="ct-wa-body">
            <h4>{{ $whatsapp['title'] ?? 'Need Quick Assistance?' }}</h4>
            <p>{{ $whatsapp['text'] ?? '' }}</p>
        </div>
        <a href="{{ $whatsapp['url'] ?? 'https://wa.me/94703197352' }}" class="ct-wa-btn" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp
        </a>
    </div>
</section>

{{-- FAQ --}}
@if(count($faqs))
<section class="ct-faq-section">
    <div class="container">
        <div class="section-header centered ct-reveal">
            <span class="section-label">Before You Write</span>
            <h2 class="section-title">Common Questions</h2>
        </div>
        <div class="ct-faq-grid">
            @foreach($faqs as $faq)
                <details class="ct-faq-item ct-reveal">
                    <summary>{{ $faq['question'] }} <i class="fa-solid fa-chevron-down"></i></summary>
                    <p class="ct-faq-answer">{{ $faq['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection

@section('scripts')
<script>
document.querySelectorAll('.ct-reveal').forEach(el => {
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('ct-visible'); io.unobserve(e.target); }
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
    io.observe(el);
});

const journeyType = document.getElementById('journeyType');
const tourWrap = document.getElementById('tourSelectWrap');
const dayTourWrap = document.getElementById('dayTourSelectWrap');
if (journeyType) {
    journeyType.addEventListener('change', () => {
        tourWrap.style.display = journeyType.value === 'multi_day' ? '' : 'none';
        dayTourWrap.style.display = journeyType.value === 'day_tour' ? '' : 'none';
    });
}
</script>
@endsection
