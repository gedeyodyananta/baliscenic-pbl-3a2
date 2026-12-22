@props([
    'variant' => 'account',
    'for' => null,
    'label' => null,
    'required' => false,
    'optional' => null,
    'hint' => null,
    'hintId' => null,
    'error' => null,
    'errorId' => null,
    'errorRole' => null,
    'wide' => false,
])

@php
    $wrappers = [
        'account' => 'flex flex-col gap-[6px]',
        'auth' => 'flex flex-col gap-[5px]',
        'booking' => 'flex flex-col gap-2 mb-[19px] last:mb-0 min-w-0',
        'contact' => 'min-w-0' . ($wide ? ' col-span-full' : ''),
    ];

    $labels = [
        'account' => 'font-sans text-[14px]/[20px] font-semibold text-[#303030]',
        'auth' => 'font-sans text-[14px]/[20px] font-semibold text-on-surface',
        'booking' => 'font-sans text-[14px]/[20px] font-semibold text-bali-charcoal tracking-normal',
        'contact' => 'flex min-h-[24px] items-baseline gap-[6px] mb-2 text-bali-charcoal font-sans text-[14px]/[20px] font-semibold',
    ];

    $hints = [
        'account' => 'text-charcoal-muted font-sans text-[12px] leading-[1.5]',
        'auth' => 'mt-[5px] mb-0 text-charcoal-muted font-sans text-[13px]/[1.5] font-normal',
        'booking' => 'mt-[5px] mb-0 text-[#414943] font-sans text-[13px]/[1.5]',
        'contact' => 'mt-[5px] mb-0 text-on-surface-variant font-sans text-[13px]/[1.5]',
    ];

    $errors = [
        'account' => 'text-[12px] text-[#b91c1c] font-sans',
        'auth' => 'text-[12px] text-[#b91c1c] font-sans leading-[1.4]',
        'booking' => 'font-sans text-[13px] leading-[1.5] text-[#8b2424]',
        'contact' => 'mt-2 mb-0 text-[#7F1D1D] text-[13px] font-semibold leading-[1.5]',
    ];
@endphp

<div {{ $attributes->class($wrappers[$variant] ?? $wrappers['account']) }}>
    @if($label)
        <label @if($for)for="{{ $for }}" @endif class="{{ $labels[$variant] ?? $labels['account'] }}">
            @if($variant === 'contact')
                {{ $label }}
                @if($required)<span class="text-primary" aria-hidden="true">*</span>@endif
                @if($optional)<span class="text-on-surface-variant text-[12px] font-normal">{{ $optional }}</span>@endif
            @elseif($variant === 'booking')
                {{ $label }}
                @if($required)<span class="bk-required text-[#8b2424] ml-[2px]">*</span>@endif
                @if($optional)<span class="text-[#414943] font-normal">{{ $optional }}</span>@endif
            @else
                {{ $label }}
            @endif
        </label>
    @endif

    {{ $slot }}

    @if($hint)
        @if($variant === 'auth')
            <p class="{{ $hints[$variant] }}" @if($hintId) id="{{ $hintId }}" @endif>{{ $hint }}</p>
        @else
            <span class="{{ $hints[$variant] ?? $hints['account'] }}" @if($hintId) id="{{ $hintId }}" @endif>{{ $hint }}</span>
        @endif
    @endif

    @if($error)
        @if($variant === 'contact')
            <p class="{{ $errors['contact'] }}" @if($errorId) id="{{ $errorId }}" @endif @if($errorRole) role="{{ $errorRole }}" @endif>{{ $error }}</p>
        @else
            <span class="{{ $errors[$variant] ?? $errors['account'] }}" @if($errorId) id="{{ $errorId }}" @endif @if($errorRole) role="{{ $errorRole }}" @endif>{{ $error }}</span>
        @endif
    @endif

    @isset($after)
        {{ $after }}
    @endisset
</div>
