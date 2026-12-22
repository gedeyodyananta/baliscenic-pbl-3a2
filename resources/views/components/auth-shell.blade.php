@props([
    'backHref' => null,
    'backLabel' => null,
    'backForm' => false,
    'recovery' => false,
    'prominent' => true,
    'divider' => true,
    'title',
    'subtitle' => null,
])

@php
    $pageCls = $recovery
        ? 'min-h-dvh w-full flex flex-col items-center justify-center py-6 px-4 bg-surface relative box-border gap-4 [&_:focus-visible]:outline-primary'
        : 'min-h-dvh w-full flex flex-col items-center justify-center pt-16 px-4 pb-8 max-[639px]:py-4 [&_:focus-visible]:outline-primary';

    $cardCls = $recovery
        ? 'relative z-[1] bg-white/[0.97] w-full max-w-[420px] box-border pt-9 px-10 pb-8 flex flex-col flex-none border border-outline-strong rounded-[12px] shadow-none max-[639px]:rounded-none max-[639px]:p-[20px_20px_28px] max-[639px]:bg-white'
        : 'auth-surface relative rounded-[20px] pt-9 px-10 pb-8 w-full max-w-[420px] box-border flex flex-col max-[639px]:rounded-[12px] max-[639px]:pt-5 max-[639px]:px-5 max-[639px]:pb-7';

    $logoCls = $prominent
        ? 'auth-brand-logo block w-[min(15.5rem,76vw)] h-auto translate-y-5'
        : 'auth-brand-logo block w-[min(12rem,75vw)] h-auto';
@endphp

<div class="{{ $pageCls }}">
    <div class="auth-frame relative w-full max-w-[420px]">
        @if($backHref)
            <a href="{{ $backHref }}"
               class="auth-return fixed top-5 left-6 z-10 inline-flex items-center min-h-[44px] gap-1.5 font-sans text-[13px] font-semibold text-white/[0.88] no-underline tracking-[0.01em] transition-[color,gap] duration-200 hover:text-white hover:gap-2 max-[639px]:absolute max-[639px]:left-5 max-[639px]:text-primary max-[639px]:hover:text-primary-dark [&_i]:text-[11px]"
               @if($backForm) data-form-back @endif>
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                {{ $backLabel }}
            </a>
        @endif

        <div class="{{ $cardCls }}">
            <div class="{{ $prominent ? 'auth-brand auth-brand-prominent' : 'auth-brand' }} flex flex-col items-center leading-none mb-5 max-[639px]:mb-3.5">
                <x-brand-logo class="{{ $logoCls }}" width="128" height="60" />
            </div>

            @if($divider)
                <div class="h-px bg-[#E3E1DA] mb-[14px] sm:mb-[20px]"></div>
            @endif

            <div class="text-center mb-5">
                <h1 class="auth-heading font-serif text-[22px] sm:text-[24px] font-bold text-on-surface m-0 mb-1 tracking-[-0.015em] leading-[1.25]">{{ $title }}</h1>
                @if($subtitle)
                    <p class="font-sans text-[13px] text-charcoal-muted m-0 leading-[1.55]">{{ $subtitle }}</p>
                @endif
            </div>

            {{ $slot }}
        </div>
    </div>
</div>
