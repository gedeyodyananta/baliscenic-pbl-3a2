@extends('layouts.app')

@section('title', __('app.info_title') . ' | Bali Scenic')
@section('body_class', 'page-informations')
@section('meta_description', __('app.info_page_intro'))
@section('page_intro_title', __('app.nav_information'))

@section('og_title', __('app.info_title') . ' | Bali Scenic')
@section('og_description', __('app.info_page_intro'))
@section('canonical', url('/information'))

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/information.css') }}?v={{ filemtime(public_path('css/information.css')) }}">
@endsection

@section('content')
<header class="journal-hero">
    <div class="journal-hero__image-wrap" aria-hidden="true">
        <img class="journal-hero__image"
             src="{{ asset('images/home-hero-coastal-landscape.webp') }}"
             alt="" width="2048" height="1536" fetchpriority="high" decoding="async">
    </div>
    <div class="container-page journal-hero__content">
        <p class="journal-eyebrow">{{ __('app.info_articles_tag') }}</p>
        <h1>{{ __('app.info_page_heading') }}</h1>
        <p class="journal-hero__intro">{{ __('app.info_page_intro') }}</p>
        <a class="journal-hero__link" href="#journal-stories">{{ __('app.info_articles_title') }} <span aria-hidden="true">↓</span></a>
    </div>
    <p class="journal-hero__folio" aria-hidden="true">{{ __('app.info_journal_folio') }}</p>
</header>

@if($importantArticles->isNotEmpty())
    <section class="journal-section journal-featured" @if($articles->isEmpty()) id="journal-stories" @endif aria-labelledby="important-information-title">
        <div class="container-page">
            <div class="journal-section-heading">
                <p class="journal-eyebrow">{{ __('app.info_important_tag') }}</p>
                <h2 id="important-information-title">{{ __('app.info_important_title') }}</h2>
            </div>

            <div class="journal-featured__grid">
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
    <section class="journal-section" id="journal-stories" aria-labelledby="visitor-articles-title">
        <div class="container-page">
            <div class="journal-section-heading journal-section-heading--split">
                <div>
                    <p class="journal-eyebrow">{{ __('app.info_articles_tag') }}</p>
                    <h2 id="visitor-articles-title">{{ __('app.info_articles_title') }}</h2>
                </div>
                <p>{{ __('app.info_page_intro') }}</p>
            </div>

            <div class="journal-article-grid">
                @foreach($articles as $article)
                    @include('information.partials.article-card', [
                        'article' => $article,
                        'highlighted' => false,
                        'featured' => $loop->first,
                        'priorityImage' => $loop->first,
                    ])
                @endforeach
            </div>

            @if($articles->hasPages())
                <nav class="journal-pagination" aria-label="{{ __('app.info_articles_tag') }}">
                    {{ $articles->links() }}
                </nav>
            @endif
        </div>
    </section>
@elseif($importantArticles->isEmpty())
    <section class="journal-section" id="journal-stories">
        <div class="container-page">
            <div class="journal-empty-state">
                <h2>{{ __('app.info_empty_title') }}</h2>
                <p>{{ __('app.info_empty_description') }}</p>
                <a href="{{ route('destinations.index') }}">{{ __('app.info_empty_action') }}</a>
            </div>
        </div>
    </section>
@endif

<section class="journal-section journal-guidance" aria-labelledby="visitor-guidance-title">
    <div class="container-page">
        <div class="journal-section-heading">
            <p class="journal-eyebrow">{{ __('app.info_etiquette_tag') }}</p>
            <h2 id="visitor-guidance-title">{{ __('app.info_etiquette_title') }}</h2>
            <p class="journal-section-intro">{{ __('app.info_etiquette_desc') }}</p>
        </div>

        <div class="journal-guidance__grid">
            @foreach(range(1, 4) as $step)
                <article class="journal-guidance-card">
                    <span class="journal-guidance-card__number">{{ str_pad((string) $step, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>{{ __('app.info_etiquette_' . $step . '_h') }}</h3>
                    <p>{{ __('app.info_etiquette_' . $step . '_p') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="journal-faq" aria-labelledby="journal-faq-title">
    <div class="container-page journal-faq__inner">
        <div class="journal-section-heading">
            <p class="journal-eyebrow">{{ __('app.info_faq_tag') }}</p>
            <h2 id="journal-faq-title">{{ __('app.info_faq_title') }}</h2>
            <p class="journal-section-intro">{{ __('app.info_faq_desc') }}</p>
        </div>
        <div class="journal-faq__list">
            @foreach(range(1, 3) as $item)
                <details class="journal-faq__item">
                    <summary>{{ __('app.info_faq_' . $item . '_q') }}<span aria-hidden="true"></span></summary>
                    <p>{{ __('app.info_faq_' . $item . '_a') }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endsection
