@props([
    'variant' => 'account',
])

@php
    $variants = [
        'account' => 'w-full box-border min-h-[48px] px-[14px] py-[10px] border border-[var(--task-input-border)] rounded-[8px] font-sans text-[15px]/[22px] text-[#303030] bg-surface transition-[border-color,box-shadow,background-color] duration-200 focus:outline-none focus:border-primary focus:shadow-[0_0_0_3px_rgba(23,69,47,0.1)] focus:bg-surface focus-visible:outline-[3px] focus-visible:outline-primary focus-visible:outline-offset-[3px]',
        'booking' => 'w-full box-border min-h-[48px] px-[14px] py-[11px] border border-[var(--task-input-border)] rounded-[8px] bg-white text-bali-charcoal font-sans text-[15px]/[22px] outline-none transition-[border-color,background-color] duration-[140ms] ease-out hover:border-primary focus-visible:border-primary focus-visible:shadow-[0_0_0_2px_rgba(23,69,47,0.18)]',
        'contact' => 'block w-full min-h-[48px] px-[14px] py-3 border border-[var(--task-input-border)] rounded-[8px] bg-white text-bali-charcoal font-sans text-[15px]/[22px] cursor-pointer transition-[border-color,background-color] duration-150 ease-in-out focus-visible:border-primary focus-visible:bg-white focus-visible:outline-[3px] focus-visible:outline-primary focus-visible:outline-offset-[3px] aria-[invalid=true]:border-[#7F1D1D]',
    ];

    $classes = $variants[$variant] ?? $variants['account'];
@endphp

<select {{ $attributes->class($classes) }}>
    {{ $slot }}
</select>
