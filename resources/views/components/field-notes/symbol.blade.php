@props(['symbol', 'tone' => 'forest', 'class' => ''])

@php
    $symbols = ['mountain-contour', 'ocean-wave', 'flowing-water'];
    $tones = ['forest', 'gold', 'ivory'];
@endphp

@if(in_array($symbol, $symbols, true) && in_array($tone, $tones, true))
    <span aria-hidden="true" class="field-notes-symbol field-notes-symbol--{{ $symbol }} field-notes-symbol--{{ $tone }} {{ $class }}"></span>
@endif
