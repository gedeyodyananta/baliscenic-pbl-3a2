@props(['number', 'tone' => 'forest', 'class' => ''])

@php
    $numColor = $tone === 'ivory' ? 'text-bali-soft-ivory' : 'text-primary';
@endphp

<div class="field-notes-chapter field-notes-chapter--{{ $tone }} inline-flex items-center gap-[14px] min-h-[36px] {{ $class }}">
    <p class="m-0 inline-flex items-baseline gap-[7px] font-serif text-[20px] tabular-nums leading-none {{ $numColor }}">
        <span class="field-notes-chapter__prefix font-sans text-[11px] font-semibold tracking-[0.06em]">N°</span>
        <span>{{ $number }}</span>
    </p>
</div>
