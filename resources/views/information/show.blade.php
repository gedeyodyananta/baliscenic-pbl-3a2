@extends('layouts.app')

@php
    $locale     = app()->getLocale();
    $pageTitle  = $article->localizedTitle() . ' | Bali Scenic';
    $pageDesc   = $article->localizedExcerpt() ?: '';
    $canonical  = url('/information/' . $article->slug);
@endphp

@section('title', $pageTitle)
@section('body_class', 'page-informations')
@section('meta_description', $pageDesc)
@section('og_title', $pageTitle)
@section('og_description', $pageDesc)
@section('canonical', $canonical)
@if($article->cover_image)
    @section('og_image', Storage::url($article->cover_image))
@endif

@section('content')

<section style="padding:64px 0;background:var(--color-surface);">
    <div class="container-page">
        <div style="max-width:760px;margin:0 auto;">

            {{-- Back --}}
            <a href="{{ route('information.index') }}"
               style="display:inline-flex;align-items:center;gap:6px;font-size:13px;
                      color:var(--color-primary);text-decoration:none;margin-bottom:28px;font-weight:600;">
                <i class="fa-solid fa-arrow-left" style="font-size:11px;"></i> {{ __('app.back') }}
            </a>

            {{-- Cover image --}}
            @if($article->cover_image)
                <img src="{{ Storage::url($article->cover_image) }}"
                     alt="{{ $article->localizedTitle() }}"
                     style="width:100%;max-height:380px;object-fit:cover;border-radius:12px;margin-bottom:32px;">
            @endif

            {{-- Category eyebrow --}}
            <div class="information-article-labels" style="margin-bottom:10px;">
                @if($article->is_important)
                    <span class="information-priority-badge">{{ __('app.info_important_badge') }}</span>
                @endif
                <span class="t-eyebrow" style="color:var(--color-gold-dark);">
                    {{ $article->localizedCategory() }}
                </span>
            </div>

            {{-- Title --}}
            <h1 style="font-family:var(--font-serif);font-size:clamp(22px,4vw,34px);font-weight:700;
                       color:var(--color-charcoal);line-height:1.3;margin-bottom:12px;">
                {{ $article->localizedTitle() }}
            </h1>

            {{-- Date --}}
            <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:32px;">
                <i class="fa-regular fa-calendar" style="margin-right:5px;"></i>
                {{ $article->published_at->locale(app()->getLocale())->translatedFormat('d F Y') }}
            </p>

            <hr style="border:none;border-top:1px solid rgba(48,48,48,0.1);margin-bottom:32px;">

            {{-- Article body (sanitized) --}}
            <div style="font-size:15px;line-height:1.8;color:var(--color-charcoal);">
                {!! \App\Support\HtmlSanitizer::clean($article->localizedContent()) !!}
            </div>

            <hr style="border:none;border-top:1px solid rgba(48,48,48,0.1);margin:40px 0 24px;">

            <a href="{{ route('information.index') }}"
               style="display:inline-flex;align-items:center;gap:6px;padding:10px 22px;
                      background:var(--color-primary);color:white;border-radius:var(--radius-pill);
                      font-size:12px;font-weight:700;text-decoration:none;letter-spacing:0.06em;">
                <i class="fa-solid fa-arrow-left" style="font-size:11px;"></i> {{ __('app.back') }}
            </a>

        </div>
    </div>
</section>

@endsection
