@extends('layouts.app')

@section('title', __('app.contact_title') . ' | Bali Scenic')
@section('body_class', 'page-contact')
@section('meta_description', __('app.contact_hero_desc'))
@section('page_intro_title', __('app.nav_contact'))

@section('styles')
<link rel="stylesheet" href="{{ asset('css/contact-new.css') }}">
@endsection

@section('content')

{{-- Hero banner --}}
<section style="background:var(--color-surface-low);padding:40px 0 32px;border-bottom:1px solid rgba(48,48,48,0.08);">
    <div class="container-page">
        <h1 class="t-display-hero" style="color:var(--color-primary);margin:0 0 12px;max-width:760px;font-size:clamp(36px,5vw,52px);line-height:1.1;">
            {{ __('app.contact_hero_title') }}
        </h1>
        <p class="t-body-lg" style="color:var(--color-charcoal-muted);max-width:760px;margin:0;">
            {{ __('app.contact_hero_desc') }}
        </p>
    </div>
</section>

{{-- Main content --}}
<section style="padding:56px 0 80px;background:var(--color-surface);">
    <div class="container-page">
        @if($errors->any())
            <div class="alert alert-error" style="margin-bottom:24px;">
                <ul style="margin:0;padding-left:18px;">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-5" style="align-items:start;">
            {{-- Left column --}}
            <div class="lg:col-span-2" style="display:grid;gap:20px;">
                <article class="contact-card">
                    <p class="t-eyebrow" style="color:var(--color-gold-dark);margin-bottom:6px;">{{ __('app.contact_hq_tag') }}</p>
                    <h2 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.contact_hq_title') }}</h2>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:14px;">
                        {{ __('app.contact_hq_address') }}
                    </p>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);display:flex;align-items:center;gap:8px;margin:0 0 20px;">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        {{ __('app.contact_hq_hours') }}
                    </p>

                    <div style="height:1px;background:rgba(48,48,48,0.08);margin:0 0 20px;"></div>

                    <p class="t-eyebrow" style="color:var(--color-gold-dark);margin-bottom:10px;">{{ __('app.contact_inquiry_desks') }}</p>

                    @php $officeEmail = 'baliscenic1@gmail.com'; @endphp
                    <a href="mailto:{{ $officeEmail }}"
                       style="display:flex;align-items:center;gap:10px;margin-bottom:16px;text-decoration:none;">
                        <i class="fa-regular fa-envelope" style="color:var(--color-primary);font-size:14px;width:16px;flex-shrink:0;" aria-hidden="true"></i>
                        <span class="t-body-sm" style="color:var(--color-primary);font-weight:600;">{{ $officeEmail }}</span>
                    </a>

                    <p class="t-eyebrow" style="color:var(--color-gold-dark);margin-bottom:10px;">{{ __('app.contact_phone_line') }}</p>

                    @php $officePhone = '+62 881 0811 11791'; @endphp
                    <a href="tel:{{ preg_replace('/\s+/', '', $officePhone) }}"
                       style="display:flex;align-items:center;gap:10px;margin-bottom:4px;text-decoration:none;">
                        <i class="fa-solid fa-phone" style="color:var(--color-primary);font-size:14px;width:16px;flex-shrink:0;" aria-hidden="true"></i>
                        <span class="t-body-sm" style="color:var(--color-primary);font-weight:600;">{{ $officePhone }}</span>
                    </a>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin:0 0 0 26px;">{{ __('app.contact_phone_hours') }}</p>
                </article>

                <article class="contact-card" style="background:var(--color-surface-low);">
                    <h2 class="t-headline-sm" style="color:var(--color-primary);margin-bottom:8px;">{{ __('app.contact_care_title') }}</h2>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:16px;">
                        {{ __('app.contact_care_desc') }}
                    </p>
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <a href="mailto:baliscenic1@gmail.com" class="t-body-sm" style="color:var(--color-primary);font-weight:600;text-decoration:none;display:flex;align-items:center;gap:8px;">
                            <i class="fa-regular fa-envelope" style="width:14px;flex-shrink:0;" aria-hidden="true"></i> baliscenic1@gmail.com
                        </a>
                        <a href="tel:+6288108111791" class="t-body-sm" style="color:var(--color-primary);font-weight:600;text-decoration:none;display:flex;align-items:center;gap:8px;">
                            <i class="fa-solid fa-phone" style="width:14px;flex-shrink:0;" aria-hidden="true"></i> +62 881 0811 11791
                        </a>
                    </div>
                </article>
            </div>

            {{-- Right column form --}}
            <div class="lg:col-span-3">
                @if(session('success'))
                    <div class="alert alert-success" style="margin-bottom:24px;">
                        <i class="fa-solid fa-circle-check" style="margin-right:8px;"></i>
                        {{ session('success') }}
                    </div>
                @endif
                <article class="contact-card" style="padding:32px;">
                    <p class="t-eyebrow" style="color:var(--color-gold-dark);margin-bottom:6px;">{{ __('app.contact_form_tag') }}</p>
                    <h2 class="t-headline-md" style="color:var(--color-primary);margin-bottom:6px;">{{ __('app.contact_form_title') }}</h2>
                    <p class="t-body-sm" style="color:var(--color-charcoal-muted);margin-bottom:24px;">
                        {{ __('app.contact_form_desc') }}
                    </p>

                    <form action="{{ route('contact.submit') }}" method="POST">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2" style="margin-bottom:16px;">
                            <div>
                                <label for="nama" class="contact-label">{{ __('app.contact_label_name') }}</label>
                                <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required maxlength="100"
                                       placeholder="{{ __('app.contact_placeholder_name') }}" class="contact-input">
                            </div>
                            <div>
                                <label for="email" class="contact-label">{{ __('app.contact_label_email') }}</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="100"
                                       placeholder="{{ __('app.contact_placeholder_email') }}" class="contact-input">
                            </div>
                        </div>

                        <div style="margin-bottom:16px;">
                            <label for="subjek" class="contact-label">{{ __('app.contact_label_subject') }}</label>
                            <select id="subjek" name="subjek" class="contact-input">
                                <option value="">{{ __('app.contact_subject_default') }}</option>
                                <option value="general" {{ old('subjek') === 'general' ? 'selected' : '' }}>{{ __('app.contact_subject_general') }}</option>
                                <option value="capacity" {{ old('subjek') === 'capacity' ? 'selected' : '' }}>{{ __('app.contact_subject_capacity') }}</option>
                                <option value="trail" {{ old('subjek') === 'trail' ? 'selected' : '' }}>{{ __('app.contact_subject_trail') }}</option>
                                <option value="partnership" {{ old('subjek') === 'partnership' ? 'selected' : '' }}>{{ __('app.contact_subject_partnership') }}</option>
                                <option value="reservation" {{ old('subjek') === 'reservation' ? 'selected' : '' }}>{{ __('app.contact_subject_reservation') }}</option>
                                <option value="other" {{ old('subjek') === 'other' ? 'selected' : '' }}>{{ __('app.contact_subject_other') }}</option>
                            </select>
                        </div>

                        <div style="margin-bottom:16px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:6px;">
                                <label for="booking_ref" class="contact-label" style="margin:0;">{{ __('app.contact_label_ref') }}</label>
                                <span class="t-body-sm" style="color:var(--color-charcoal-muted);">{{ __('app.contact_ref_hint') }}</span>
                            </div>
                            <input type="text" id="booking_ref" name="booking_ref" value="{{ old('booking_ref') }}" maxlength="40"
                                   placeholder="{{ __('app.contact_placeholder_ref') }}" class="contact-input">
                        </div>

                        <div style="margin-bottom:16px;">
                            <label for="pesan" class="contact-label">{{ __('app.contact_label_message') }}</label>
                            <textarea id="pesan" name="pesan" rows="5" required maxlength="3000"
                                      placeholder="{{ __('app.contact_placeholder_message') }}" class="contact-input"
                                      style="resize:vertical;min-height:130px;">{{ old('pesan') }}</textarea>
                        </div>

                        <label style="display:flex;align-items:flex-start;gap:10px;margin-bottom:24px;cursor:pointer;">
                            <input type="checkbox" name="persetujuan" value="1" {{ old('persetujuan') ? 'checked' : '' }}
                                   style="margin-top:3px;">
                            <span class="t-body-sm" style="color:var(--color-charcoal-muted);">
                                {{ __('app.contact_consent') }}
                            </span>
                        </label>

                        <button type="submit" class="contact-submit-btn">
                            {{ __('app.contact_send_btn') }}
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>
                </article>
            </div>
        </div>
    </div>
</section>

@endsection
