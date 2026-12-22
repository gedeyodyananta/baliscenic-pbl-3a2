@props(['symbol', 'tone' => 'forest', 'class' => ''])

@php
    $symbols = ['mountain-contour', 'ocean-wave', 'flowing-water'];
    $tones = [
        'forest' => 'text-primary',
        'sage' => 'text-bali-sage',
        'ivory' => 'text-bali-soft-ivory',
    ];
@endphp

@if(in_array($symbol, $symbols, true) && array_key_exists($tone, $tones))
    <span aria-hidden="true" class="field-notes-symbol field-notes-symbol--{{ $symbol }} w-[clamp(64px,8vw,96px)] h-[34px] {{ $tones[$tone] }} {{ $class }}"></span>
@endif
