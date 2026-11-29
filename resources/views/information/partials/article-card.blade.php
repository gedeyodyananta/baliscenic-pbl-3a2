@php
    $readingWords = str_word_count(strip_tags(html_entity_decode($article->localizedContent() ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $readingMinutes = max(1, (int) ceil($readingWords / 200));

@endphp
<article class="information-article-card {{ ($featured ?? false) ? 'information-article-card--feature' : '' }} {{ ($compact ?? false) ? 'information-article-card--compact' : '' }} has-cover">
    @include('information.partials.article-cover', [
        'article' => $article,
        'imageClass' => 'information-cover-image',
        'priorityImage' => $priorityImage ?? false,
    ])

    <div class="information-article-body">
        <div class="information-article-labels">
            @if($highlighted)
                <span class="information-priority-badge">{{ __('app.info_important_badge') }}</span>
            @endif
            @if($article->localizedCategory())
                <span class="info-status-pill">{{ $article->localizedCategory() }}</span>
            @endif
        </div>

        <h3 class="information-article-title">
            <a href="{{ route('information.show', $article->slug) }}">{{ $article->localizedTitle() }}</a>
        </h3>

        @if($article->localizedExcerpt())
            <p class="information-article-excerpt">{{ $article->localizedExcerpt() }}</p>
        @endif

        <footer class="information-article-footer">
            <div class="information-article-meta">
                <div class="information-article-meta__details">
                    <time datetime="{{ $article->published_at->toDateString() }}">
                        {{ $article->published_at->locale(app()->getLocale())->translatedFormat('d F Y') }}
                    </time>
                    <span>{{ __('app.info_read_time', ['minutes' => $readingMinutes]) }}</span>
                </div>
            </div>
            <a class="information-article-cta"
               href="{{ route('information.show', $article->slug) }}"
               aria-label="{{ __('app.info_read_story') }}: {{ $article->localizedTitle() }}">
                {{ __('app.info_read_story') }}
                <span aria-hidden="true">↗</span>
            </a>
        </footer>
    </div>
</article>
