@if($article->published_at)
    <time @isset($dateClass) class="{{ $dateClass }}" @endisset datetime="{{ $article->published_at->toDateString() }}">
        {{ $article->published_at->locale(app()->getLocale())->translatedFormat('d F Y') }}
    </time>
@endif
