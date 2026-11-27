@extends('layouts.app')

@section('title', __('app.info_title') . ' | Bali Scenic')
@section('body_class', 'page-informations')
@section('meta_description', __('app.info_page_intro'))
@section('page_intro_title', __('app.nav_information'))

@section('og_title', __('app.info_title') . ' | Bali Scenic')
@section('og_description', __('app.info_page_intro'))
@section('canonical', url('/information'))

@section('content')
<header class="information-hero">
    <div class="container-page">
        <h1>{{ __('app.info_page_heading') }}</h1>
        <p>{{ __('app.info_page_intro') }}</p>
    </div>
</header>

@if($articles->total() === 0 && $importantArticles->isEmpty())
    <section class="information-section">
        <div class="container-page">
            <div class="information-empty-state">
                <h2>{{ __('app.info_empty_title') }}</h2>
                <p>{{ __('app.info_empty_description') }}</p>
                <a href="{{ route('destinations.index') }}">{{ __('app.info_empty_action') }}</a>
            </div>
        </div>
    </section>
@else
    @if($importantArticles->isNotEmpty())
        <section class="information-section information-priority-section" aria-labelledby="important-information-title">
            <div class="container-page">
                <div class="information-section-heading">
                    <p class="information-eyebrow">{{ __('app.info_important_tag') }}</p>
                    <h2 id="important-information-title">{{ __('app.info_important_title') }}</h2>
                </div>

                <div class="information-news-grid">
                    @foreach($importantArticles as $article)
                        @include('information.partials.article-card', [
                            'article' => $article,
                            'highlighted' => true,
                            'featured' => $loop->first,
                            'priorityImage' => $loop->first,
                        ])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($articles->isNotEmpty())
        <section class="information-section" aria-labelledby="visitor-articles-title">
            <div class="container-page">
                <div class="information-section-heading">
                    <p class="information-eyebrow">{{ __('app.info_articles_tag') }}</p>
                    <h2 id="visitor-articles-title">{{ __('app.info_articles_title') }}</h2>
                </div>

                <div class="information-news-grid">
                    @foreach($articles as $article)
                        @include('information.partials.article-card', [
                            'article' => $article,
                            'highlighted' => false,
                            'featured' => $importantArticles->isEmpty() && $loop->first,
                            'priorityImage' => $importantArticles->isEmpty() && $loop->first,
                        ])
                    @endforeach
                </div>

                @if($articles->hasPages())
                    <nav class="information-pagination" aria-label="{{ __('app.info_articles_tag') }}">
                        {{ $articles->links() }}
                    </nav>
                @endif
            </div>
        </section>
    @endif
@endif
@endsection
