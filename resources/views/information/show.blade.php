@extends('layouts.app')

@php
    $locale     = app()->getLocale();
    $pageTitle  = $article->localizedTitle() . ' | Bali Scenic';
    $pageDesc   = $article->localizedExcerpt() ?: '';
    $canonical  = url('/information/' . $article->slug);
@endphp

@section('title', $pageTitle)
@section('tab_title', $article->localizedTitle())
@section('body_class', 'page-informations page-information-detail')
@section('meta_description', $pageDesc)
@section('og_title', $pageTitle)
@section('og_description', $pageDesc)
@section('canonical', $canonical)
@if($article->cover_image)
    @section('og_image', Storage::url($article->cover_image))
@endif

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/information.css') }}?v={{ filemtime(public_path('css/information.css')) }}">
@endsection

@section('content')
<article class="journal-reading">
    <div class="container-page">
        <a class="journal-reading__back" href="{{ route('information.index') }}">
            <span aria-hidden="true">←</span> {{ __('app.back') }}
        </a>

        @include('information.partials.article-cover', [
            'article' => $article,
            'imageClass' => 'journal-reading__cover',
            'priorityImage' => true,
        ])

        <header class="journal-reading__header">
            <div class="information-article-labels">
                @if($article->is_important)
                    <span class="information-priority-badge">{{ __('app.info_important_badge') }}</span>
                @endif
                @if($article->localizedCategory())
                    <span class="info-status-pill">{{ $article->localizedCategory() }}</span>
                @endif
            </div>
            <h1>{{ $article->localizedTitle() }}</h1>
            @if($article->localizedExcerpt())
                <p class="journal-reading__dek">{{ $article->localizedExcerpt() }}</p>
            @endif
            <time class="journal-reading__date" datetime="{{ $article->published_at->toDateString() }}">
                {{ $article->published_at->locale($locale)->translatedFormat('d F Y') }}
            </time>
        </header>

        <hr class="journal-reading__rule">

        <div class="journal-reading__body">
            {!! \App\Support\HtmlSanitizer::clean($article->localizedContent()) !!}
        </div>

        <footer class="journal-reading__footer">
            <a class="journal-reading__back" href="{{ route('information.index') }}">
                <span aria-hidden="true">←</span> {{ __('app.back') }}
            </a>
        </footer>
    </div>
</article>
@endsection
