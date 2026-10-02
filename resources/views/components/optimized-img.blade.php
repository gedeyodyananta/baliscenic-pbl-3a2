@props([
    'src',
    'alt' => '',
    'width' => null,
    'height' => null,
    'lazy' => true,
    'priority' => false,
    'webp' => true,
])

@php
    $original = ltrim($src, '/');
    $best = $webp ? \App\Support\Media::bestSource($original) : $original;
    $imgUrl = \App\Support\Media::url($best);
    $fallbackUrl = \App\Support\Media::url($original);
    $usePicture = $webp && $best !== $original && str_ends_with(strtolower($best), '.webp');
@endphp

@if($usePicture)
<picture {{ $attributes->only('class') }}>
    <source srcset="{{ $imgUrl }}" type="image/webp">
    <img
        src="{{ $fallbackUrl }}"
        alt="{{ $alt }}"
        @if($width) width="{{ $width }}" @endif
        @if($height) height="{{ $height }}" @endif
        @if($priority) loading="eager" fetchpriority="high" @elseif($lazy) loading="lazy" @endif
        decoding="async"
        {{ $attributes->except('class') }}
    >
</picture>
@else
<img
    src="{{ $imgUrl }}"
    alt="{{ $alt }}"
    @if($width) width="{{ $width }}" @endif
    @if($height) height="{{ $height }}" @endif
    @if($priority) loading="eager" fetchpriority="high" @elseif($lazy) loading="lazy" @endif
    decoding="async"
    {{ $attributes }}
>
@endif
