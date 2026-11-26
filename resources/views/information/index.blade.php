@extends('layouts.app')

@section('title', __('app.info_title') . ' | Bali Scenic')
@section('body_class', 'page-informations')
@section('meta_description', __('app.info_hero_desc'))
@section('page_intro_title', __('app.nav_information'))

@section('og_title', __('app.info_title') . ' | Bali Scenic')
@section('og_description', __('app.info_hero_desc'))
@section('canonical', url('/information'))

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
                        <span class="info-status-pill info-status-pill--inactive">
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
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:10px;">{{ __('app.info_step_1_title') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_step_1_desc') }}</p>
            </article>

            <article class="info-card">
                <div class="info-step-number">02</div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:10px;">{{ __('app.info_step_2_title') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_step_2_desc') }}</p>
            </article>

            <article class="info-card">
                <div class="info-step-number">03</div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:10px;">{{ __('app.info_step_3_title') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_step_3_desc') }}</p>
            </article>

            <article class="info-card">
                <div class="info-step-number">04</div>
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:10px;">{{ __('app.info_step_4_title') }}</h3>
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

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <article class="info-card">
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_1_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_1_p') }}</p>
            </article>

            <article class="info-card">
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_2_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_2_p') }}</p>
            </article>

            <article class="info-card">
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_3_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_3_p') }}</p>
            </article>

            <article class="info-card">
                <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_etiquette_4_h') }}</h3>
                <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0;">{{ __('app.info_etiquette_4_p') }}</p>
            </article>
        </div>
    </div>
</section>

{{-- FAQ --}}
<section style="padding:72px 0;background:var(--color-surface-low);">
    <div class="container-page">
        <div style="max-width:720px;margin:0 auto 40px;">
            <p style="font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:var(--color-gold-dark);margin-bottom:12px;">{{ __('app.info_faq_tag') }}</p>
            <h2 class="t-headline-lg" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.info_faq_title') }}</h2>
            <p class="t-body-md" style="color:var(--color-charcoal-muted);margin:0;">
                {{ __('app.info_faq_desc') }}
            </p>
        </div>

        <div>
            <details class="info-faq" open>
                <summary>
                    {{ __('app.info_faq_1_q') }}
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </summary>
                <p>{{ __('app.info_faq_1_a') }}</p>
            </details>

            <details class="info-faq">
                <summary>
                    {{ __('app.info_faq_2_q') }}
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </summary>
                <p>{{ __('app.info_faq_2_a') }}</p>
            </details>

            <details class="info-faq">
                <summary>
                    {{ __('app.info_faq_3_q') }}
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </summary>
                <p>{{ __('app.info_faq_3_a') }}</p>
            </details>
        </div>
    </div>
</section>

{{-- Articles --}}
@if($articles->count() > 0)
<section style="padding:72px 0;background:var(--color-surface);">
    <div class="container-page">
        <p style="font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:var(--color-gold-dark);margin-bottom:12px;">{{ __('app.info_tip_label') }}</p>
        <h2 class="t-headline-lg" style="color:var(--color-primary);margin-bottom:40px;">{{ __('app.info_title') }}</h2>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach($articles as $article)
                <article class="info-card" style="display:flex;flex-direction:column;">
                    @if($article->cover_image)
                        <img src="{{ Storage::url($article->cover_image) }}"
                             alt="{{ $article->localizedTitle() }}"
                             style="width:100%;height:180px;object-fit:cover;border-radius:8px;margin-bottom:16px;">
                    @endif
                    <span class="info-status-pill" style="margin-bottom:12px;align-self:flex-start;">{{ $article->localizedCategory() }}</span>
                    <h3 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ $article->localizedTitle() }}</h3>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;flex:1;">{{ $article->localizedExcerpt() }}</p>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid rgba(48,48,48,0.08);">
                        <span class="t-body-sm" style="color:var(--color-charcoal-muted);">{{ $article->published_at->format('d F Y') }}</span>
                        <a href="{{ route('information.show', $article->slug) }}" style="font-size:13px;font-weight:700;color:var(--color-primary);text-decoration:none;">{{ __('app.info_read_more') }} &rarr;</a>
                    </div>
                </article>
            @endforeach
        </div>

        @if($articles->hasPages())
            <div style="margin-top:40px;display:flex;justify-content:center;">
                {{ $articles->links() }}
            </div>
        @endif
    </div>
</section>
@endif

@endsection
