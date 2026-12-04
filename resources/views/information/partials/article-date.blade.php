@if($article->published_at)
    <time @isset($dateClass) class="{{ $dateClass }}" @endisset datetime="{{ $article->published_at->timezone(\App\Support\BaliTime::TIMEZONE)->toDateString() }}">
        {{ $article->published_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d F Y') }}
    </time>
@endif
