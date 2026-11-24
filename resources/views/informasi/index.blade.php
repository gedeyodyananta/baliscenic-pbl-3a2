@extends('layouts.app')

@section('title', __('app.info_title') . ' | Bali Scenic')
@section('body_class', 'page-informations')
@section('meta_description', __('app.info_hero_desc'))
@section('page_intro_title', __('app.nav_information'))

@section('styles')
<link rel="stylesheet" href="{{ asset('css/blog.css') }}">
@endsection

@section('content')

{{-- Hero --}}
<section style="padding:48px 0 32px;">
    <div class="container-page">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-5" style="align-items:start;">
            <div class="lg:col-span-3">
                <h1 class="t-display-hero" style="color:var(--color-primary);margin:0 0 16px;font-size:clamp(36px,5vw,52px);line-height:1.1;">
                    {{ __('app.info_hero_title') }}
                </h1>
                <p class="t-body-lg" style="color:var(--color-charcoal-muted);max-width:720px;margin:0;">
                    {{ __('app.info_hero_desc') }}
                </p>
            </div>

            <div class="lg:col-span-2" style="display:grid;gap:16px;">
                <article class="info-status-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                        <p class="t-eyebrow" style="color:var(--color-gold-dark);margin:0;">{{ __('app.info_gate_status') }}</p>
                        <span class="info-status-pill">
                            <span style="width:8px;height:8px;border-radius:50%;background:var(--color-primary);"></span>
                            {{ __('app.info_gate_active') }}
                        </span>
                    </div>
                </article>

                <article class="info-status-card" style="display:grid;gap:12px;">
                    <div style="background:var(--color-surface-low);border-radius:12px;padding:16px;">
                        <p class="t-eyebrow" style="color:var(--color-gold-dark);margin-bottom:6px;">{{ __('app.info_operating_hours') }}</p>
                        <p style="font-family:var(--font-serif);font-size:20px;font-weight:700;color:var(--color-primary);margin:0;">08:00 – 17:00 WITA</p>
                    </div>
                    <div style="background:var(--color-surface-low);border-radius:12px;padding:16px;">
                        <p class="t-eyebrow" style="color:var(--color-gold-dark);margin-bottom:6px;">{{ __('app.info_booking_fee') }}</p>
                        <p style="font-family:var(--font-serif);font-size:20px;font-weight:700;color:var(--color-primary);margin:0;">{{ __('app.info_booking_fee_value') }}</p>
                    </div>
                </article>
            </div>
        </div>
    </div>
</section>

{{-- Workflow --}}
<section style="padding:72px 0;background:var(--color-surface-low);">
    <div class="container-page">
        <div style="display:flex;align-items:end;justify-content:space-between;gap:24px;flex-wrap:wrap;margin-bottom:12px;">
            <div>
                <p style="font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:var(--color-gold-dark);margin-bottom:12px;">{{ __('app.info_workflow_tag') }}</p>
                <h2 class="t-headline-lg" style="color:var(--color-primary);margin:0;">{{ __('app.info_workflow_title') }}</h2>
            </div>
            <p class="t-body-sm" style="color:var(--color-charcoal-muted);max-width:320px;margin:0;text-align:right;">
                {{ __('app.info_workflow_desc') }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4" style="margin-top:32px;">
            <article class="info-card">
                <div class="info-step-number">01</div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin:0;">{{ __('app.info_step_1_title') }}</h3>
                    <i class="fa-solid fa-globe" style="color:var(--color-gold-dark);" aria-hidden="true"></i>
                </div>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_step_1_desc') }}</p>
            </article>

            <article class="info-card">
                <div class="info-step-number">02</div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin:0;">{{ __('app.info_step_2_title') }}</h3>
                    <i class="fa-regular fa-calendar" style="color:var(--color-gold-dark);" aria-hidden="true"></i>
                </div>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_step_2_desc') }}</p>
            </article>

            <article class="info-card">
                <div class="info-step-number">03</div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin:0;">{{ __('app.info_step_3_title') }}</h3>
                    <i class="fa-regular fa-credit-card" style="color:var(--color-gold-dark);" aria-hidden="true"></i>
                </div>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_step_3_desc') }}</p>
            </article>

            <article class="info-card">
                <div class="info-step-number">04</div>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin:0;">{{ __('app.info_step_4_title') }}</h3>
                    <i class="fa-solid fa-qrcode" style="color:var(--color-gold-dark);" aria-hidden="true"></i>
                </div>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_step_4_desc') }}</p>
            </article>
        </div>
    </div>
</section>

{{-- Etiquette --}}
<section style="padding:72px 0;background:var(--color-surface);">
    <div class="container-page">
        <p style="font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:var(--color-gold-dark);margin-bottom:12px;">{{ __('app.info_etiquette_tag') }}</p>
        <h2 class="t-headline-lg" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_title') }}</h2>
        <p class="t-body-md" style="color:var(--color-charcoal-muted);margin-bottom:32px;">
            {{ __('app.info_etiquette_desc') }}
        </p>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
            <article class="info-card">
                <div class="info-icon-box"><i class="fa-solid fa-person-hiking" aria-hidden="true"></i></div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_1_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_1_p') }}</p>
            </article>

            <article class="info-card">
                <div class="info-icon-box"><i class="fa-solid fa-sun" aria-hidden="true"></i></div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_2_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_2_p') }}</p>
            </article>

            <article class="info-card">
                <div class="info-icon-box"><i class="fa-solid fa-recycle" aria-hidden="true"></i></div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_3_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_3_p') }}</p>
            </article>

            <article class="info-card">
                <div class="info-icon-box"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_4_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_4_p') }}</p>
            </article>
        </div>
    </div>
</section>

{{-- FAQ --}}
<section style="padding:72px 0;background:var(--color-surface-low);">
    <div class="container-page">
        <p style="font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:var(--color-gold-dark);margin-bottom:12px;">{{ __('app.info_faq_tag') }}</p>
        <h2 class="t-headline-lg" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_faq_title') }}</h2>
        <p class="t-body-md" style="color:var(--color-charcoal-muted);margin-bottom:32px;">
            {{ __('app.info_faq_desc') }}
        </p>

        <div style="max-width:900px;margin:0 auto;">
            <details class="info-faq" open>
                <summary>
                    {{ __('app.info_faq_1_q') }}
                    <i class="fa-solid fa-chevron-down" style="color:var(--color-gold-dark);font-size:12px;" aria-hidden="true"></i>
                </summary>
                <p>{{ __('app.info_faq_1_a') }}</p>
            </details>

            <details class="info-faq">
                <summary>
                    {{ __('app.info_faq_2_q') }}
                    <i class="fa-solid fa-chevron-down" style="color:var(--color-gold-dark);font-size:12px;" aria-hidden="true"></i>
                </summary>
                <p>{{ __('app.info_faq_2_a') }}</p>
            </details>

            <details class="info-faq">
                <summary>
                    {{ __('app.info_faq_3_q') }}
                    <i class="fa-solid fa-chevron-down" style="color:var(--color-gold-dark);font-size:12px;" aria-hidden="true"></i>
                </summary>
                <p>{{ __('app.info_faq_3_a') }}</p>
            </details>
        </div>
    </div>
</section>

{{-- Articles --}}
@if(count($articles) > 0)
<section style="padding:72px 0;background:var(--color-surface);">
    <div class="container-page">
        <p style="font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:var(--color-gold-dark);margin-bottom:12px;">{{ __('app.info_tip_label') }}</p>
        <h2 class="t-headline-lg" style="color:var(--color-primary);margin-bottom:40px;">{{ __('app.info_title') }}</h2>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @php $locale = app()->getLocale(); @endphp
            @foreach($articles as $article)
                <article class="info-card" style="display:flex;flex-direction:column;">
                    <span class="info-status-pill" style="margin-bottom:12px;align-self:flex-start;">{{ $article['kategori'][$locale] }}</span>
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ $article['judul'][$locale] }}</h3>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;flex:1;">{{ $article['ringkasan'][$locale] }}</p>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid rgba(48,48,48,0.08);">
                        <span class="t-body-sm" style="color:var(--color-charcoal-muted);">{{ $article['tanggal'] }}</span>
                        <a href="{{ route('informasi.show', $article['slug']) }}" style="font-size:13px;font-weight:700;color:var(--color-primary);text-decoration:none;">{{ __('app.info_read_more') }} &rarr;</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
