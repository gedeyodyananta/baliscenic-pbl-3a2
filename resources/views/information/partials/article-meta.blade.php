@php
    $isContact = $variant === 'contact';
    $category = $article->localizedCategory();
@endphp
<div class="{{ $isContact ? 'contact-explore-story__meta' : 'information-article-labels' }}">
    @if($highlighted ?? false)
        <span class="information-priority-badge">{{ __('app.info_important_badge') }}</span>
    @endif
    @if($category !== '')
        <span @unless($isContact) class="info-status-pill" @endunless>{{ $category }}</span>
    @endif
    @if($isContact)
        @include('information.partials.article-date')
    @elseif($variant === 'listing')
        @include('information.partials.article-date', ['dateClass' => 'information-article-mobile-date'])
    @endif
</div>
