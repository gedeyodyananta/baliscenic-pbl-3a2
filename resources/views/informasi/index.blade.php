@extends('layouts.app')
@section('title', __('app.info_title') . ' — Bali Scenic')
@section('meta_description', __('app.info_subtitle'))

@section('content')
@php $locale = app()->getLocale(); @endphp

{{-- Hero --}}
<section style="background:var(--bs-primary);color:white;padding:72px 24px 56px;text-align:center;">
    <div style="max-width:720px;margin:0 auto;">
        <span style="font-size:11px;font-weight:700;letter-spacing:0.22em;text-transform:uppercase;
                     color:rgba(255,255,255,0.7);display:block;margin-bottom:12px;">
            {{ __('app.info_tip_label') }}
        </span>
        <h1 style="font-size:clamp(28px,5vw,42px);font-weight:700;margin-bottom:12px;color:white;font-family:var(--font-serif);letter-spacing:-0.02em;">
            {{ __('app.info_title') }}
        </h1>
        <p style="font-size:16px;color:rgba(255,255,255,0.85);line-height:1.7;">
            {{ __('app.info_subtitle') }}
        </p>
    </div>
</section>

{{-- Daftar artikel --}}
<section style="padding:64px 24px;background:var(--bs-bg-page);">
    <div style="max-width:900px;margin:0 auto;">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:24px;">
            @foreach($articles as $article)
            <article style="background:white;border-radius:16px;border:1px solid var(--bs-outline);
                            overflow:hidden;transition:box-shadow 0.3s,transform 0.3s;"
                     onmouseenter="this.style.boxShadow='0 8px 28px rgba(23,69,47,0.1)';this.style.transform='translateY(-2px)'"
                     onmouseleave="this.style.boxShadow='';this.style.transform=''">

                {{-- Cover placeholder --}}
                <div style="height:160px;background:linear-gradient(135deg,var(--bs-primary),#2d6e4e);
                            display:flex;align-items:center;justify-content:center;">
                    <i class="fa-solid fa-newspaper" style="font-size:40px;color:rgba(255,255,255,0.4);"></i>
                </div>

                <div style="padding:20px;">
                    <span style="font-size:10px;font-weight:700;letter-spacing:0.15em;text-transform:uppercase;
                                 color:var(--bs-primary);display:block;margin-bottom:8px;">
                        {{ $article['kategori'][$locale] }}
                    </span>
                    <h2 style="font-size:16px;font-weight:700;color:var(--bs-charcoal);margin-bottom:8px;
                                line-height:1.4;font-family:var(--font-sans);">
                        {{ $article['judul'][$locale] }}
                    </h2>
                    <p style="font-size:13px;color:var(--bs-charcoal-muted);line-height:1.6;margin-bottom:16px;">
                        {{ $article['ringkasan'][$locale] }}
                    </p>
                    <div style="display:flex;align-items:center;justify-content:space-between;
                                padding-top:12px;border-top:1px solid var(--bs-outline);">
                        <span style="font-size:11px;color:var(--bs-charcoal-muted);">
                            <i class="fa-regular fa-calendar" style="margin-right:4px;"></i>
                            {{ $article['tanggal'] }}
                        </span>
                        <a href="{{ route('informasi.show', $article['slug']) }}"
                           style="font-size:12px;font-weight:700;color:var(--bs-primary);text-decoration:none;">
                            {{ __('app.info_read_more') }}
                        </a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>

@endsection
