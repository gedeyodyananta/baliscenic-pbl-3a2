@extends('layouts.app')
@section('title', __('app.about_title') . ' — Bali Scenic')
@section('meta_description', __('app.about_subtitle'))

@section('content')
@php $locale = app()->getLocale(); @endphp

{{-- Hero --}}
<section style="background:var(--bs-primary);color:white;padding:72px 24px 56px;text-align:center;">
    <div style="max-width:720px;margin:0 auto;">
        <span style="font-size:11px;font-weight:700;letter-spacing:0.22em;text-transform:uppercase;
                     color:rgba(255,255,255,0.7);display:block;margin-bottom:12px;">
            {{ strtoupper(__('app.nav_about')) }}
        </span>
        <h1 style="font-size:clamp(28px,5vw,42px);font-weight:700;margin-bottom:12px;color:white;font-family:var(--font-serif);letter-spacing:-0.02em;">
            {{ __('app.about_title') }}
        </h1>
        <p style="font-size:16px;color:rgba(255,255,255,0.85);line-height:1.7;">
            {{ __('app.about_subtitle') }}
        </p>
    </div>
</section>

{{-- Misi & Visi --}}
<section style="padding:64px 24px;background:var(--bs-bg-page);">
    <div style="max-width:900px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:32px;">
        <div style="background:white;padding:32px;border-radius:16px;border:1px solid var(--bs-outline);">
            <div style="width:48px;height:48px;background:rgba(23,69,47,0.1);border-radius:12px;
                        display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
                <i class="fa-solid fa-bullseye" style="color:var(--bs-primary);font-size:20px;"></i>
            </div>
            <h2 style="font-size:18px;font-weight:700;color:var(--bs-primary);margin-bottom:10px;font-family:var(--font-serif);">
                {{ __('app.about_mission_h') }}
            </h2>
            <p style="font-size:14px;color:var(--bs-charcoal-muted);line-height:1.7;">
                {{ __('app.about_mission') }}
            </p>
        </div>
        <div style="background:white;padding:32px;border-radius:16px;border:1px solid var(--bs-outline);">
            <div style="width:48px;height:48px;background:rgba(23,69,47,0.1);border-radius:12px;
                        display:flex;align-items:center;justify-content:center;margin-bottom:16px;">
                <i class="fa-solid fa-eye" style="color:var(--bs-primary);font-size:20px;"></i>
            </div>
            <h2 style="font-size:18px;font-weight:700;color:var(--bs-primary);margin-bottom:10px;font-family:var(--font-serif);">
                {{ __('app.about_vision_h') }}
            </h2>
            <p style="font-size:14px;color:var(--bs-charcoal-muted);line-height:1.7;">
                {{ __('app.about_vision') }}
            </p>
        </div>
    </div>
</section>

{{-- Mengapa Bali Scenic --}}
<section style="padding:48px 24px;background:var(--bs-surface-ivory);border-top:1px solid var(--bs-outline);border-bottom:1px solid var(--bs-outline);">
    <div style="max-width:900px;margin:0 auto;">
        <h2 style="text-align:center;font-size:22px;font-weight:600;color:var(--bs-on-surface);margin-bottom:32px;font-family:var(--font-serif);letter-spacing:-0.01em;">
            {{ __('app.about_why_h') }}
        </h2>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:20px;">
            @foreach([
                ['icon'=>'fa-mobile-screen-button','h'=>__('app.about_why_1_h'),'p'=>__('app.about_why_1')],
                ['icon'=>'fa-location-dot',        'h'=>__('app.about_why_2_h'),'p'=>__('app.about_why_2')],
                ['icon'=>'fa-shield-halved',        'h'=>__('app.about_why_3_h'),'p'=>__('app.about_why_3')],
                ['icon'=>'fa-star',                 'h'=>__('app.about_why_4_h'),'p'=>__('app.about_why_4')],
            ] as $item)
            <div style="display:flex;gap:16px;padding:20px;background:white;border-radius:12px;border:1px solid var(--bs-outline);">
                <div style="width:40px;height:40px;border-radius:10px;background:rgba(23,69,47,0.08);
                            display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fa-solid {{ $item['icon'] }}" style="color:var(--bs-primary);font-size:16px;"></i>
                </div>
                <div>
                    <h3 style="font-size:14px;font-weight:700;color:var(--bs-charcoal);margin-bottom:4px;font-family:var(--font-sans);">
                        {{ $item['h'] }}
                    </h3>
                    <p style="font-size:13px;color:var(--bs-charcoal-muted);line-height:1.6;">{{ $item['p'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Tim Pengembang --}}
<section style="padding:64px 24px;background:var(--bs-bg-page);">
    <div style="max-width:800px;margin:0 auto;">
        <h2 style="text-align:center;font-size:22px;font-weight:800;color:var(--bs-charcoal);margin-bottom:8px;font-family:var(--font-sans);">
            {{ __('app.about_team_h') }}
        </h2>
        <p style="text-align:center;font-size:13px;color:var(--bs-charcoal-muted);margin-bottom:32px;">
            Mahasiswa Sarjana Terapan Teknologi Rekayasa Perangkat Lunak — Politeknik Negeri Bali, Kelas 3A TRPL
        </p>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:16px;">
            @foreach($team as $member)
            <div style="background:white;padding:20px 24px;border-radius:12px;border:1px solid var(--bs-outline);
                        display:flex;align-items:center;gap:14px;">
                <div style="width:44px;height:44px;border-radius:50%;background:var(--bs-primary);
                            display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="color:white;font-size:16px;font-weight:700;">
                        {{ strtoupper(substr($member['nama'], 0, 1)) }}
                    </span>
                </div>
                <div>
                    <p style="font-size:13px;font-weight:700;color:var(--bs-charcoal);margin:0 0 2px;font-family:var(--font-sans);">
                        {{ $member['nama'] }}
                    </p>
                    <p style="font-size:11px;color:var(--bs-charcoal-muted);margin:0 0 2px;">{{ $member['nim'] }}</p>
                    <p style="font-size:11px;color:var(--bs-primary);font-weight:600;margin:0;">{{ $member['role'] }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section style="padding:56px 24px;background:var(--bs-primary);text-align:center;">
    <h2 style="font-size:24px;font-weight:800;color:white;margin-bottom:8px;font-family:var(--font-sans);">
        {{ __('app.about_cta_h') }}
    </h2>
    <p style="font-size:14px;color:rgba(255,255,255,0.8);margin-bottom:24px;">
        {{ __('app.about_cta_p') }}
    </p>
    <a href="{{ route('destinasi.index') }}"
       style="display:inline-flex;align-items:center;gap:8px;padding:12px 28px;
              background:var(--bs-accent-gold);color:white;border-radius:999px;
              font-size:12px;font-weight:700;letter-spacing:0.08em;text-decoration:none;
              text-transform:uppercase;transition:opacity 0.2s;">
        <i class="fa-solid fa-map-location-dot"></i> {{ __('app.about_cta_btn') }}
    </a>
</section>

@endsection
