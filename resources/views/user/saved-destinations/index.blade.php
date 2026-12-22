@extends('layouts.app')

@section('title', __('app.saved_destinations_title') . ' | Bali Scenic')

@section('content')
<x-account-shell active="saved_destinations">
            @include('user.profile._page-heading', [
                'title' => __('app.saved_destinations_title'),
                'backUrl' => route('profile.index'),
                'backLabel' => __('app.back'),
                'description' => __('app.saved_destinations_intro'),
            ])

            <x-card :compact-mobile="$destinations->isNotEmpty()">
                @if($destinations->isEmpty())
                    <x-empty-state variant="account" icon="fa-regular fa-heart"
                                   :title="__('app.saved_destinations_empty_title')"
                                   :description="__('app.saved_destinations_empty_body')">
                        <x-button :href="route('destinations.index')" variant="primary">{{ __('app.saved_destinations_browse') }}</x-button>
                    </x-empty-state>
                @else
                    <div class="usr-saved-grid grid grid-cols-1 md:grid-cols-2 gap-6" data-saved-destinations-list>
                        @foreach($destinations as $destination)
                            @php $image = $destination->cardImageUrl(); @endphp
                            <article class="min-w-0 border-b border-[var(--bs-outline,#dedbd2)] pb-5 max-[760px]:pb-0 max-[760px]:border-b-0" data-saved-destination-card>
                                <a href="{{ route('destinations.show', $destination->slug) }}" class="block aspect-[4/3] overflow-hidden bg-[#e8e5dc] max-[760px]:rounded-[inherit]">
                                    @if($image)
                                        <img class="w-full h-full object-cover" src="{{ $image }}" alt="{{ $destination->localizedName() }}" width="560" height="420" loading="lazy">
                                    @endif
                                </a>
                                <div class="usr-saved-copy grid grid-cols-[minmax(0,1fr)_44px] gap-x-4 max-[760px]:gap-[4px_12px] items-center pt-4 max-[760px]:pt-3">
                                    <div class="contents">
                                        <h2 class="[grid-area:1/1] m-0 mb-2 max-[760px]:m-0 font-serif text-[1.35rem]/[1.2] font-semibold wrap-anywhere"><a class="text-inherit no-underline" href="{{ route('destinations.show', $destination->slug) }}">{{ $destination->localizedName() }}</a></h2>
                                        <p class="destination-card-location col-span-full m-0 mb-[0.35rem] max-[760px]:m-0 text-[var(--bs-on-surface-var)]">{{ $destination->displayLocation('Bali') }}</p>
                                        <x-destination-rating :destination="$destination" class="col-span-full" />
                                        <strong class="col-span-full text-[0.82rem]">{{ $destination->formatted_ticket_price }} {{ __('app.per_person') }}</strong>
                                    </div>
                                    <x-save-destination-button :destination="$destination" :saved="true" />
                                </div>
                            </article>
                        @endforeach
                    </div>
                    <x-empty-state variant="account" icon="fa-regular fa-heart"
                                   :title="__('app.saved_destinations_empty_title')"
                                   :description="__('app.saved_destinations_empty_body')"
                                   data-saved-destinations-empty hidden>
                        <x-button :href="route('destinations.index')" variant="primary">{{ __('app.saved_destinations_browse') }}</x-button>
                    </x-empty-state>
                    <div data-saved-destinations-pagination>{{ $destinations->links() }}</div>
                @endif
            </x-card>
</x-account-shell>
@endsection
