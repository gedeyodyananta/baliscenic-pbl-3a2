@props([
    'tag' => 'div',
    'title' => null,
    'titleId' => null,
    'compactMobile' => false,
    'headerClass' => 'mb-5 min-[561px]:mb-6',
])

@php
    $el = in_array($tag, ['div', 'section', 'article'], true) ? $tag : 'div';
    $classes = 'bg-[#F7F4ED] border border-[#E3E1DA] rounded-card p-[28px_32px] shadow-none '
        . ($compactMobile ? 'max-[760px]:p-3' : 'max-[560px]:p-5');
@endphp

<{{ $el }} {{ $attributes->class($classes) }}>
    @if($title)
        <div class="flex items-center justify-between pb-4 border-b border-[#E3E1DA] {{ $headerClass }}">
            <h2 @if($titleId)id="{{ $titleId }}" @endif class="font-serif text-[20px] font-bold text-primary m-0 tracking-[-0.01em]">{{ $title }}</h2>
        </div>
    @endif

    {{ $slot }}
</{{ $el }}>
