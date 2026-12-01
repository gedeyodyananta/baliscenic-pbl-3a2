@extends('layouts.app')

@section('title', __('app.contact_title') . ' | Bali Scenic')
@section('tab_title', __('app.nav_contact'))
@section('body_class', 'page-contact')
@section('meta_description', __('app.contact_hero_desc'))


@section('styles')
<link rel="stylesheet" href="{{ asset('css/contact.css') }}">
@endsection

@section('content')
@php
    $whatsappDigits = preg_replace('/\D+/', '', $supportPhone);
    $selectedSubject = old('subjek', $formSubject);
    $firstError = $errors->keys()[0] ?? null;
@endphp

<section class="contact-hero" aria-labelledby="contact-hero-title">
    <img class="contact-hero__image"
         src="{{ asset('images/destinations/misty-mountain-landscape.webp') }}"
         alt="" width="1000" height="667" fetchpriority="high" decoding="async">
    <div class="contact-hero__scrim" aria-hidden="true"></div>
    <div class="contact-shell contact-hero__content">

        <h1 id="contact-hero-title">{{ __('app.contact_hero_title') }}</h1>
        <p class="contact-hero__description">{{ __('app.contact_hero_desc') }}</p>
        <a class="contact-hero__link" href="#contact-form">{{ __('app.contact_closing_cta') }}</a>
    </div>
</section>

<section class="contact-support" id="contact-support" aria-labelledby="contact-support-title">
    <div class="contact-shell contact-support__layout">
        <div class="contact-support__intro">

            <h2 id="contact-support-title">{{ __('app.contact_support_title') }}</h2>
            <p class="contact-support__description">{{ __('app.contact_support_desc') }}</p>
            <a class="contact-information-link" href="{{ route('information.index') }}">
                {{ __('app.contact_information_link') }}
            </a>
        </div>

        <div class="contact-support__channels">
            <a class="contact-channel" href="mailto:{{ $supportEmail }}">
                <span class="contact-channel__label">{{ __('app.contact_email_label') }}</span>
                <span class="contact-channel__value">{{ $supportEmail }}</span>
                <span class="contact-channel__description">{{ __('app.contact_email_desc') }}</span>
            </a>
            <a class="contact-channel" href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer">
                <span class="contact-channel__label">{{ __('app.contact_whatsapp_label') }}</span>
                <span class="contact-channel__value">{{ $supportPhone }}</span>
                <span class="contact-channel__description">{{ __('app.contact_whatsapp_desc') }}</span>
            </a>
        </div>
    </div>
</section>

<section class="contact-form-section" id="contact-form" aria-labelledby="contact-form-title">
    <div class="contact-shell contact-form-section__layout">
        <div class="contact-form-section__intro">

            <h2 id="contact-form-title">{{ __('app.contact_form_title') }}</h2>
            <p>{{ __('app.contact_form_desc') }}</p>
        </div>

        <div class="contact-form-panel">
            @if(session('success'))
                <div class="contact-alert contact-alert--success" role="status" aria-live="polite">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="contact-alert contact-alert--error" role="alert">
                    {{ session('error') }}
                    <p>
                        <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
                        <span aria-hidden="true"> · </span>
                        <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
                    </p>
                </div>
            @endif

            @if($errors->any())
                <div class="contact-alert contact-alert--error" id="contact-error-summary" role="alert" aria-labelledby="contact-error-title">
                    <p id="contact-error-title">{{ __('app.contact_form_error_summary') }}</p>
                    <ul>
                        @foreach($errors->getMessages() as $field => $messages)
                            <li><a href="#{{ $field }}">{{ $messages[0] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="contact-form" action="{{ route('contact.submit') }}" method="POST"
                  data-contact-form data-sending-label="{{ __('app.contact_sending') }}">
                @csrf

                <div class="contact-form__grid">
                    <div class="contact-field">
                        <label for="nama" class="contact-label">
                            {{ __('app.contact_label_name') }} <span aria-hidden="true">*</span>
                        </label>
                        <input type="text" id="nama" name="nama" value="{{ old('nama') }}" required maxlength="100"
                               autocomplete="name" placeholder="{{ __('app.contact_placeholder_name') }}"
                               class="contact-input" aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                               @if($errors->has('nama')) aria-describedby="nama-error" @endif
                               @if($firstError === 'nama') autofocus @endif>
                        @error('nama')<p class="contact-field__error" id="nama-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="contact-field">
                        <label for="email" class="contact-label">
                            {{ __('app.contact_label_email') }} <span aria-hidden="true">*</span>
                        </label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="100"
                               autocomplete="email" placeholder="{{ __('app.contact_placeholder_email') }}"
                               class="contact-input" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                               @if($errors->has('email')) aria-describedby="email-error" @endif
                               @if($firstError === 'email') autofocus @endif>
                        @error('email')<p class="contact-field__error" id="email-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="contact-field">
                        <label for="telepon" class="contact-label">
                            {{ __('app.contact_label_phone') }} <span class="contact-label__optional">{{ __('app.contact_optional') }}</span>
                        </label>
                        <input type="tel" id="telepon" name="telepon" value="{{ old('telepon') }}" maxlength="30"
                               autocomplete="tel" inputmode="tel" placeholder="{{ __('app.contact_placeholder_phone') }}"
                               class="contact-input" aria-invalid="{{ $errors->has('telepon') ? 'true' : 'false' }}"
                               @if($errors->has('telepon')) aria-describedby="telepon-error" @endif
                               @if($firstError === 'telepon') autofocus @endif>
                        @error('telepon')<p class="contact-field__error" id="telepon-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="contact-field">
                        <label for="subjek" class="contact-label">{{ __('app.contact_label_subject') }}</label>
                        <select id="subjek" name="subjek" class="contact-input" aria-invalid="{{ $errors->has('subjek') ? 'true' : 'false' }}"
                                @if($errors->has('subjek')) aria-describedby="subjek-error" @endif
                                @if($firstError === 'subjek') autofocus @endif>
                            <option value="" {{ $selectedSubject === '' ? 'selected' : '' }}>{{ __('app.contact_subject_default') }}</option>
                            @foreach(['general', 'booking', 'payment', 'destination', 'other'] as $topic)
                                <option value="{{ $topic }}" {{ $selectedSubject === $topic ? 'selected' : '' }}>
                                    {{ __('app.contact_subject_' . $topic) }}
                                </option>
                            @endforeach
                        </select>
                        @error('subjek')<p class="contact-field__error" id="subjek-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="contact-field contact-field--wide">
                        <label for="booking_ref" class="contact-label">
                            {{ __('app.contact_label_ref') }} <span class="contact-label__optional">{{ __('app.contact_optional') }}</span>
                        </label>
                        <p class="contact-field__hint" id="booking-ref-hint">{{ __('app.contact_ref_hint') }}</p>
                        <input type="text" id="booking_ref" name="booking_ref" value="{{ old('booking_ref') }}" maxlength="40"
                               autocomplete="off" placeholder="{{ __('app.contact_placeholder_ref') }}"
                               class="contact-input" aria-describedby="booking-ref-hint{{ $errors->has('booking_ref') ? ' booking-ref-error' : '' }}"
                               aria-invalid="{{ $errors->has('booking_ref') ? 'true' : 'false' }}"
                               @if($firstError === 'booking_ref') autofocus @endif>
                        @error('booking_ref')<p class="contact-field__error" id="booking-ref-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="contact-field contact-field--wide">
                        <label for="pesan" class="contact-label">
                            {{ __('app.contact_label_message') }} <span aria-hidden="true">*</span>
                        </label>
                        <textarea id="pesan" name="pesan" rows="5" required maxlength="3000"
                                  placeholder="{{ __('app.contact_placeholder_message') }}" class="contact-input contact-input--message"
                                  aria-invalid="{{ $errors->has('pesan') ? 'true' : 'false' }}"
                                  @if($errors->has('pesan')) aria-describedby="pesan-error" @endif
                                  @if($firstError === 'pesan') autofocus @endif>{{ old('pesan') }}</textarea>
                        @error('pesan')<p class="contact-field__error" id="pesan-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="contact-consent">
                    <input type="checkbox" id="persetujuan" name="persetujuan" value="1" required
                           {{ old('persetujuan') ? 'checked' : '' }}
                           aria-invalid="{{ $errors->has('persetujuan') ? 'true' : 'false' }}"
                           @if($errors->has('persetujuan')) aria-describedby="persetujuan-error" @endif
                           @if($firstError === 'persetujuan') autofocus @endif>
                    <label for="persetujuan">{{ __('app.contact_consent') }} <span aria-hidden="true">*</span></label>
                </div>
                @error('persetujuan')<p class="contact-field__error contact-field__error--consent" id="persetujuan-error">{{ $message }}</p>@enderror

                <p class="contact-form__status" data-contact-form-status role="status" aria-live="polite" hidden></p>
                <button class="contact-submit" type="submit">
                    <span class="contact-submit__spinner" aria-hidden="true" hidden></span>
                    <span>{{ __('app.contact_send_btn') }}</span>
                </button>
            </form>
        </div>
    </div>
</section>

<section class="contact-explore" aria-labelledby="contact-explore-title">
    <div class="contact-shell">
        <div class="contact-explore__heading">
            <div>
                <p class="contact-eyebrow">{{ __('app.nav_information') }}</p>
                <h2 id="contact-explore-title">{{ __('app.contact_explore_title') }}</h2>
            </div>
            <a class="contact-explore__index-link" href="{{ route('information.index') }}">
                {{ __('app.contact_explore_all_articles') }}
                <span aria-hidden="true">↗</span>
            </a>
        </div>

        @if($contactArticles->isNotEmpty())
            <div class="contact-explore__grid">
                @foreach($contactArticles as $article)
                    <article class="contact-explore-story contact-explore-story--{{ $loop->iteration }}">
                        <a class="contact-explore-story__image-link"
                           href="{{ route('information.show', $article->slug) }}"
                           aria-label="{{ __('app.info_read_story') }}: {{ $article->localizedTitle() }}">
                            @include('information.partials.article-cover', [
                                'article' => $article,
                                'imageClass' => 'contact-explore-story__cover',
                                'fallbackPhotoOverride' => $article->slug === 'destinasi-air-terjun-bali'
                                    ? 'destinations/sekumpul.webp'
                                    : null,
                            ])
                        </a>

                        <div class="contact-explore-story__body">
                            <div class="contact-explore-story__meta">
                                @if($article->localizedCategory())
                                    <span>{{ $article->localizedCategory() }}</span>
                                @endif
                                <time datetime="{{ $article->published_at->toDateString() }}">
                                    {{ $article->published_at->locale(app()->getLocale())->translatedFormat('d F Y') }}
                                </time>
                            </div>
                            <h3>
                                <a href="{{ route('information.show', $article->slug) }}">{{ $article->localizedTitle() }}</a>
                            </h3>
                            @if($article->localizedExcerpt())
                                <p class="contact-explore-story__excerpt">{{ $article->localizedExcerpt() }}</p>
                            @endif
                            <a class="contact-explore-story__read-link"
                               href="{{ route('information.show', $article->slug) }}">
                                {{ __('app.info_read_story') }} <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="contact-explore__empty">{{ __('app.info_empty_description') }}</p>
        @endif
    </div>
</section>

<section class="contact-closing" aria-labelledby="contact-closing-title">
    <div class="contact-shell contact-closing__inner">
        <div class="contact-closing__copy">
            <h2 id="contact-closing-title">{{ __('app.contact_closing_title') }}</h2>
        </div>
        <div class="contact-closing__details">
            <p>{{ __('app.contact_closing_desc') }}</p>
            <div class="contact-closing__actions">
                <a class="contact-closing__primary" href="#contact-form">{{ __('app.contact_closing_cta') }}</a>
                <a class="contact-closing__secondary" href="mailto:{{ $supportEmail }}">{{ __('app.contact_closing_email') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script src="{{ asset('js/contact-form.js') }}" defer></script>
@endsection
