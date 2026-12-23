@props(['target', 'label' => null])

@php
    $ariaLabel = $label ?? match ($target) {
        'current_password' => __('app.password_toggle_current_label'),
        'password_confirmation' => __('app.password_toggle_confirmation_label'),
        default => __('app.password_toggle_label'),
    };
@endphp

<button type="button" {{ $attributes->class(['auth-pw-toggle absolute right-px top-1/2 -translate-y-1/2 bg-transparent border-0 cursor-pointer text-charcoal-muted text-[13px] w-[44px] h-[44px] p-0 flex items-center justify-center transition-colors duration-200 z-[1] leading-none hover:text-primary']) }} data-password-visibility
        aria-controls="{{ $target }}" aria-pressed="false"
        aria-label="{{ $ariaLabel }}">
    <span data-password-icon="masked" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/>
        </svg>
    </span>
    <span data-password-icon="visible" hidden aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 3 18 18M10.5 6.1 12 6c6.4 0 10 6 10 6a15 15 0 0 1-2.6 3.1M6.3 7.9A16 16 0 0 0 2 12s3.6 6 10 6c1.7 0 3.2-.4 4.5-1.1"/>
        </svg>
    </span>
</button>
