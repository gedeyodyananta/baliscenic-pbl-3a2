@props(['destination', 'saved' => false, 'class' => ''])

@php
    $isCustomer = auth()->check() && auth()->user()->isCustomer();
    $label = $saved
        ? __('app.saved_destination_remove_label', ['name' => $destination->localizedName()])
        : __('app.saved_destination_add_label', ['name' => $destination->localizedName()]);
@endphp

@if($isCustomer)
    <button type="button"
            {{ $attributes->class(['save-destination-button', 'is-saved' => $saved, $class]) }}
            data-save-destination
            data-destination-id="{{ $destination->id }}"
            data-store-url="{{ route('saved-destinations.store', $destination) }}"
            data-destroy-url="{{ route('saved-destinations.destroy', $destination) }}"
            data-add-label="{{ __('app.saved_destination_add_label', ['name' => $destination->localizedName()]) }}"
            data-remove-label="{{ __('app.saved_destination_remove_label', ['name' => $destination->localizedName()]) }}"
            aria-label="{{ $label }}"
            aria-pressed="{{ $saved ? 'true' : 'false' }}">
        <i class="{{ $saved ? 'fa-solid' : 'fa-regular' }} fa-heart" aria-hidden="true"></i>
    </button>
@else
    <a href="{{ route('login') }}"
       {{ $attributes->class(['save-destination-button', $class]) }}
       aria-label="{{ __('app.saved_destination_login_label', ['name' => $destination->localizedName()]) }}">
        <i class="fa-regular fa-heart" aria-hidden="true"></i>
    </a>
@endif
