@extends('layouts.app')
@section('title', $article['judul'][app()->getLocale()] . ' — Bali Scenic')
@section('body_class', 'page-informations')

@section('content')
@php $locale = app()->getLocale(); @endphp

<section style="padding:64px 0;background:var(--color-surface);">
    <div class="container-page">
        <div style="max-width:760px;margin:0 auto;">

            {{-- Back --}}
            <a href="{{ route('informasi.index') }}"
               style="display:inline-flex;align-items:center;gap:6px;font-size:13px;
                      color:var(--color-primary);text-decoration:none;margin-bottom:28px;font-weight:600;">
                <i class="fa-solid fa-arrow-left" style="font-size:11px;"></i> {{ __('app.back') }}
            </a>

            {{-- Category eyebrow --}}
            <span class="t-eyebrow" style="color:var(--color-gold-dark);display:block;margin-bottom:10px;">
                {{ $article['kategori'][$locale] }}
            </span>

            {{-- Title --}}
            <h1 style="font-family:var(--font-serif);font-size:clamp(22px,4vw,34px);font-weight:700;
                       color:var(--color-charcoal);line-height:1.3;margin-bottom:12px;">
                {{ $article['judul'][$locale] }}
            </h1>

            {{-- Date --}}
            <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:32px;">
                <i class="fa-regular fa-calendar" style="margin-right:5px;"></i>
                {{ $article['tanggal'] }}
            </p>

            <hr style="border:none;border-top:1px solid rgba(48,48,48,0.1);margin-bottom:32px;">

            {{-- Article body --}}
            <div style="font-size:15px;line-height:1.8;color:var(--color-charcoal);">
                {!! $article['isi'][$locale] !!}
            </div>

            <hr style="border:none;border-top:1px solid rgba(48,48,48,0.1);margin:40px 0 24px;">

            <a href="{{ route('informasi.index') }}"
               style="display:inline-flex;align-items:center;gap:6px;padding:10px 22px;
                      background:var(--color-primary);color:white;border-radius:var(--radius-pill);
                      font-size:12px;font-weight:700;text-decoration:none;letter-spacing:0.06em;">
                <i class="fa-solid fa-arrow-left" style="font-size:11px;"></i> {{ __('app.back') }}
            </a>

        </div>
    </div>
</section>

@endsection
