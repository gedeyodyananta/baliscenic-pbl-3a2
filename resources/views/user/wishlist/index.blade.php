@extends('layouts.app')
@section('title', 'My Wishlist | Avondora Travels')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'wishlist'])

        <main class="usr-main">
            <div class="usr-card">
                <div class="usr-card-head">
                    <h2>My Wishlist</h2>
                    <span class="usr-count">{{ $items->count() }} {{ Str::plural('item', $items->count()) }}</span>
                </div>

                @if(session('success'))
                    <div class="usr-alert usr-alert-success">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif

                @if($items->isEmpty())
                    <div class="usr-empty">
                        <i class="fa-solid fa-heart"></i>
                        <h3>Your wishlist is empty</h3>
                        <p>Save tours and day trips you're interested in to find them here.</p>
                        <a href="{{ url('/day-tours') }}" class="btn btn-gold">Browse Day Tours</a>
                    </div>
                @else
                    <div class="usr-wishlist-grid">
                        @foreach($items as $item)
                            @php
                                $tour = $item->tour ?? $item->dayTour;
                                $type = $item->tour_id ? 'tours' : 'day-tours';
                                $label = $item->tour_id ? 'Journey' : 'Day Tour';
                            @endphp
                            @if($tour)
                            <div class="usr-wishlist-card">
                                <a href="{{ url('/' . $type . '/' . $tour->slug) }}" class="usr-wishlist-img">
                                    <img src="{{ asset($tour->image_path) }}" alt="{{ $tour->title }}" loading="lazy">
                                    <span class="usr-wishlist-type">{{ $label }}</span>
                                </a>
                                <div class="usr-wishlist-body">
                                    <h4>
                                        <a href="{{ url('/' . $type . '/' . $tour->slug) }}">{{ $tour->title }}</a>
                                    </h4>
                                    @if($tour->price)
                                        <span class="usr-wishlist-price">From ${{ number_format($tour->price) }}</span>
                                    @endif
                                    <div class="usr-wishlist-actions">
                                        <a href="{{ url('/' . $type . '/' . $tour->slug) }}" class="btn btn-gold btn-sm">View</a>
                                        <form method="POST" action="{{ route('wishlist.remove') }}">
                                            @csrf
                                            @if($item->tour_id)
                                                <input type="hidden" name="tour_id" value="{{ $item->tour_id }}">
                                            @else
                                                <input type="hidden" name="day_tour_id" value="{{ $item->day_tour_id }}">
                                            @endif
                                            <button type="submit" class="btn btn-outline btn-sm usr-remove-btn">
                                                <i class="fa-solid fa-trash"></i> Remove
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </main>
    </div>
</section>
@endsection
