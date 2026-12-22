@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'inline-flex min-h-[44px] items-center gap-[5px] text-charcoal-muted font-sans text-[12px] font-semibold leading-[1.4] no-underline hover:text-primary', 'data-form-back' => '']) }}>
    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
    {{ $slot }}
</a>
