@props([
    'variant' => 'primary',
    'class' => '',
    'alt' => 'Bali Scenic',
    'width' => 700,
    'height' => 330,
])

@php
    $logoAsset = match ($variant) {
        'dark' => 'baliscenic-dark.svg',
        'horizontal' => 'baliscenic-horizontal.svg',
        default => 'baliscenic-primary.svg',
    };
@endphp

<img
    src="{{ asset('assets/branding/' . $logoAsset) }}"
    alt="{{ $alt }}"
    width="{{ $width }}"
    height="{{ $height }}"
    class="{{ $class }}"
>
