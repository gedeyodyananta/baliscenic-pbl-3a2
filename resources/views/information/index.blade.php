@extends('layouts.app')

@section('title', __('app.info_title') . ' | Bali Scenic')
@section('body_class', 'page-informations bg-bali-soft-ivory text-bali-charcoal')
@section('main_class', '!pt-0')
@section('meta_description', __('app.info_page_intro'))

@section('og_title', __('app.info_title') . ' | Bali Scenic')
@section('og_description', __('app.info_page_intro'))
@section('canonical', url('/information'))

@php
    $eyebrowCls = 'm-0 mb-4 text-bali-forest font-sans text-[11px]/[1.4] font-bold tracking-[0.16em] uppercase';
    $h2Cls = 'm-0 text-bali-charcoal public-section-title';
@endphp

@section('content')
<header class="relative grid grid-cols-2 max-[720px]:grid-cols-1 min-h-[clamp(540px,68svh,760px)] max-[720px]:min-h-0 items-center overflow-hidden bg-bali-soft-ivory text-bali-charcoal">
    <div class="container-page relative z-[1] col-span-full pt-[154px] pb-[112px] max-[720px]:pt-24 max-[720px]:pb-5">
        <div class="information-hero-copy">
            <h1 class="max-w-[590px] m-0 text-bali-charcoal public-hero-title">{{ __('app.info_page_heading') }}</h1>
            <p class="max-w-[460px] mb-0 text-on-surface-variant max-[720px]:mt-4! public-hero-description">{{ __('app.info_page_intro') }}</p>
            <a class="inline-flex items-center gap-[14px] min-h-[48px] mt-7 max-[720px]:mt-3 text-bali-forest text-[13px] font-bold no-underline focus-visible:outline-3 focus-visible:outline-current focus-visible:outline-offset-4 [&>span]:text-[19px] [&>span]:transition-transform [&>span]:duration-200 [&>span]:ease-out hover:[&>span]:translate-y-[3px] motion-reduce:[&>span]:transition-none" href="#journal-stories">{{ __('app.info_articles_title') }} <span aria-hidden="true">↓</span></a>
        </div>
    </div>
    <div class="absolute inset-y-0 right-0 left-[49%] max-[720px]:static overflow-hidden after:content-[''] after:absolute after:inset-0 after:bg-[linear-gradient(90deg,#fbfbf9_0%,rgb(251_249_246/55%)_14%,transparent_42%),linear-gradient(0deg,rgb(24_38_29/22%),transparent_45%)] max-[720px]:after:hidden" aria-hidden="true">
        <img class="relative block w-full h-full max-[720px]:h-auto max-[720px]:aspect-[16/9] max-[720px]:max-h-[300px] object-cover object-[center_52%]"
             src="{{ asset('images/destinations/bali-mountain-mist.webp') }}"
             alt="" width="1920" height="1280" fetchpriority="high" decoding="async">
    </div>
</header>

@if($importantArticles->isNotEmpty())
    <section class="public-section pb-0" @if($articles->isEmpty()) id="journal-stories" @endif aria-labelledby="important-information-title">
        <div class="container-page">
            <div class="max-w-[760px] mb-9">
                <p class="{{ $eyebrowCls }}">{{ __('app.info_important_tag') }}</p>
                <h2 id="important-information-title" class="{{ $h2Cls }}">{{ __('app.info_important_title') }}</h2>
            </div>

            <div class="grid grid-cols-12 max-[900px]:grid-cols-2 max-[640px]:grid-cols-1 items-start gap-[clamp(24px,3vw,36px)_24px]">
                @foreach($importantArticles as $article)
                    @include('information.partials.article-card', [
                        'article' => $article,
                        'highlighted' => true,
                        'featured' => $loop->first,
                        'priorityImage' => $loop->first,
                        'gridContext' => 'featured',
                    ])
                @endforeach
            </div>
        </div>
    </section>
@endif

@if($articles->isNotEmpty())
    <section class="public-section" id="journal-stories" aria-labelledby="visitor-articles-title">
        <div class="container-page">
            <div class="flex max-[640px]:block items-end justify-between gap-8 mb-9">
                <div>
                    <h2 id="visitor-articles-title" class="{{ $h2Cls }}">{{ __('app.info_articles_title') }}</h2>
                </div>
            </div>

            <div class="journal-article-grid grid grid-cols-12 max-[900px]:grid-cols-6 max-[640px]:grid-cols-1 items-start gap-[clamp(24px,3vw,36px)_24px]">
                @foreach($articles as $article)
                    @include('information.partials.article-card', [
                        'article' => $article,
                        'highlighted' => false,
                        'featured' => $loop->first,
                        'priorityImage' => $loop->first,
                        'gridContext' => 'articles',
                    ])
                @endforeach
            </div>

            @if($articles->hasPages())
                <nav class="flex justify-center mt-10 [&_a:focus-visible]:outline-3 [&_a:focus-visible]:outline-bali-forest [&_a:focus-visible]:outline-offset-4" aria-label="{{ __('app.info_articles_title') }}">
                    {{ $articles->links() }}
                </nav>
            @endif
        </div>
    </section>
@elseif($importantArticles->isEmpty())
    <section class="public-section" id="journal-stories">
        <div class="container-page">
            <x-empty-state variant="editorial"
                           :title="__('app.info_empty_title')"
                           :description="__('app.info_empty_description')">
                <a href="{{ route('destinations.index') }}">{{ __('app.info_empty_action') }}</a>
            </x-empty-state>
        </div>
    </section>
@endif

<section class="public-section bg-bali-warm-ivory" aria-labelledby="visitor-guidance-title">
    <div class="container-page">
        <div class="max-w-[760px] mb-9">
            <p class="{{ $eyebrowCls }}">{{ __('app.info_etiquette_tag') }}</p>
            <h2 id="visitor-guidance-title" class="{{ $h2Cls }}">{{ __('app.info_etiquette_title') }}</h2>
            <p class="max-w-[590px] mt-4 mb-0 text-on-surface-variant public-body">{{ __('app.info_etiquette_desc') }}</p>
        </div>

        <div class="grid grid-cols-4 max-[900px]:grid-cols-2 max-[640px]:grid-cols-1 border-y border-[#d8d4ca]">
            @foreach(range(1, 4) as $step)
                <article class="py-6 px-[22px] pb-7 border-r border-[#d8d4ca] first:pl-0 last:border-r-0 max-[900px]:nth-[2]:border-r-0 max-[900px]:nth-[n+3]:border-t max-[900px]:nth-[n+3]:border-[#d8d4ca] max-[900px]:nth-[3]:pl-0 max-[640px]:py-[22px] max-[640px]:px-0 max-[640px]:border-r-0 [&+&]:max-[640px]:border-t [&+&]:max-[640px]:border-[#d8d4ca]">
                    <span class="text-bali-forest font-serif text-[20px]/none font-medium">{{ str_pad((string) $step, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-5 mb-[9px] max-[640px]:mt-[13px] text-bali-charcoal public-card-title">{{ __('app.info_etiquette_' . $step . '_h') }}</h3>
                    <p class="m-0 text-on-surface-variant public-body">{{ __('app.info_etiquette_' . $step . '_p') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="public-section" aria-labelledby="journal-faq-title">
    <div class="container-page grid grid-cols-[minmax(220px,0.8fr)_minmax(0,1.2fr)] max-[640px]:grid-cols-1 gap-[clamp(32px,7vw,100px)] max-[640px]:gap-7">
        <div class="m-0">
            <p class="{{ $eyebrowCls }}">{{ __('app.info_faq_tag') }}</p>
            <h2 id="journal-faq-title" class="m-0 text-bali-charcoal public-section-title">{{ __('app.info_faq_title') }}</h2>
            <p class="max-w-[590px] mt-4 mb-0 text-on-surface-variant public-body">{{ __('app.info_faq_desc') }}</p>
        </div>
        <div>
            @foreach(range(1, 3) as $item)
                <details class="journal-faq__item border-t border-[#d8d4ca] last:border-b last:border-[#d8d4ca]">
                    <summary class="flex min-h-[58px] items-center justify-between gap-5 text-bali-charcoal cursor-pointer font-sans text-[16px]/[1.5] max-[640px]:text-[15px] font-medium list-none focus-visible:outline-3 focus-visible:outline-bali-forest focus-visible:outline-offset-4">{{ __('app.info_faq_' . $item . '_q') }}<span aria-hidden="true"></span></summary>
                    <p class="max-w-[650px] m-0 pr-[38px] pb-5 text-on-surface-variant text-[14px]/[1.75]">{{ __('app.info_faq_' . $item . '_a') }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endsection
