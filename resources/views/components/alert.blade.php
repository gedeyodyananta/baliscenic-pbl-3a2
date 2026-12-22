@props([
    'variant' => 'error',
])

@php
    $variants = [
        'error' => 'flex items-start gap-2 px-4 py-3 rounded-[10px] font-sans text-[13px] leading-[1.5] bg-[#fef2f2] text-[#b91c1c] border border-[#fecaca] [&_ul]:m-0 [&_ul]:pl-[18px]',
        'success' => 'flex items-start gap-2 px-4 py-3 rounded-[10px] font-sans text-[13px] leading-[1.5] bg-[#f0fdf4] text-[#166534] border border-[#bbf7d0]',
        'auth-error' => 'flex items-start gap-2 px-[14px] py-[11px] mb-4 rounded-[10px] font-sans text-[13px] leading-[1.5] bg-[#fef2f2] text-[#b91c1c] border border-[#fecaca] [&_ul]:m-0 [&_ul]:pl-[14px] [&_ul]:list-disc',
        'contact-error' => 'mb-6 px-[18px] py-4 border border-[#7F1D1D] bg-[#FFF4F1] text-[#7F1D1D] text-[14px] leading-[1.6] [&_p]:m-0 [&_p+p]:mt-[10px] [&_ul]:mt-[10px] [&_ul]:mb-0 [&_ul]:pl-5 [&_a]:text-inherit [&_a]:font-bold [&_a]:underline-offset-[3px]',
        'booking-reason' => 'px-[18px] py-4 mb-6 border border-[#a4473e] rounded-[9px] bg-[#fff7f5] text-[#5d201b] [&_strong]:block [&_strong]:mb-[5px] [&_strong]:text-[14px] [&_p]:m-0 [&_p]:text-[14px] [&_p]:leading-[1.55] [&_p]:wrap-anywhere',
        'review-unavailable' => 'px-5 py-[18px] border-l-[3px] border-primary bg-surface-low text-[#303030] font-sans text-[14px] leading-[1.7]',
    ];

    $classes = $variants[$variant] ?? $variants['error'];
@endphp

<div {{ $attributes->class($classes) }}>
    {{ $slot }}
</div>
