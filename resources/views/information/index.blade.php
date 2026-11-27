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
    <img class="information-hero-image"
         src="{{ asset('images/home-hero-coastal-landscape.webp') }}"
         alt=""
         width="2048"
         height="1536"
         fetchpriority="high"
         decoding="async">
    <div class="container-page information-hero-container">
        <div class="information-hero-content">
            <h1>{{ __('app.info_page_heading') }}</h1>
            <p>{{ __('app.info_page_intro') }}</p>
        </div>
    </div>
</header>

@if($importantArticles->isNotEmpty())
    <section class="information-section information-priority-section" aria-labelledby="important-information-title">
        <div class="container-page">
            <div class="information-section-heading">
                <p class="information-eyebrow">{{ __('app.info_important_tag') }}</p>
                <h2 id="important-information-title">{{ __('app.info_important_title') }}</h2>
            </div>

            <div class="information-practical-grid">
                @foreach($importantArticles as $article)
                    @include('information.partials.article-card', [
                        'article' => $article,
                        'highlighted' => true,
                        'priorityImage' => false,
                    ])
                @endforeach
            </div>
        </div>
    </section>
@endif

<section class="information-section information-guidance-section" aria-labelledby="visitor-guidance-title">
    <div class="container-page">
        <div class="information-section-heading">
            <p class="information-eyebrow">{{ __('app.info_etiquette_tag') }}</p>
            <h2 id="visitor-guidance-title">{{ __('app.info_etiquette_title') }}</h2>
            <p class="information-section-intro">{{ __('app.info_etiquette_desc') }}</p>
        </div>

        <div class="information-guidance-grid">
            @foreach(range(1, 4) as $step)
                <article class="information-guidance-card">
                    <h3>{{ __('app.info_etiquette_' . $step . '_h') }}</h3>
                    <p>{{ __('app.info_etiquette_' . $step . '_p') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

@if($articles->isNotEmpty())
    <section class="information-section" aria-labelledby="visitor-articles-title">
        <div class="container-page">
            <div class="information-section-heading">
                <p class="information-eyebrow">{{ __('app.info_articles_tag') }}</p>
                <h2 id="visitor-articles-title">{{ __('app.info_articles_title') }}</h2>
            </div>

            <div class="information-feature-layout {{ $articles->count() === 1 ? 'information-feature-layout--single' : '' }}">
                @include('information.partials.article-card', [
                    'article' => $articles->first(),
                    'highlighted' => false,
                    'featured' => true,
                    'priorityImage' => false,
                ])

                @if($articles->count() > 1)
                    <div class="information-article-list">
                        @foreach($articles->getCollection()->skip(1) as $article)
                            @include('information.partials.article-card', [
                                'article' => $article,
                                'highlighted' => false,
                                'compact' => true,
                            ])
                        @endforeach
                    </div>
                @endif
            </div>

            @if($articles->hasPages())
                <nav class="information-pagination" aria-label="{{ __('app.info_articles_tag') }}">
                    {{ $articles->links() }}
                </nav>
            @endif
        </div>
    </section>
@elseif($importantArticles->isEmpty())
    <section class="information-section">
        <div class="container-page">
            <div class="information-empty-state">
                <h2>{{ __('app.info_empty_title') }}</h2>
                <p>{{ __('app.info_empty_description') }}</p>
                <a href="{{ route('destinations.index') }}">{{ __('app.info_empty_action') }}</a>
            </div>
        </div>
    </section>
@endif
@endsection
