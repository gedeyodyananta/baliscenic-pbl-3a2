@extends('layouts.app')

@section('title', __('app.about_title') . ' | Bali Scenic')
@section('body_class', 'page-about')
@section('meta_description', __('app.about_hero_desc'))
@section('page_intro_title', __('app.nav_about'))

@section('styles')
<link rel="stylesheet" href="{{ asset('css/about.css') }}">
@endsection

@section('content')

{{-- Hero --}}
<section style="padding:48px 0 32px;">
    <div class="container-page">
        <h1 class="t-display-hero" style="color:var(--color-primary);margin:0 0 16px;max-width:760px;">
            {{ __('app.about_hero_title') }}
        </h1>
        <p class="t-body-lg" style="color:var(--color-charcoal-muted);max-width:760px;margin-bottom:40px;">
            {{ __('app.about_hero_desc') }}
        </p>

        <div class="about-stats grid grid-cols-1 md:grid-cols-3 gap-6" style="padding-top:8px;border-top:1px solid rgba(48,48,48,0.08);">
            <div>
                <p style="font-family:var(--font-serif);font-size:40px;font-weight:700;color:var(--color-primary);line-height:1;margin-bottom:6px;">100%</p>
                <p class="t-label-sm" style="color:var(--color-charcoal-muted);text-transform:none;letter-spacing:0.02em;">{{ __('app.about_stat_1_label') }}</p>
            </div>
            <div>
                <p style="font-family:var(--font-serif);font-size:40px;font-weight:700;color:var(--color-primary);line-height:1;margin-bottom:6px;">450</p>
                <p class="t-label-sm" style="color:var(--color-charcoal-muted);text-transform:none;letter-spacing:0.02em;">{{ __('app.about_stat_2_label') }}</p>
            </div>
            <div>
                <p style="font-family:var(--font-serif);font-size:40px;font-weight:700;color:var(--color-primary);line-height:1;margin-bottom:6px;">14</p>
                <p class="t-label-sm" style="color:var(--color-charcoal-muted);text-transform:none;letter-spacing:0.02em;">{{ __('app.about_stat_3_label') }}</p>
            </div>
        </div>
    </div>
</section>

{{-- Origin story --}}
<section style="padding:64px 0;background:var(--color-surface-low);">
    <div class="container-page">
        <p class="about-section-tag" style="margin-bottom:12px;">{{ __('app.about_origin_tag') }}</p>
        <h2 class="t-headline-lg" style="color:var(--color-primary);margin-bottom:40px;max-width:720px;">
            {{ __('app.about_origin_title') }}
        </h2>

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-2" style="align-items:start;">
            <div>
                <p class="t-body-md" style="color:var(--color-charcoal);margin-bottom:20px;">
                    {{ __('app.about_origin_p1') }}
                </p>
                <p class="t-body-md" style="color:var(--color-charcoal);margin-bottom:20px;">
                    {{ __('app.about_origin_p2') }}
                </p>
                <p class="t-body-md" style="color:var(--color-charcoal);margin-bottom:28px;">
                    {{ __('app.about_origin_p3') }}
                </p>

                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="display:flex;">
                        <span style="width:36px;height:36px;border-radius:50%;background:var(--color-primary);color:#ffffff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;border:2px solid #ffffff;">WM</span>
                        <span style="width:36px;height:36px;border-radius:50%;background:var(--color-plum);color:#ffffff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;border:2px solid #ffffff;margin-left:-10px;">KS</span>
                        <span style="width:36px;height:36px;border-radius:50%;background:var(--color-gold-dark);color:#ffffff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;border:2px solid #ffffff;margin-left:-10px;">DA</span>
                    </div>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">
                        {{ __('app.about_origin_banjars') }}
                    </p>
                </div>
            </div>

            <div class="about-sanctuary-image" style="border-radius:16px;height:420px;">
                <img src="{{ asset('images/jatiluwih.webp') }}" alt="{{ __('app.about_image_alt') }}" loading="lazy">
                <span class="about-pill-badge">{{ __('app.about_image_zone') }}</span>
                <div style="position:absolute;left:14px;bottom:14px;color:#ffffff;font-size:11px;font-weight:600;text-shadow:0 1px 6px rgba(0,0,0,0.45);line-height:1.4;">
                    {{ __('app.about_image_caption') }}<br>
                    {{ __('app.about_image_location') }}
                </div>
            </div>
            <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:12px 0 0;">
                {{ __('app.about_image_note') }}
            </p>
        </div>
    </div>
</section>

{{-- Guiding principles --}}
<section style="padding:80px 0;background:var(--color-surface);">
    <div class="container-page" style="text-align:center;">
        <p class="about-section-tag" style="margin-bottom:12px;">{{ __('app.about_principles_tag') }}</p>
        <h2 class="t-headline-lg" style="color:var(--color-primary);margin-bottom:12px;">
            {{ __('app.about_principles_title') }}
        </h2>
        <p class="t-body-md" style="color:var(--color-charcoal-muted);max-width:640px;margin:0 auto 48px;">
            {{ __('app.about_principles_desc') }}
        </p>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3" style="text-align:left;">
            <article class="about-card">
                <div class="about-principle-icon"><i class="fa-solid fa-seedling" aria-hidden="true"></i></div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:10px;">{{ __('app.about_principle_1_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;">
                    {{ __('app.about_principle_1_p') }}
                </p>
                <div style="display:grid;gap:8px;">
                    <span class="about-check"><i class="fa-solid fa-check" aria-hidden="true"></i>{{ __('app.about_principle_1_check1') }}</span>
                    <span class="about-check"><i class="fa-solid fa-check" aria-hidden="true"></i>{{ __('app.about_principle_1_check2') }}</span>
                </div>
            </article>

            <article class="about-card">
                <div class="about-principle-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:10px;">{{ __('app.about_principle_2_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;">
                    {{ __('app.about_principle_2_p') }}
                </p>
                <div style="display:grid;gap:8px;">
                    <span class="about-check"><i class="fa-solid fa-check" aria-hidden="true"></i>{{ __('app.about_principle_2_check1') }}</span>
                    <span class="about-check"><i class="fa-solid fa-check" aria-hidden="true"></i>{{ __('app.about_principle_2_check2') }}</span>
                </div>
            </article>

            <article class="about-card">
                <div class="about-principle-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:10px;">{{ __('app.about_principle_3_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;">
                    {{ __('app.about_principle_3_p') }}
                </p>
                <div style="display:grid;gap:8px;">
                    <span class="about-check"><i class="fa-solid fa-check" aria-hidden="true"></i>{{ __('app.about_principle_3_check1') }}</span>
                    <span class="about-check"><i class="fa-solid fa-check" aria-hidden="true"></i>{{ __('app.about_principle_3_check2') }}</span>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- Sanctuary enclaves --}}
<section style="padding:80px 0;background:var(--color-surface-low);">
    <div class="container-page">
        <div style="display:flex;align-items:end;justify-content:space-between;gap:24px;flex-wrap:wrap;margin-bottom:12px;">
            <div>
                <p class="about-section-tag" style="margin-bottom:12px;">{{ __('app.about_enclaves_tag') }}</p>
                <h2 class="t-headline-lg" style="color:var(--color-primary);margin:0;">{{ __('app.about_enclaves_title') }}</h2>
            </div>
            <a href="{{ route('destinasi.index') }}" style="font-size:13px;font-weight:700;color:var(--color-primary);text-decoration:none;">{{ __('app.about_view_all_sanctuaries') }} &rarr;</a>
        </div>
        <p class="t-body-md" style="color:var(--color-charcoal-muted);margin-bottom:40px;">
            {{ __('app.about_enclaves_desc') }}
        </p>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            <article class="about-sanctuary-card">
                <div class="about-sanctuary-image">
                    <img src="{{ asset('images/sekumpul.webp') }}" alt="{{ __('app.about_enclave_1_name') }}" loading="lazy">
                    <span class="about-region-tag">{{ __('app.about_enclave_1_region') }}</span>
                    <span class="about-pill-badge">{{ __('app.about_enclave_1_type') }}</span>
                </div>
                <div style="padding:22px;">
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.about_enclave_1_name') }}</h3>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;">
                        {{ __('app.about_enclave_1_desc') }}
                    </p>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid rgba(48,48,48,0.08);">
                        <span class="t-body-sm" style="color:var(--color-charcoal-muted);">{{ __('app.about_enclave_1_quota') }}</span>
                        <a href="{{ route('destinasi.index') }}" style="font-size:13px;font-weight:700;color:var(--color-primary);text-decoration:none;">{{ __('app.about_explore_link') }} &rarr;</a>
                    </div>
                </div>
            </article>

            <article class="about-sanctuary-card">
                <div class="about-sanctuary-image">
                    <img src="{{ asset('images/jatiluwih.webp') }}" alt="{{ __('app.about_enclave_2_name') }}" loading="lazy">
                    <span class="about-region-tag">{{ __('app.about_enclave_2_region') }}</span>
                    <span class="about-pill-badge">{{ __('app.about_enclave_2_type') }}</span>
                </div>
                <div style="padding:22px;">
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.about_enclave_2_name') }}</h3>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;">
                        {{ __('app.about_enclave_2_desc') }}
                    </p>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid rgba(48,48,48,0.08);">
                        <span class="t-body-sm" style="color:var(--color-charcoal-muted);">{{ __('app.about_enclave_2_quota') }}</span>
                        <a href="{{ route('destinasi.index') }}" style="font-size:13px;font-weight:700;color:var(--color-primary);text-decoration:none;">{{ __('app.about_explore_link') }} &rarr;</a>
                    </div>
                </div>
            </article>

            <article class="about-sanctuary-card">
                <div class="about-sanctuary-image">
                    <img src="{{ asset('images/batur.webp') }}" alt="{{ __('app.about_enclave_3_name') }}" loading="lazy">
                    <span class="about-region-tag">{{ __('app.about_enclave_3_region') }}</span>
                    <span class="about-pill-badge">{{ __('app.about_enclave_3_type') }}</span>
                </div>
                <div style="padding:22px;">
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.about_enclave_3_name') }}</h3>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;">
                        {{ __('app.about_enclave_3_desc') }}
                    </p>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid rgba(48,48,48,0.08);">
                        <span class="t-body-sm" style="color:var(--color-charcoal-muted);">{{ __('app.about_enclave_3_quota') }}</span>
                        <a href="{{ route('destinasi.index') }}" style="font-size:13px;font-weight:700;color:var(--color-primary);text-decoration:none;">{{ __('app.about_explore_link') }} &rarr;</a>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

@endsection
