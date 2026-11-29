@extends('layouts.app')

@section('title', __('app.about_title') . ' | Bali Scenic')
@section('meta_description', __('app.about_page_description'))
@section('body_class', 'page-about')
@section('main_class', 'main-about')
@section('page_intro_title', __('app.nav_about'))

@section('styles')
    <link rel="preload" as="image" href="{{ asset('images/destinations/home.webp') }}" fetchpriority="high">
    <link rel="stylesheet" href="{{ asset('css/about.css') }}?v={{ filemtime(public_path('css/about.css')) }}">
@endsection

@section('content')
<article class="about-page">
    <section class="about-hero" aria-labelledby="about-title">
        <img class="about-hero__image" src="{{ asset('images/destinations/home.webp') }}"
             alt="Bali coast at sunset" width="1536" height="1024" fetchpriority="high" decoding="async">
        <div class="about-hero__shade" aria-hidden="true"></div>
        <div class="container-page about-hero__content">

            <h1 id="about-title">{{ __('app.about_hero_title') }}</h1>
            <p class="about-hero__intro">{{ __('app.about_page_description') }}</p>
            <a class="about-link about-link--light" href="{{ route('destinations.index') }}">
                {{ __('app.about_cta_btn') }}
            </a>
        </div>

    </section>

    <section class="about-purpose" aria-labelledby="about-purpose-title">
        <div class="container-page about-purpose__grid">
            <div class="about-purpose__copy">
                <p class="about-eyebrow">{{ __('app.about_mission_h') }}</p>
                <h2 id="about-purpose-title">{{ __('app.about_title') }}</h2>
                <p class="about-lead">{{ __('app.about_mission') }}</p>
                <div class="about-vision">
                    <h3>{{ __('app.about_vision_h') }}</h3>
                    <p>{{ __('app.about_vision') }}</p>
                </div>
            </div>
            <figure class="about-purpose__figure">
                <img src="{{ asset('images/destinations/jatiluwih.webp') }}" alt="{{ __('app.about_image_alt') }}"
                     width="1600" height="1065" loading="lazy" decoding="async">
                <figcaption>{{ __('app.about_image_caption') }} · {{ __('app.about_image_location') }}</figcaption>
            </figure>
        </div>
    </section>

    <section class="about-perspective" aria-labelledby="about-perspective-title">
        <div class="container-page about-perspective__grid">
            <div class="about-perspective__copy">
                <p class="about-eyebrow about-eyebrow--light">{{ __('app.about_perspective_eyebrow') }}</p>
                <h2 id="about-perspective-title">{{ __('app.about_perspective_title') }}</h2>
                <p class="about-perspective__lead">{{ __('app.about_perspective_lead') }}</p>
                <p class="about-perspective__body">{{ __('app.about_perspective_body') }}</p>
            </div>
            <figure class="about-perspective__figure">
                <img src="{{ asset('images/destinations/sekumpul.webp') }}" alt="{{ __('app.about_enclave_1_name') }}"
                     width="1000" height="667" loading="lazy" decoding="async">
                <figcaption>{{ __('app.about_enclave_1_name') }} · {{ __('app.about_enclave_1_region') }}</figcaption>
            </figure>
        </div>
    </section>

    <section class="about-destinations" aria-labelledby="about-destinations-title">
        <div class="container-page">
            <div class="about-destinations__heading">
                <div>
                    <p class="about-eyebrow">{{ __('app.about_enclaves_tag') }}</p>
                    <h2 id="about-destinations-title">{{ __('app.about_enclaves_title') }}</h2>
                </div>
                <a class="about-link" href="{{ route('destinations.index') }}">
                    {{ __('app.about_view_all_sanctuaries') }}
                </a>
            </div>
            <p class="about-destinations__intro">{{ __('app.about_enclaves_desc') }}</p>
            <div class="about-destinations__grid">
                @foreach ([1 => 'sekumpul.webp', 2 => 'jatiluwih.webp', 3 => 'batur.webp'] as $number => $image)
                    <article class="about-destination">
                        <img src="{{ asset('images/destinations/' . $image) }}"
                             alt="{{ __('app.about_enclave_' . $number . '_name') }}" loading="lazy" decoding="async">
                        <div class="about-destination__copy">
                            <p class="about-destination__region">{{ __('app.about_enclave_' . $number . '_region') }}</p>
                            <h3>{{ __('app.about_enclave_' . $number . '_name') }}</h3>
                            <p>{{ __('app.about_enclave_' . $number . '_desc') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="about-closing" aria-labelledby="about-closing-title">
        <img class="about-closing__image" src="{{ asset('images/destinations/bedugul-danau-beratan.webp') }}"
             alt="" width="4624" height="3468" loading="lazy" decoding="async">
        <div class="about-closing__shade" aria-hidden="true"></div>
        <div class="container-page about-closing__inner">
            <p class="about-eyebrow about-eyebrow--light">{{ __('app.about_title') }}</p>
            <h2 id="about-closing-title">{{ __('app.about_cta_h') }}</h2>
            <p>{{ __('app.about_cta_p') }}</p>
            <a class="about-link about-link--light" href="{{ route('destinations.index') }}">
                {{ __('app.about_cta_btn') }}
            </a>
        </div>
    </section>
</article>
@endsection
