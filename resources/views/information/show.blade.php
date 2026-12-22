@extends('layouts.app')

@php
    $pageTitle  = $article->localizedTitle() . ' | Bali Scenic';
    $pageDesc   = $article->localizedExcerpt() ?: '';
    $canonical  = url('/information/' . $article->slug);
@endphp

@section('title', $pageTitle)
@section('tab_title', $article->localizedTitle())
@section('body_class', 'page-informations page-information-detail bg-bali-soft-ivory text-bali-charcoal')
@section('main_class', '!pt-0')
@section('meta_description', $pageDesc)
@section('og_title', $pageTitle)
@section('og_description', $pageDesc)
@section('canonical', $canonical)
@if($article->cover_image && Storage::disk('public')->exists($article->cover_image))
    @section('og_image', Storage::disk('public')->url($article->cover_image))
@endif

@section('content')
<article class="journal-reading">
    <div class="container-page">
        <div class="journal-reading__masthead">
            <x-back-link :href="$backUrl" class="editorial-back">{{ __('app.back') }}</x-back-link>
            <header class="journal-reading__heading">
                @include('information.partials.article-meta', ['variant' => 'detail'])
                <h1 class="public-hero-title">{{ $article->localizedTitle() }}</h1>
                @include('information.partials.article-date', ['dateClass' => 'journal-reading__date'])
                @if($article->localizedExcerpt())
                    <p class="journal-reading__intro">{{ $article->localizedExcerpt() }}</p>
                @endif
            </header>
            <div class="journal-reading__figure">
                @include('information.partials.article-cover', [
                    'article' => $article,
                    'imageClass' => 'journal-reading__cover',
                    'priorityImage' => true,
                ])
            </div>
        </div>
        <div class="journal-reading__entry">
            @if($journal['intro'] !== '')
                <div class="editorial-lead editorial-prose">{!! $journal['intro'] !!}</div>
            @endif
            @foreach($journal['sections'] as $section)
                <x-editorial-section>
                    <x-slot:heading>{!! $section['heading'] !!}</x-slot:heading>
                    {!! $section['content'] !!}
                </x-editorial-section>
            @endforeach
        </div>
    </div>
</article>
@endsection
