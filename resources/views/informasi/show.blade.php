@extends('layouts.app')
@section('title', $article['judul'][app()->getLocale()] . ' — Bali Scenic')

@section('content')
@php $locale = app()->getLocale(); @endphp

<section style="padding:64px 24px;background:var(--bs-bg-page);">
    <div style="max-width:720px;margin:0 auto;">

        {{-- Back --}}
        <a href="{{ route('informasi.index') }}"
           style="display:inline-flex;align-items:center;gap:6px;font-size:13px;
                  color:var(--bs-primary);text-decoration:none;margin-bottom:28px;font-weight:600;">
            <i class="fa-solid fa-arrow-left" style="font-size:11px;"></i> {{ __('app.back') }}
        </a>

        {{-- Header artikel --}}
        <span style="font-size:10px;font-weight:700;letter-spacing:0.15em;text-transform:uppercase;
                     color:var(--bs-primary);display:block;margin-bottom:10px;">
            {{ $article['kategori'][$locale] }}
        </span>
        <h1 style="font-size:clamp(22px,4vw,34px);font-weight:800;color:var(--bs-charcoal);
                   line-height:1.3;margin-bottom:12px;font-family:var(--font-sans);">
            {{ $article['judul'][$locale] }}
        </h1>
        <p style="font-size:13px;color:var(--bs-charcoal-muted);margin-bottom:32px;">
            <i class="fa-regular fa-calendar" style="margin-right:5px;"></i>
            {{ $article['tanggal'] }}
        </p>

        <hr style="border:none;border-top:1px solid var(--bs-outline);margin-bottom:32px;">

        {{-- Isi --}}
        <div style="font-size:15px;line-height:1.8;color:var(--bs-charcoal);">
            {!! $article['isi'][$locale] !!}
        </div>

        <hr style="border:none;border-top:1px solid var(--bs-outline);margin:40px 0 24px;">

        <a href="{{ route('informasi.index') }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:10px 22px;
                  background:var(--bs-primary);color:white;border-radius:999px;
                  font-size:12px;font-weight:700;text-decoration:none;letter-spacing:0.06em;">
            <i class="fa-solid fa-arrow-left" style="font-size:11px;"></i> {{ __('app.back') }}
        </a>
    </div>
</section>

@endsection
