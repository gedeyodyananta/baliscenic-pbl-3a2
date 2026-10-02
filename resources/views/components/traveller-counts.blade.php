@props([
    'adultsName' => 'adults',
    'childrenName' => 'children',
    'infantsName' => 'infants',
    'adultsId' => 'adultsField',
    'childrenId' => 'childrenField',
    'infantsId' => 'infantsField',
    'controlClass' => 'filter-control',
    'groupClass' => 'filter-input-group',
    'showInfants' => true,
    'required' => false,
    'adultsDefault' => null,
    'childrenDefault' => null,
    'infantsDefault' => null,
])

@php
    $adultsCfg = \App\Support\FormOptions::get('travellers.adults');
    $childrenCfg = \App\Support\FormOptions::get('travellers.children');
    $infantsCfg = \App\Support\FormOptions::get('travellers.infants');

    $adultsVal = \App\Support\FormOptions::prefill($adultsName, request($adultsName, request('guests')), $adultsDefault ?? $adultsCfg['default']);
    $childrenVal = \App\Support\FormOptions::prefill($childrenName, request($childrenName), $childrenDefault ?? $childrenCfg['default']);
    $infantsVal = \App\Support\FormOptions::prefill($infantsName, request($infantsName), $infantsDefault ?? $infantsCfg['default']);
@endphp

<div {{ $attributes->merge(['class' => 'traveller-counts-row form-row']) }}>
    <div class="{{ $groupClass }}">
        <label for="{{ $adultsId }}">{{ $adultsCfg['label'] }} <span class="field-hint">({{ $adultsCfg['hint'] }})</span>@if($required) *@endif</label>
        <input
            type="number"
            name="{{ $adultsName }}"
            id="{{ $adultsId }}"
            class="{{ $controlClass }} traveller-count-input"
            min="{{ $adultsCfg['min'] }}"
            step="1"
            inputmode="numeric"
            placeholder="e.g. 2"
            value="{{ $adultsVal }}"
            @if($required) required @endif
        >
    </div>

    <div class="{{ $groupClass }}">
        <label for="{{ $childrenId }}">{{ $childrenCfg['label'] }} <span class="field-hint">({{ $childrenCfg['hint'] }})</span></label>
        <input
            type="number"
            name="{{ $childrenName }}"
            id="{{ $childrenId }}"
            class="{{ $controlClass }} traveller-count-input"
            min="{{ $childrenCfg['min'] }}"
            step="1"
            inputmode="numeric"
            placeholder="0"
            value="{{ $childrenVal }}"
        >
    </div>

    @if($showInfants)
        <div class="{{ $groupClass }}">
            <label for="{{ $infantsId }}">{{ $infantsCfg['label'] }} <span class="field-hint">({{ $infantsCfg['hint'] }})</span></label>
            <input
                type="number"
                name="{{ $infantsName }}"
                id="{{ $infantsId }}"
                class="{{ $controlClass }} traveller-count-input"
                min="{{ $infantsCfg['min'] }}"
                step="1"
                inputmode="numeric"
                placeholder="0"
                value="{{ $infantsVal }}"
            >
        </div>
    @endif
</div>
