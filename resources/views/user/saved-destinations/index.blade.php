@extends('layouts.app')

@section('title', __('app.saved_destinations_title') . ' - Bali Scenic')
@section('styles')
    <x-stylesheet file="customer-area.css" />
@endsection

@section('content')
<section class="usr-section usr-account-page">
    <div class="container usr-wrap">
        @include('user.profile._sidebar', ['active' => 'saved_destinations'])
        <div class="usr-main">
            @include('user.profile._page-heading', [
                'title' => __('app.saved_destinations_title'),
                'description' => __('app.saved_destinations_intro'),
            ])

            <div class="usr-card{{ $destinations->isNotEmpty() ? ' usr-card--saved-destinations' : '' }}">
                @if($destinations->isEmpty())
                    <div class="usr-empty">
                        <i class="fa-regular fa-heart" aria-hidden="true"></i>
                        <h2>{{ __('app.saved_destinations_empty_title') }}</h2>
                        <p>{{ __('app.saved_destinations_empty_body') }}</p>
                        <a href="{{ route('destinations.index') }}" class="usr-btn usr-btn-primary">{{ __('app.saved_destinations_browse') }}</a>
                    </div>
                @else
                    <div class="usr-saved-grid" data-saved-destinations-list>
                        @foreach($destinations as $destination)
                            @php $image = $destination->cardImageUrl(); @endphp
                            <article class="usr-saved-card" data-saved-destination-card>
                                <a href="{{ route('destinations.show', $destination->slug) }}" class="usr-saved-image">
                                    @if($image)
                                        <img src="{{ $image }}" alt="{{ $destination->localizedName() }}" width="560" height="420" loading="lazy">
                                    @endif
                                </a>
                                <div class="usr-saved-copy">
                                    <div class="usr-saved-details">
                                        <p class="destination-card-location">{{ $destination->displayLocation('Bali') }}</p>
                                        <x-destination-rating :destination="$destination" class="usr-saved-rating" />
                                        <h2><a href="{{ route('destinations.show', $destination->slug) }}">{{ $destination->localizedName() }}</a></h2>
                                        <strong>{{ $destination->formatted_ticket_price }} {{ __('app.per_person') }}</strong>
                                    </div>
                                    <x-save-destination-button :destination="$destination" :saved="true" />
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <div class="usr-empty" data-saved-destinations-empty hidden>
                        <i class="fa-regular fa-heart" aria-hidden="true"></i>
                        <h2>{{ __('app.saved_destinations_empty_title') }}</h2>
                        <p>{{ __('app.saved_destinations_empty_body') }}</p>
                        <a href="{{ route('destinations.index') }}" class="usr-btn usr-btn-primary">{{ __('app.saved_destinations_browse') }}</a>
                    </div>
                    <div data-saved-destinations-pagination>{{ $destinations->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
