@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center font-sans text-center no-underline cursor-pointer touch-manipulation transition-[background-color,border-color,color,transform] duration-[180ms] ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none motion-reduce:transform-none disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'min-h-[48px] px-5 border border-[var(--task-primary)] rounded-[8px] bg-[var(--task-primary)] text-[var(--task-on-primary)] text-[14px] leading-[20px] font-bold tracking-normal shadow-none hover:border-primary-dark hover:bg-primary-dark hover:text-[#F0EBE3] active:border-[#001D12] active:bg-[#001D12]',
        'outline' => 'min-h-[44px] px-5 border border-primary rounded-full bg-transparent text-primary text-[14px] leading-[1.3] font-semibold tracking-normal shadow-none hover:bg-[rgba(23,69,47,0.06)] hover:text-primary active:bg-[rgba(23,69,47,0.12)]',
        'pill-outline' => 'gap-[6px] min-h-[44px] px-5 border border-primary rounded-full bg-transparent text-primary text-[14px] leading-[1.3] font-semibold whitespace-nowrap shadow-none hover:bg-[rgba(23,69,47,0.06)] hover:text-primary active:bg-[rgba(23,69,47,0.12)]',
        'pill-primary' => 'gap-[6px] min-h-[44px] px-5 border border-primary rounded-full bg-primary text-on-primary text-[14px] leading-[1.3] font-semibold whitespace-nowrap shadow-none hover:border-primary-dark hover:bg-primary-dark hover:text-on-primary active:bg-primary-dark active:text-on-primary',
        'cancel' => 'min-h-[44px] py-[10px] px-5 text-[14px] font-semibold leading-[1.4] text-on-surface-variant bg-transparent border border-outline-strong rounded-[8px] hover:border-outline hover:bg-black/[0.02] active:border-on-surface-variant active:bg-black/[0.05] active:scale-[0.985] focus-visible:outline-[3px] focus-visible:outline-primary focus-visible:outline-offset-2',
        'cancel-inverse' => 'min-h-[48px] py-3 px-6 text-[14px] font-semibold leading-[1.4] text-surface bg-transparent border border-white/30 rounded-[8px] hover:border-white/50 hover:bg-white/[0.05] active:border-white/60 active:bg-white/[0.1] active:scale-[0.985] focus-visible:outline-[3px] focus-visible:outline-surface focus-visible:outline-offset-[3px]',
        'auth' => 'w-full max-w-full box-border p-[13px] min-h-[48px] rounded-[8px] bg-[var(--task-primary)] text-[var(--task-on-primary)] text-[14px] leading-[20px] font-bold border-0 gap-2 mt-[6px] max-[639px]:mt-1 hover:bg-primary-dark active:bg-[#001d12]',
        'checkout' => 'w-full min-h-[52px] py-[13px] px-[18px] border border-surface rounded-[8px] bg-surface text-primary-dark text-[14px] leading-[20px] font-bold gap-[10px] hover:border-primary-dark hover:bg-surface-low hover:text-primary-dark active:border-primary-dark active:bg-[#e1ded8] active:text-primary-dark focus-visible:outline-[3px] focus-visible:outline-surface focus-visible:outline-offset-[3px] disabled:border-[#6e756f] disabled:bg-[#6e756f] disabled:text-white',
        'checkout-review' => 'w-auto max-[520px]:w-full min-w-[220px] min-h-[52px] py-[13px] px-5 border border-primary rounded-[8px] bg-primary text-white text-[14px] leading-[20px] font-bold gap-[10px] hover:border-primary-dark hover:bg-primary-dark active:bg-[#001f13] disabled:border-[#6e756f] disabled:bg-[#6e756f] disabled:text-white',
    ];

    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
