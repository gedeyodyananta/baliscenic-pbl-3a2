@props([
    'variant' => 'account',
    'icon' => null,
    'passwordToggle' => false,
])

@php
    $variants = [
        'account' => 'w-full box-border min-h-[48px] px-[14px] py-[10px] border border-[var(--task-input-border)] rounded-[8px] font-sans text-[15px]/[22px] text-[#303030] bg-surface transition-[border-color,box-shadow,background-color] duration-200 focus:outline-none focus:border-primary focus:shadow-[0_0_0_3px_rgba(23,69,47,0.1)] focus:bg-surface focus-visible:outline-[3px] focus-visible:outline-primary focus-visible:outline-offset-[3px] read-only:bg-[rgba(18,60,36,0.04)] read-only:text-charcoal-muted',
        'auth' => 'w-full max-w-full min-w-0 box-border min-h-[48px] py-[11px] pl-[38px] ' . ($passwordToggle ? 'pr-[52px]' : 'pr-[14px]') . ' border border-[var(--task-input-border)] rounded-[8px] font-sans text-[15px]/[22px] text-on-surface bg-[#f8f7f4] transition-[border-color,box-shadow,background-color] duration-200 outline-none focus:border-primary focus:shadow-[0_0_0_3px_rgba(23,69,47,0.12)] focus:bg-white focus-visible:outline-primary',
        'booking' => 'w-full box-border min-h-[48px] px-[14px] py-[11px] border border-[var(--task-input-border)] rounded-[8px] bg-white text-bali-charcoal font-sans text-[15px]/[22px] outline-none transition-[border-color,background-color] duration-[140ms] ease-out hover:border-primary focus-visible:border-primary focus-visible:shadow-[0_0_0_2px_rgba(23,69,47,0.18)]',
        'contact' => 'block w-full min-h-[48px] px-[14px] py-3 border border-[var(--task-input-border)] rounded-[8px] bg-white text-bali-charcoal font-sans text-[15px]/[22px] transition-[border-color,background-color] duration-150 ease-in-out placeholder:text-charcoal-muted placeholder:opacity-100 focus-visible:border-primary focus-visible:bg-white focus-visible:outline-[3px] focus-visible:outline-primary focus-visible:outline-offset-[3px] aria-[invalid=true]:border-[#7F1D1D]',
    ];

    $inputClass = $variants[$variant] ?? $variants['account'];
    $targetId = $attributes->get('id');
@endphp

@if($variant === 'auth')
    <div class="relative flex items-center w-full max-w-full box-border">
        @if($icon)
            <i data-lucide="{{ $icon }}" class="absolute left-[13px] top-1/2 -translate-y-1/2 text-charcoal-muted text-[13px] pointer-events-none z-[1]" aria-hidden="true"></i>
        @endif
        <input {{ $attributes->class($inputClass) }}>
        @if($passwordToggle && $targetId)
            <x-password-visibility :target="$targetId" />
        @endif
    </div>
@else
    <input {{ $attributes->class($inputClass) }}>
@endif
