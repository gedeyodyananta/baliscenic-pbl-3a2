@props([
    'title',
    'backHref' => null,
])

@php
    $resolvedBackHref = $backHref ?? (url()->previous() === url()->current() ? route('home') : url()->previous());
@endphp

<article class="legal-article">
    <div class="container-page">
        <header class="legal-article__header">
            <x-back-link :href="$resolvedBackHref" class="editorial-back">{{ __('app.back') }}</x-back-link>
            <h1>{{ $title }}</h1>
        </header>
        {{ $slot }}
    </div>
</article>
