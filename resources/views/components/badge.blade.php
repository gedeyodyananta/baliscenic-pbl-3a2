@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'count' => 'inline-flex items-center justify-center min-w-[24px] min-h-[24px] px-[6px] py-[2px] rounded-pill bg-primary text-white font-sans text-[12px] font-bold leading-none shrink-0',
        'success' => 'inline-flex items-center px-[10px] py-[5px] border border-current rounded-[6px] font-sans text-[12px] font-bold whitespace-nowrap bg-[#d1fae5] text-[#065f46]',
        'pending' => 'inline-flex items-center px-[10px] py-[5px] border border-current rounded-[6px] font-sans text-[12px] font-bold whitespace-nowrap bg-[#fef3cd] text-[#92400e]',
        'error' => 'inline-flex items-center px-[10px] py-[5px] border border-current rounded-[6px] font-sans text-[12px] font-bold whitespace-nowrap bg-[#fee2e2] text-[#991b1b]',
        'neutral' => 'inline-flex items-center px-[10px] py-[5px] border border-current rounded-[6px] font-sans text-[12px] font-bold whitespace-nowrap bg-[#f3f4f6] text-[#414943]',
    ];

    $classes = $variants[$variant] ?? $variants['neutral'];
@endphp

<span {{ $attributes->class($classes) }}>{{ $slot }}</span>
