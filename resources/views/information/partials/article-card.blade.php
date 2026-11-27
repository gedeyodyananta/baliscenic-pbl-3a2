<article class="info-card information-article-card {{ ($featured ?? false) ? 'information-article-card--feature' : '' }} {{ ($compact ?? false) ? 'information-article-card--compact' : '' }} {{ $article->cover_image ? 'has-cover' : '' }}">
    @if($article->cover_image)
        <img class="information-cover-image"
             src="{{ Storage::url($article->cover_image) }}"
             alt="{{ $article->localizedTitle() }}"
             width="1200"
             height="675"
             @if($priorityImage ?? false) fetchpriority="high" @else loading="lazy" @endif>
    @endif

    <div class="information-article-body">
        <div class="information-article-labels">
            @if($highlighted)
                <span class="information-priority-badge">{{ __('app.info_important_badge') }}</span>
            @endif
            @if($article->localizedCategory())
                <span class="info-status-pill">{{ $article->localizedCategory() }}</span>
            @endif
        </div>

        <h3 class="information-article-title">{{ $article->localizedTitle() }}</h3>

        @if($article->localizedExcerpt())
            <p class="information-article-excerpt">{{ $article->localizedExcerpt() }}</p>
        @endif

        <div class="information-article-meta">
            <time datetime="{{ $article->published_at->toDateString() }}">
                {{ $article->published_at->locale(app()->getLocale())->translatedFormat('d F Y') }}
            </time>
            <a href="{{ route('information.show', $article->slug) }}">
                {{ __('app.info_read_more') }}
                <span class="sr-only">: {{ $article->localizedTitle() }}</span>
            </a>
        </div>
    </div>
</article>
