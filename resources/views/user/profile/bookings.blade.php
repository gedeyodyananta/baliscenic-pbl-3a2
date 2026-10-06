@extends('layouts.app')
@section('title', 'My Bookings | Avondora Travels')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/user.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'bookings'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>My Bookings</h2>
                </div>

                @if($bookings->isEmpty())
                    <div class="usr-empty">
                        <i class="fa-solid fa-calendar-xmark"></i>
                        <h3>No bookings yet</h3>
                        <p>Your journey requests will appear here once you submit a booking.</p>
                        <a href="{{ url('/plan') }}" class="btn btn-gold">Plan a Journey</a>
                    </div>
                @else
                    <div class="usr-bookings-list">
                        @foreach($bookings as $booking)
                        <div class="usr-booking-item">
                            <div class="usr-booking-info">
                                <span class="usr-booking-type">
                                    {{ $booking->booking_type === 'day_tour' ? 'Day Tour' : 'Multi-Day Journey' }}
                                </span>
                                <h4>
                                    @if($booking->tour)
                                        {{ $booking->tour->title }}
                                    @elseif($booking->dayTour)
                                        {{ $booking->dayTour->title }}
                                    @else
                                        Enquiry
                                    @endif
                                </h4>
                                <div class="usr-booking-meta">
                                    @if($booking->travel_date)
                                        <span><i class="fa-solid fa-calendar"></i> {{ $booking->travel_date->format('M j, Y') }}</span>
                                    @endif
                                    <span><i class="fa-solid fa-users"></i> {{ $booking->guests_count }} {{ Str::plural('guest', $booking->guests_count) }}</span>
                                    <span><i class="fa-solid fa-clock"></i> {{ $booking->created_at->format('M j, Y') }}</span>
                                </div>
                            </div>
                            <span class="usr-booking-status usr-status-{{ $booking->status }}">
                                {{ ucfirst($booking->status) }}
                            </span>
                        </div>
                        @endforeach
                    </div>

                    {{ $bookings->links() }}
                @endif
            </div>
        </main>
    </div>
</section>
@endsection
