@php
    $readingWords = str_word_count(strip_tags(html_entity_decode($article->localizedContent() ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    $readingMinutes = max(1, (int) ceil($readingWords / 200));
    $isFeatured = $featured ?? false;
    $isFeaturedGrid = ($gridContext ?? 'articles') === 'featured';

    $spanCls = $isFeatured
        ? ($isFeaturedGrid
            ? 'col-span-full information-article-card--feature'
            : 'col-span-8 max-[900px]:col-span-full information-article-card--feature')
        : ($isFeaturedGrid
            ? 'col-span-6 max-[900px]:col-span-1 max-[640px]:col-span-full'
            : 'col-span-4 max-[900px]:col-span-3 max-[640px]:col-span-full');

    $cardCls = $isFeatured
        ? 'information-article-card grid grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)] items-stretch min-h-[360px] max-[900px]:min-h-[320px] max-[640px]:flex max-[640px]:flex-col max-[640px]:min-h-0 border-0 bg-transparent overflow-hidden self-start min-w-0 ' . $spanCls
        : 'information-article-card flex min-w-0 flex-col overflow-hidden border-0 border-t border-[#d8d4ca] bg-transparent self-start ' . $spanCls;

    $imgCls = $isFeatured
        ? 'block w-full h-full min-h-[360px] max-[900px]:min-h-[320px] max-[640px]:h-auto max-[640px]:min-h-0 max-[640px]:aspect-[16/9] object-cover bg-bali-warm-ivory'
        : 'block w-full aspect-[16/10] object-cover bg-bali-warm-ivory';

    $bodyCls = $isFeatured
        ? 'flex min-h-0 min-w-0 flex-col items-start justify-center p-[clamp(26px,4vw,54px)] max-[640px]:p-[22px]'
        : 'flex min-h-0 flex-col items-start pt-[25px] pb-[22px] max-[720px]:px-[22px]';
@endphp
<article class="{{ $cardCls }} has-cover">
    @include('information.partials.article-cover', [
        'article' => $article,
        'imageClass' => $imgCls,
        'priorityImage' => $priorityImage ?? false,
    ])

    <div class="{{ $bodyCls }}">
        @include('information.partials.article-meta', ['variant' => 'listing'])

        <h3 class="information-article-title">
            <a href="{{ route('information.show', $article->slug) }}" class="text-inherit no-underline hover:text-bali-forest focus-visible:outline-3 focus-visible:outline-bali-forest focus-visible:outline-offset-4">{{ $article->localizedTitle() }}</a>
        </h3>

        @if($article->localizedExcerpt())
            <p class="information-article-excerpt mt-[10px] mb-0 text-on-surface-variant public-body">{{ $article->localizedExcerpt() }}</p>
        @endif

        <footer class="information-article-footer flex w-full flex-wrap items-center justify-between gap-[4px_16px] mt-[18px] pt-3 border-t border-[#d8d4ca] bg-transparent">
            <div class="grid gap-[3px] text-on-surface-variant font-sans text-[13px]/[1.5] font-medium">
                @include('information.partials.article-date')
                <span>{{ __('app.info_read_time', ['minutes' => $readingMinutes]) }}</span>
            </div>
            <a class="information-article-cta"
               href="{{ route('information.show', $article->slug) }}"
               aria-label="{{ __('app.info_read_story') }}: {{ $article->localizedTitle() }}">
                <span class="information-article-cta__label">{{ __('app.info_read_story') }}</span>
                <span aria-hidden="true" class="text-[16px] leading-none">→</span>
            </a>
        </footer>
    </div>
</article>
