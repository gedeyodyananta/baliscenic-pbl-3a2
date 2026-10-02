@extends('layouts.app')
@section('title', 'Plan Your Journey | Avondora Travels — Custom Itinerary Planner')

@section('meta_description', 'Build your tailor-made Sri Lanka or Maldives itinerary with Avondora Travels. Tell us your dates, interests, and travel style — we reply within 24 hours.')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/tours.css') }}">
<link rel="stylesheet" href="{{ asset('css/plan.css') }}">
@endsection

@section('content')

{{-- Hero --}}
<section class="pl-hero">
    <div class="pl-hero-bg" style="background-image: url('{{ asset($intro['hero_image'] ?? 'images/homepage/shutterstock_229015006.jpg') }}');"></div>
    <div class="pl-hero-overlay"></div>
    <div class="pl-hero-shine"></div>
    <div class="pl-hero-content">
        <span class="pl-hero-label">{{ $intro['label'] ?? 'Tailor-Made Travel' }}</span>
        <h1 class="pl-hero-title">{{ $intro['title'] ?? 'Plan Your Journey' }}</h1>
        <p class="pl-hero-sub">{{ $intro['subtitle'] ?? '' }}</p>
    </div>
</section>

<section class="container pl-main-section">

    @if(session('success'))
        <div class="pl-success-card pl-reveal">
            <div class="pl-success-icon"><i class="fa-solid fa-circle-check"></i></div>
            <h2>{{ $success['title'] ?? 'Thank You!' }}</h2>
            <p>{{ session('success') }}</p>
            <div class="pl-success-actions">
                <a href="{{ url('/') }}" class="btn btn-gold">
                    <i class="fa-solid fa-home"></i> Back to Home
                </a>
                <a href="{{ url('/journeys') }}" class="btn btn-outline">
                    <i class="fa-solid fa-route"></i> Browse Journeys
                </a>
            </div>
        </div>
    @else

    <div class="pl-layout">

        {{-- Form column --}}
        <div class="pl-form-card pl-reveal">

            {{-- Step progress --}}
            <div class="pl-steps" id="planStepsBar">
                @foreach($steps as $i => $step)
                    @if($i > 0)
                        <div class="pl-step-line" id="line{{ $i }}"></div>
                    @endif
                    <div class="pl-step-node {{ $i === 0 ? 'active' : '' }}" id="node{{ $step['num'] }}">
                        <div class="pl-step-circle">{{ $step['num'] }}</div>
                        <span>{{ $step['label'] }}</span>
                    </div>
                @endforeach
            </div>

            @if($errors->any())
                <div class="ct-success-banner" style="background:#fef2f2;border-color:#fecaca;color:#991b1b;margin-bottom:24px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>Please correct the highlighted fields and try again.</span>
                </div>
            @endif

            <form action="{{ url('/plan') }}" method="POST" id="customPlanForm" class="plan-wrapper" style="grid-template-columns:1fr;max-width:none;margin:0;">
                @csrf

                {{-- STEP 1: Select Journey --}}
                <div class="form-step active" id="pstep1">
                    <h3 class="step-title"><i class="fa-solid fa-map"></i> Step 1: Select Journey</h3>
                    <p class="step-desc">Choose your journey category and travel timeline.</p>

                    <div class="journey-type-selector">
                        <label class="journey-type-card {{ old('journey_type', request('journey_type', 'multi_day')) === 'multi_day' ? 'selected' : '' }}" id="typeMultiBtn">
                            <input type="radio" name="journey_type" value="multi_day" {{ old('journey_type', request('journey_type', 'multi_day')) === 'multi_day' ? 'checked' : '' }} required>
                            <div class="journey-type-inner">
                                <i class="fa-solid fa-route"></i>
                                <h4>Multi-Day Journey</h4>
                                <p>5–14 days full packages</p>
                            </div>
                        </label>
                        <label class="journey-type-card {{ old('journey_type', request('journey_type')) === 'day_tour' ? 'selected' : '' }}" id="typeDayBtn">
                            <input type="radio" name="journey_type" value="day_tour" {{ old('journey_type', request('journey_type')) === 'day_tour' ? 'checked' : '' }}>
                            <div class="journey-type-inner">
                                <i class="fa-solid fa-sun"></i>
                                <h4>Day Tour Excursion</h4>
                                <p>1-day trips and local tours</p>
                            </div>
                        </label>
                    </div>

                    <div class="filter-input-group" id="multiSelectBox" style="margin-bottom:20px;">
                        <label>Select Tour Package</label>
                        <select name="tour_id" class="filter-control" id="tourSelectField">
                            <option value="">— Choose Curated Package —</option>
                            @foreach($tours as $t)
                                <option value="{{ $t->id }}" data-days="{{ $t->duration_days }}" @selected(old('tour_id', request('tour_id')) == $t->id)>{{ $t->title }} ({{ $t->duration_days }} Days)</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-input-group" id="daySelectBox" style="margin-bottom:20px;display:none;">
                        <label>Select Day Tour</label>
                        <select name="day_tour_id" class="filter-control" id="dayTourSelectField">
                            <option value="">— Choose Excursion —</option>
                            @foreach($dayTours as $dt)
                                <option value="{{ $dt->id }}" data-days="1" @selected(old('day_tour_id', request('day_tour_id')) == $dt->id)>{{ $dt->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="filter-input-group">
                            <label>Preferred Travel Month</label>
                            <select name="travel_month" class="filter-control" id="monthField">
                                @foreach(\App\Support\FormOptions::get('travel_months') as $m)
                                    <option value="{{ $m }}" @selected(old('travel_month', request('travel_month', 'Flexible / Not decided')) === $m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-input-group">
                            <label>Trip Length</label>
                            <select name="duration_range" class="filter-control" id="durationField">
                                @foreach(\App\Support\FormOptions::get('duration_ranges') as $value => $label)
                                    <option value="{{ $value }}" @selected(old('duration_range', request('duration_range', '6-8 Days')) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="step-nav">
                        <div></div>
                        <button type="button" class="btn btn-gold" onclick="goNext(1)">
                            Next Step <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                {{-- STEP 2: Travel Plan --}}
                <div class="form-step" id="pstep2">
                    <h3 class="step-title"><i class="fa-solid fa-calendar-days"></i> Step 2: Travel Plan</h3>
                    <p class="step-desc">Provide your arrival details and hotel preferences.</p>

                    <div class="pl-step-alert" id="pstep2Alert" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span id="pstep2AlertText"></span>
                    </div>

                    <div class="form-row">
                        <div class="filter-input-group">
                            <label>Arrival Date *</label>
                            <input type="date" name="travel_date" class="filter-control @error('travel_date') is-invalid @enderror" required id="arrivalField" value="{{ old('travel_date', request('travel_date')) }}">
                            @error('travel_date')<span class="text-danger" style="font-size:12px;">{{ $message }}</span>@enderror
                        </div>
                        <div class="filter-input-group">
                            <label>Departure Date *</label>
                            <input type="date" name="departure_date" class="filter-control" required id="departureField" value="{{ old('departure_date') }}">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="filter-input-group">
                            <label>Arrival Airport</label>
                            <select name="arrival_airport" class="filter-control" id="airportField">
                                @foreach(\App\Support\FormOptions::get('arrival_airports') as $value => $label)
                                    <option value="{{ $value }}" @selected(old('arrival_airport', request('arrival_airport', 'Colombo (BIA)')) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-input-group">
                            <label>Hotel Standard</label>
                            <select name="hotel_category" class="filter-control" id="hotelCatField">
                                @foreach(\App\Support\FormOptions::get('hotel_categories') as $value => $label)
                                    <option value="{{ $value }}" @selected(old('hotel_category', request('hotel_category', '5-Star Luxury')) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="filter-input-group" style="margin-bottom:20px;">
                        <label>Room Type</label>
                        <select name="room_type" class="filter-control" id="roomField">
                            @foreach(\App\Support\FormOptions::get('room_types') as $value => $label)
                                <option value="{{ $value }}" @selected(old('room_type', request('room_type', 'Double Room (1 bed)')) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="filter-input-group" style="margin-bottom:20px;">
                        <label>Travel Interests</label>
                        <div class="pl-interests-grid">
                            @foreach($interests as $interest)
                                <label class="pl-interest-label">
                                    <input type="checkbox" name="interests[]" value="{{ $interest }}" @checked(is_array(old('interests')) && in_array($interest, old('interests')))>
                                    {{ $interest }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="step-nav">
                        <button type="button" class="btn btn-outline" onclick="goBack(2)">
                            <i class="fa-solid fa-arrow-left"></i> Back
                        </button>
                        <button type="button" class="btn btn-gold" onclick="goNext(2)">
                            Next Step <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                {{-- STEP 3: Traveller Details --}}
                <div class="form-step" id="pstep3">
                    <h3 class="step-title"><i class="fa-solid fa-users"></i> Step 3: Your Details</h3>
                    <p class="step-desc">Enter passenger details and estimated budget.</p>

                    <div class="pl-step-alert" id="pstep3Alert" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span id="pstep3AlertText"></span>
                    </div>

                    <div class="form-row">
                        <div class="filter-input-group" style="max-width:140px;">
                            <label>Title *</label>
                            <select name="title" class="filter-control" required id="titleField">
                                @foreach(\App\Support\FormOptions::get('titles') as $t)
                                    <option value="{{ $t }}" @selected(old('title', 'Mr.') === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="filter-input-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" class="filter-control @error('first_name') is-invalid @enderror" placeholder="First Name" required id="fnameField" value="{{ old('first_name') }}">
                            @error('first_name')<span class="text-danger" style="font-size:12px;">{{ $message }}</span>@enderror
                        </div>
                        <div class="filter-input-group">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" class="filter-control @error('last_name') is-invalid @enderror" placeholder="Last Name" required id="lnameField" value="{{ old('last_name') }}">
                            @error('last_name')<span class="text-danger" style="font-size:12px;">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="filter-input-group">
                            <label>Email Address *</label>
                            <input type="email" name="email" class="filter-control @error('email') is-invalid @enderror" placeholder="your@email.com" required id="emailField" value="{{ old('email') }}">
                            @error('email')<span class="text-danger" style="font-size:12px;">{{ $message }}</span>@enderror
                        </div>
                        <div class="filter-input-group">
                            <label>Phone / WhatsApp *</label>
                            <input type="tel" name="phone" class="filter-control @error('phone') is-invalid @enderror" placeholder="+1 234 567 8900" required id="phoneField" value="{{ old('phone') }}">
                            @error('phone')<span class="text-danger" style="font-size:12px;">{{ $message }}</span>@enderror
                        </div>
                        <div class="filter-input-group">
                            <label>Country *</label>
                            <select name="country" class="filter-control @error('country') is-invalid @enderror" required id="countryField">
                                <option value="">— Select your country —</option>
                                @foreach(\App\Support\FormOptions::get('countries') as $country)
                                    <option value="{{ $country }}" @selected(old('country', request('country')) === $country)>{{ $country }}</option>
                                @endforeach
                            </select>
                            @error('country')<span class="text-danger" style="font-size:12px;">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <x-traveller-counts :required="true" class="pl-traveller-row" style="margin-bottom:20px;" />

                    <div class="form-row" style="margin-bottom:20px;">
                        <div class="filter-input-group">
                            <label>Children's Ages <span class="field-hint">(if travelling with children)</span></label>
                            <input type="text" name="children_ages" class="filter-control" placeholder="e.g. 5, 8" id="childrenAgesField" value="{{ old('children_ages') }}">
                        </div>
                        <div class="filter-input-group">
                            <label>Estimated Budget (USD) *</label>
                            <select name="budget" class="filter-control" required id="budgetField">
                                <option value="">— Select budget range —</option>
                                @foreach(\App\Support\FormOptions::get('budget_ranges') as $value => $label)
                                    <option value="{{ $value }}" @selected(old('budget') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="filter-input-group" style="margin-bottom:20px;">
                        <label>Special Requests / Notes</label>
                        <textarea name="preferences" class="filter-control" rows="4" placeholder="E.g. vegetarian meals, specific hotel upgrades, airport fast track..." id="prefsField">{{ old('preferences') }}</textarea>
                    </div>

                    <div class="step-nav">
                        <button type="button" class="btn btn-outline" onclick="goBack(3)">
                            <i class="fa-solid fa-arrow-left"></i> Back
                        </button>
                        <button type="button" class="btn btn-gold" onclick="goNext(3)">
                            Review Plan <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>

                {{-- STEP 4: Review --}}
                <div class="form-step" id="pstep4">
                    <h3 class="step-title"><i class="fa-solid fa-clipboard-check"></i> Step 4: Review Summary</h3>
                    <p class="step-desc">Confirm details before submitting your inquiry.</p>

                    <div class="pl-rev-grid">
                        <div class="pl-rev-item">
                            <span>Selected Tour</span>
                            <span id="revTourName">—</span>
                        </div>
                        <div class="pl-rev-item">
                            <span>Travel Dates</span>
                            <span id="revDates">—</span>
                        </div>
                        <div class="pl-rev-item">
                            <span>Hotel Standard</span>
                            <span id="revHotel">—</span>
                        </div>
                        <div class="pl-rev-item">
                            <span>Room Preference</span>
                            <span id="revRoom">—</span>
                        </div>
                        <div class="pl-rev-item">
                            <span>Travellers Count</span>
                            <span id="revTravellers">—</span>
                        </div>
                        <div class="pl-rev-item">
                            <span>Inquiry Budget</span>
                            <span id="revBudget">—</span>
                        </div>
                        <div class="pl-rev-item" style="grid-column:span 2;">
                            <span>Customer Details</span>
                            <span id="revCustDetails">—</span>
                        </div>
                        <div class="pl-rev-item" style="grid-column:span 2;">
                            <span>Special Requests</span>
                            <span id="revRequests">—</span>
                        </div>
                    </div>

                    <input type="hidden" name="name" id="hiddenNameField">
                    <input type="hidden" name="guests" id="hiddenGuestsField" value="2">

                    <div class="step-nav">
                        <button type="button" class="btn btn-outline" onclick="goBack(4)">
                            <i class="fa-solid fa-arrow-left"></i> Edit Details
                        </button>
                        <button type="submit" class="btn btn-gold">
                            Submit Inquiry <i class="fa-solid fa-paper-plane" style="margin-left:8px;"></i>
                        </button>
                    </div>
                </div>

            </form>
        </div>

        {{-- Sidebar --}}
        <aside class="pl-sidebar pl-reveal">
            @if(!empty($sidebar['image']))
                <div class="pl-sidebar-image">
                    <img src="{{ asset($sidebar['image']) }}" alt="Tailor-made travel with Avondora" loading="lazy">
                </div>
            @endif
            <div class="pl-sidebar-card">
                <h4>{{ $sidebar['title'] ?? 'Why Plan With Avondora?' }}</h4>
                @if(!empty($sidebar['quote']))
                    <blockquote class="pl-sidebar-quote">
                        "{{ $sidebar['quote'] }}"
                        @if(!empty($sidebar['quote_author']))
                            <cite>— {{ $sidebar['quote_author'] }}</cite>
                        @endif
                    </blockquote>
                @endif
                @if(!empty($sidebar['points']))
                    <ul class="pl-sidebar-points">
                        @foreach($sidebar['points'] as $point)
                            <li>
                                <i class="fa-solid {{ $point['icon'] ?? 'fa-check' }}"></i>
                                {{ $point['text'] }}
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ $whatsapp }}" class="pl-sidebar-wa" target="_blank" rel="noopener">
                    <i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp
                </a>
            </div>
        </aside>

    </div>

    @if(!empty($trust))
        <div class="pl-trust-bar">
            @foreach($trust as $item)
                <div class="pl-trust-item pl-reveal">
                    <i class="fa-solid {{ $item['icon'] ?? 'fa-check' }}"></i>
                    {{ $item['text'] }}
                </div>
            @endforeach
        </div>
    @endif

    @endif

</section>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {

    const multiRadio = document.querySelector('input[value="multi_day"]');
    const dayRadio   = document.querySelector('input[value="day_tour"]');

    if (multiRadio && dayRadio) {
        const syncJourneyType = () => {
            const isMulti = multiRadio.checked;
            document.getElementById('multiSelectBox').style.display = isMulti ? 'block' : 'none';
            document.getElementById('daySelectBox').style.display = isMulti ? 'none' : 'block';
            document.getElementById('typeMultiBtn').classList.toggle('selected', isMulti);
            document.getElementById('typeDayBtn').classList.toggle('selected', !isMulti);
        };
        multiRadio.addEventListener('change', syncJourneyType);
        dayRadio.addEventListener('change', syncJourneyType);
        syncJourneyType();
    }

    document.querySelectorAll('.pl-reveal').forEach(el => {
        const obs = new IntersectionObserver(entries => {
            entries.forEach(e => {
                if (e.isIntersecting) {
                    e.target.classList.add('pl-visible');
                    obs.unobserve(e.target);
                }
            });
        }, { threshold: 0.12 });
        obs.observe(el);
    });

    document.querySelectorAll('#customPlanForm input, #customPlanForm select, #customPlanForm textarea').forEach(el => {
        el.addEventListener('input', () => clearFieldError(el));
        el.addEventListener('change', () => clearFieldError(el));
    });

    @if($errors->any())
        const firstErrorStep = {{ $errors->has('first_name') || $errors->has('last_name') || $errors->has('email') || $errors->has('phone') || $errors->has('country') ? 3 : ($errors->has('travel_date') ? 2 : 1) }};
        for (let s = 1; s <= 4; s++) {
            document.getElementById('pstep' + s)?.classList.toggle('active', s === firstErrorStep);
        }
        updatePlanIndicators(firstErrorStep);
    @endif

});

function showStepAlert(stepNum, message) {
    const alert = document.getElementById('pstep' + stepNum + 'Alert');
    const text = document.getElementById('pstep' + stepNum + 'AlertText');
    if (alert && text) {
        text.textContent = message;
        alert.classList.add('is-visible');
    }
}

function hideStepAlert(stepNum) {
    const alert = document.getElementById('pstep' + stepNum + 'Alert');
    if (alert) alert.classList.remove('is-visible');
}

function showFieldError(input, message) {
    if (!input) return;
    input.classList.add('pl-input-error');
    let err = input.parentElement.querySelector('.pl-field-error');
    if (!err) {
        err = document.createElement('span');
        err.className = 'pl-field-error';
        err.setAttribute('role', 'alert');
        input.parentElement.appendChild(err);
    }
    err.textContent = message;
    err.classList.add('is-visible');
}

function clearFieldError(input) {
    if (!input) return;
    input.classList.remove('pl-input-error');
    const err = input.parentElement.querySelector('.pl-field-error');
    if (err) {
        err.textContent = '';
        err.classList.remove('is-visible');
    }
    const step = input.closest('.form-step');
    if (step && !step.querySelector('.pl-field-error.is-visible')) {
        const id = step.id.replace('pstep', '');
        hideStepAlert(id);
    }
}

function clearStepValidation(stepNum) {
    hideStepAlert(stepNum);
    const step = document.getElementById('pstep' + stepNum);
    if (!step) return;
    step.querySelectorAll('.pl-input-error').forEach(el => clearFieldError(el));
}

function validateStep2() {
    clearStepValidation(2);
    const arrival = document.getElementById('arrivalField');
    const departure = document.getElementById('departureField');
    let valid = true;
    let errorCount = 0;

    if (!arrival.value) {
        showFieldError(arrival, 'Please select your arrival date.');
        valid = false;
        errorCount++;
    }
    if (!departure.value) {
        showFieldError(departure, 'Please select your departure date.');
        valid = false;
        errorCount++;
    }
    if (arrival.value && departure.value && departure.value < arrival.value) {
        showFieldError(departure, 'Departure date must be on or after arrival date.');
        valid = false;
        errorCount++;
    }

    if (!valid) {
        showStepAlert(2, errorCount > 1
            ? 'Please fix the highlighted date fields before continuing.'
            : 'Please complete the required date fields before continuing.');
        arrival.focus();
    }
    return valid;
}

function validateStep3() {
    clearStepValidation(3);
    const fields = [
        { el: document.getElementById('fnameField'), msg: 'First name is required.' },
        { el: document.getElementById('lnameField'), msg: 'Last name is required.' },
        { el: document.getElementById('emailField'), msg: 'Email address is required.' },
        { el: document.getElementById('phoneField'), msg: 'Phone or WhatsApp number is required.' },
        { el: document.getElementById('countryField'), msg: 'Country is required.' },
        { el: document.getElementById('budgetField'), msg: 'Please select your estimated budget range.' },
    ];
    let valid = true;
    let firstInvalid = null;

    fields.forEach(({ el, msg }) => {
        const empty = el.tagName === 'SELECT' ? !el.value : !el.value.trim();
        if (empty) {
            showFieldError(el, msg);
            valid = false;
            if (!firstInvalid) firstInvalid = el;
        }
    });

    const email = document.getElementById('emailField');
    if (email.value.trim() && !email.checkValidity()) {
        showFieldError(email, 'Please enter a valid email address.');
        valid = false;
        if (!firstInvalid) firstInvalid = email;
    }

    const adultsEl = document.getElementById('adultsField');
    const adults = Math.max(0, parseInt(adultsEl?.value, 10) || 0);
    if (!adultsEl?.value || adults < 1) {
        showFieldError(adultsEl, 'Please enter at least 1 adult.');
        valid = false;
        if (!firstInvalid) firstInvalid = adultsEl;
    }

    if (!valid) {
        showStepAlert(3, 'Please fill in all required fields marked below.');
        (firstInvalid || document.getElementById('fnameField')).focus();
        return false;
    }

    document.getElementById('hiddenNameField').value =
        document.getElementById('fnameField').value.trim() + ' ' +
        document.getElementById('lnameField').value.trim();

    const kids = Math.max(0, parseInt(document.getElementById('childrenField')?.value, 10) || 0);
    document.getElementById('hiddenGuestsField').value = adults + kids;
    return true;
}

function goNext(current) {
    if (current === 2 && !validateStep2()) return;
    if (current === 3 && !validateStep3()) return;

    hideStepAlert(current);

    document.getElementById('pstep' + current).classList.remove('active');
    document.getElementById('pstep' + (current + 1)).classList.add('active');
    updatePlanIndicators(current + 1);

    if (current + 1 === 4) populateReviewData();

    window.scrollTo({ top: document.querySelector('.pl-form-card').offsetTop - 100, behavior: 'smooth' });
}

function goBack(current) {
    clearStepValidation(current);
    document.getElementById('pstep' + current).classList.remove('active');
    document.getElementById('pstep' + (current - 1)).classList.add('active');
    updatePlanIndicators(current - 1);
    window.scrollTo({ top: document.querySelector('.pl-form-card').offsetTop - 100, behavior: 'smooth' });
}

function updatePlanIndicators(active) {
    for (let i = 1; i <= 4; i++) {
        const node = document.getElementById('node' + i);
        if (node) {
            node.classList.remove('active', 'done');
            if (i < active) node.classList.add('done');
            if (i === active) node.classList.add('active');
        }
        const line = document.getElementById('line' + i);
        if (line) line.classList.toggle('done', i < active);
    }
}

function populateReviewData() {
    const isMulti = document.querySelector('input[name="journey_type"]:checked').value === 'multi_day';

    let tourName = '—';
    if (isMulti) {
        const select = document.getElementById('tourSelectField');
        tourName = select.options[select.selectedIndex]?.text || 'Custom Itinerary Package';
    } else {
        const select = document.getElementById('dayTourSelectField');
        tourName = select.options[select.selectedIndex]?.text || 'Custom Day Excursion';
    }

    const arrival = document.getElementById('arrivalField').value;
    const departure = document.getElementById('departureField').value;
    const hotel = document.getElementById('hotelCatField').value;
    const room = document.getElementById('roomField').value;
    const adults = document.getElementById('adultsField').value;
    const children = document.getElementById('childrenField').value;
    const infantsEl = document.getElementById('infantsField');
    const infants = infantsEl ? infantsEl.value : '0';
    const childrenAges = document.getElementById('childrenAgesField')?.value || '';
    const budgetSelect = document.getElementById('budgetField');
    const budget = budgetSelect.options[budgetSelect.selectedIndex]?.text || budgetSelect.value;
    const title = document.getElementById('titleField').value;
    const fname = document.getElementById('fnameField').value;
    const lname = document.getElementById('lnameField').value;
    const email = document.getElementById('emailField').value;
    const phone = document.getElementById('phoneField').value;
    const country = document.getElementById('countryField').value;
    const prefs = document.getElementById('prefsField').value;

    document.getElementById('revTourName').textContent = tourName;
    document.getElementById('revDates').textContent = arrival + ' to ' + departure;
    document.getElementById('revHotel').textContent = hotel;
    document.getElementById('revRoom').textContent = room;
    let travellerText = adults + ' Adults (12+), ' + children + ' Children (2–11)';
    if (parseInt(infants) > 0) travellerText += ', ' + infants + ' Infant(s) (under 2)';
    if (childrenAges.trim()) travellerText += ' — Ages: ' + childrenAges.trim();
    document.getElementById('revTravellers').textContent = travellerText;
    document.getElementById('revBudget').textContent = budget;
    document.getElementById('revCustDetails').textContent = title + ' ' + fname + ' ' + lname + ' (' + email + ', ' + phone + ', ' + country + ')';
    document.getElementById('revRequests').textContent = prefs ? prefs : 'None';
}
</script>
@endsection
