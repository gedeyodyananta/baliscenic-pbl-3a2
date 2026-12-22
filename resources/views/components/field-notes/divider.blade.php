@props(['tone' => 'forest', 'class' => ''])

@php
    $toneClass = $tone === 'ivory' ? 'text-bali-soft-ivory' : 'text-primary';
@endphp

<span aria-hidden="true" class="field-notes-divider w-[clamp(88px,12vw,144px)] h-[30px] mx-auto {{ $toneClass }} {{ $class }}"></span>
