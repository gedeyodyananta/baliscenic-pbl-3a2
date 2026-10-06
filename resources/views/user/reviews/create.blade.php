@extends('layouts.app')
@section('title', 'Write a Review | Avondora Travels')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'reviews'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>Write a Review</h2>
                </div>

                @if(session('error'))
                    <div class="usr-alert usr-alert-error">
                        <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
                    </div>
                @endif

                <p class="usr-review-note">
                    <i class="fa-solid fa-circle-info"></i>
                    Your review will be visible after approval by our team (usually within 24 hours).
                </p>

                <form method="POST" action="{{ route('reviews.store') }}" class="usr-form">
                    @csrf

                    {{-- Tour selector --}}
                    <div class="usr-form-group">
                        <label>Select Tour</label>
                        <div class="usr-tour-tabs">
                            <button type="button" class="usr-tab-btn active" data-tab="multi">Multi-Day Journey</button>
                            <button type="button" class="usr-tab-btn" data-tab="day">Day Tour</button>
                        </div>

                        <div id="tab-multi" class="usr-tab-panel">
                            <select name="tour_id" class="usr-select">
                                <option value="">— Select a journey —</option>
                                @foreach($tours as $t)
                                    <option value="{{ $t->id }}" {{ $selectedTourId == $t->id ? 'selected' : '' }}>
                                        {{ $t->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div id="tab-day" class="usr-tab-panel" style="display:none;">
                            <select name="day_tour_id" class="usr-select">
                                <option value="">— Select a day tour —</option>
                                @foreach($dayTours as $dt)
                                    <option value="{{ $dt->id }}" {{ $selectedDayTourId == $dt->id ? 'selected' : '' }}>
                                        {{ $dt->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('tour_id')<span class="usr-error">{{ $message }}</span>@enderror
                        @error('day_tour_id')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    {{-- Star rating --}}
                    <div class="usr-form-group">
                        <label>Your Rating</label>
                        <div class="usr-star-rating">
                            @for($i = 5; $i >= 1; $i--)
                                <input type="radio" id="star{{ $i }}" name="rating" value="{{ $i }}"
                                    {{ old('rating', 5) == $i ? 'checked' : '' }}>
                                <label for="star{{ $i }}"><i class="fa-solid fa-star"></i></label>
                            @endfor
                        </div>
                        @error('rating')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    {{-- Review text --}}
                    <div class="usr-form-group">
                        <label for="content">Your Review <small>(min. 20 characters)</small></label>
                        <textarea id="content" name="content" rows="6"
                            placeholder="Share your experience — what made it memorable?">{{ old('content') }}</textarea>
                        @error('content')<span class="usr-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-actions">
                        <button type="submit" class="btn btn-gold">Submit Review</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</section>

@section('scripts')
<script>
// Tab switching
document.querySelectorAll('.usr-tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.usr-tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const tab = this.dataset.tab;
        document.getElementById('tab-multi').style.display = tab === 'multi' ? '' : 'none';
        document.getElementById('tab-day').style.display   = tab === 'day'   ? '' : 'none';
    });
});
</script>
@endsection
@endsection
