@props([
    'variant' => 'account',
    'title' => null,
    'description' => null,
    'icon' => null,
    'headingTag' => 'h2',
])

@php
    $variants = [
        'account' => 'pt-3 pb-1 text-left',
        'editorial' => 'max-w-[700px] p-12 max-[640px]:px-6 max-[640px]:py-[30px] bg-surface-low [&_h2]:m-0 [&_h2]:font-serif [&_h2]:text-[32px]/[1.2] [&_h2]:font-medium [&_p]:text-on-surface-variant [&_p]:leading-[1.7] [&_a]:inline-flex [&_a]:min-h-[44px] [&_a]:items-center [&_a]:text-primary [&_a]:font-bold [&_a:focus-visible]:outline-[3px] [&_a:focus-visible]:outline-primary [&_a:focus-visible]:outline-offset-4',
    ];

    $classes = $variants[$variant] ?? $variants['account'];
    $heading = in_array($headingTag, ['h2', 'h3', 'h4'], true) ? $headingTag : 'h2';
@endphp

<div {{ $attributes->class($classes) }}>
    @if($icon)
        <i data-lucide="{{ $icon }}" class="mb-3 text-primary text-[24px]" aria-hidden="true"></i>
    @endif

    @if($title)
        @if($variant === 'account')
            <{{ $heading }} class="m-0 text-primary font-serif text-[20px] font-semibold leading-[1.35]">{{ $title }}</{{ $heading }}>
        @else
            <{{ $heading }}>{{ $title }}</{{ $heading }}>
        @endif
    @endif

    @if($description)
        @if($variant === 'account')
            <p class="max-w-[48ch] mt-2 mb-[18px] text-charcoal-muted font-sans text-[14px] leading-[1.7]">{{ $description }}</p>
        @else
            <p>{{ $description }}</p>
        @endif
    @endif

    {{ $slot }}
</div>
