@extends('layouts.app')

@section('title', __('app.contact_title') . ' | Bali Scenic')
@section('tab_title', __('app.nav_contact'))
@section('body_class', 'page-contact bg-bali-soft-ivory text-bali-charcoal')
@section('main_class', '!min-h-0 !pt-0')
@section('meta_description', __('app.contact_hero_desc'))

@php
    $whatsappDigits = preg_replace('/\D+/', '', $supportPhone);
    $selectedSubject = old('subjek', $formSubject);
    $firstError = $errors->keys()[0] ?? null;

    $h2Cls = 'm-0 public-section-title';
    $sectionH2Cls = $h2Cls . ' max-w-[560px] text-bali-forest';
    $focusForestCls = 'focus-visible:outline-3 focus-visible:outline-bali-forest focus-visible:outline-offset-3';
    $focusIvoryCls = 'focus-visible:outline-3 focus-visible:outline-bali-soft-ivory focus-visible:outline-offset-3';
@endphp

@section('content')
<section class="relative isolate flex min-h-[clamp(455px,61svh,650px)] max-[680px]:min-h-[max(430px,58svh)] items-end overflow-hidden bg-bali-deep-forest text-bali-soft-ivory" aria-labelledby="contact-hero-title">
    <img class="absolute -z-[1] inset-0 w-full h-full object-cover object-[center_54%] max-[680px]:object-[58%_center]"
         src="{{ asset('images/destinations/mount-batur-clouds.webp') }}"
         alt="" width="1920" height="1280" fetchpriority="high" decoding="async">
    <div class="contact-hero__scrim hero-navigation-shade absolute -z-[1] inset-0 w-full h-full bg-[linear-gradient(90deg,rgba(0,24,15,0.86)_0%,rgba(0,24,15,0.70)_48%,rgba(0,24,15,0.30)_100%),linear-gradient(0deg,rgba(0,24,15,0.35),transparent_58%)] max-[680px]:bg-[linear-gradient(90deg,rgba(0,24,15,0.78),rgba(0,24,15,0.58)),linear-gradient(0deg,rgba(0,24,15,0.72),transparent_82%)]" aria-hidden="true"></div>
    <div class="container-page relative z-[1] pt-[148px] pb-[clamp(48px,7vh,84px)] max-[680px]:pt-[108px] max-[680px]:pb-[44px]">
        <h1 id="contact-hero-title" class="m-0 max-w-[760px] max-[680px]:max-w-[560px] text-bali-soft-ivory public-hero-title">{{ __('app.contact_hero_title') }}</h1>
        <p class="max-w-[620px] mb-8 max-[680px]:mb-[22px] text-bali-soft-ivory public-hero-description">{{ __('app.contact_hero_desc') }}</p>
        <a class="inline-flex min-h-[48px] items-center text-bali-soft-ivory font-sans text-[14px]/[1.4] font-semibold underline underline-offset-4 decoration-bali-sage hover:decoration-bali-soft-ivory transition-[text-decoration-color] duration-[180ms] ease-out motion-reduce:transition-none {{ $focusIvoryCls }}" href="#contact-form">{{ __('app.contact_closing_cta') }}</a>
    </div>
</section>

<section class="py-[clamp(44px,6vw,86px)] scroll-mt-4 bg-bali-deep-forest text-bali-soft-ivory" id="contact-form" aria-labelledby="contact-form-title">
    <div class="container-page grid grid-cols-[minmax(220px,0.72fr)_minmax(0,1.28fr)] max-[960px]:grid-cols-1 items-start gap-[clamp(40px,7vw,112px)] max-[960px]:gap-10 max-[680px]:gap-8">
        <div class="pt-5 max-[960px]:pt-0">
            <h2 id="contact-form-title" class="{{ $h2Cls }} max-w-[440px] max-[960px]:max-w-[700px] text-bali-soft-ivory">{{ __('app.contact_form_title') }}</h2>
            <p class="max-w-[470px] mt-[22px] mb-0 text-bali-soft-ivory public-body">{{ __('app.contact_form_desc') }}</p>
        </div>

        <div class="min-w-0 p-[clamp(24px,4.2vw,56px)] max-[680px]:py-6 max-[680px]:px-5 border border-outline-strong bg-white">
            @if($errors->any())
                <x-alert variant="contact-error" id="contact-error-summary" role="alert" aria-labelledby="contact-error-title">
                    <p id="contact-error-title">{{ __('app.contact_form_error_summary') }}</p>
                    <ul>
                        @foreach($errors->getMessages() as $field => $messages)
                            <li><a href="#{{ $field }}">{{ $messages[0] }}</a></li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            <form id="contact-inquiry" action="{{ route('contact.submit') }}" method="POST"
                  data-confirm-unsaved @if($errors->any()) data-restored-draft @endif
                  data-inline-submit data-sending-label="{{ __('app.contact_sending') }}"
                  data-submit-error="{{ __('app.contact_error') }}">
                @csrf

                <div class="grid grid-cols-2 gap-[22px_20px] max-[680px]:grid-cols-1 max-[680px]:gap-[18px]">
                    <x-form.field variant="contact" for="nama" :label="__('app.contact_label_name')" :required="true"
                                  :error="$errors->first('nama')" error-id="nama-error">
                        <x-form.input variant="contact" type="text" id="nama" name="nama" :value="old('nama')" required maxlength="100"
                                      autocomplete="name" :placeholder="__('app.contact_placeholder_name')"
                                      aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                                      :aria-describedby="$errors->has('nama') ? 'nama-error' : null"
                                      :autofocus="$firstError === 'nama'" />
                    </x-form.field>

                    <x-form.field variant="contact" for="email" :label="__('app.contact_label_email')" :required="true"
                                  :error="$errors->first('email')" error-id="email-error">
                        <x-form.input variant="contact" type="email" id="email" name="email" :value="old('email')" required maxlength="100"
                                      autocomplete="email" :placeholder="__('app.contact_placeholder_email')"
                                      aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                      :aria-describedby="$errors->has('email') ? 'email-error' : null"
                                      :autofocus="$firstError === 'email'" />
                    </x-form.field>

                    <x-form.field variant="contact" for="telepon" :label="__('app.contact_label_phone')"
                                  :optional="__('app.contact_optional')"
                                  :error="$errors->first('telepon')" error-id="telepon-error">
                        <x-form.input variant="contact" type="tel" id="telepon" name="telepon" :value="old('telepon')"
                                      :pattern="\App\Rules\PhoneNumber::PATTERN" :title="__('app.phone_invalid')" :data-phone-error="__('app.phone_invalid')"
                                      autocomplete="tel" inputmode="tel" :placeholder="__('app.contact_placeholder_phone')"
                                      aria-invalid="{{ $errors->has('telepon') ? 'true' : 'false' }}"
                                      :aria-describedby="$errors->has('telepon') ? 'telepon-error' : null"
                                      :autofocus="$firstError === 'telepon'" />
                    </x-form.field>

                    <x-form.field variant="contact" for="subjek" :label="__('app.contact_label_subject')"
                                  :error="$errors->first('subjek')" error-id="subjek-error">
                        <x-form.select variant="contact" id="subjek" name="subjek"
                                       aria-invalid="{{ $errors->has('subjek') ? 'true' : 'false' }}"
                                       :aria-describedby="$errors->has('subjek') ? 'subjek-error' : null"
                                       :autofocus="$firstError === 'subjek'">
                            <option value="" {{ $selectedSubject === '' ? 'selected' : '' }}>{{ __('app.contact_subject_default') }}</option>
                            @foreach(['general', 'booking', 'payment', 'destination', 'other'] as $topic)
                                <option value="{{ $topic }}" {{ $selectedSubject === $topic ? 'selected' : '' }}>
                                    {{ __('app.contact_subject_' . $topic) }}
                                </option>
                            @endforeach
                        </x-form.select>
                    </x-form.field>

                    <x-form.field variant="contact" :wide="true" for="booking_ref" :label="__('app.contact_label_ref')"
                                  :optional="__('app.contact_optional')"
                                  :error="$errors->first('booking_ref')" error-id="booking-ref-error">
                        <x-form.input variant="contact" type="text" id="booking_ref" name="booking_ref" :value="old('booking_ref')" maxlength="40"
                                      autocomplete="off"
                                      :aria-describedby="$errors->has('booking_ref') ? 'booking-ref-error' : null"
                                      aria-invalid="{{ $errors->has('booking_ref') ? 'true' : 'false' }}"
                                      :autofocus="$firstError === 'booking_ref'" />
                    </x-form.field>

                    <x-form.field variant="contact" :wide="true" for="pesan" :label="__('app.contact_label_message')" :required="true"
                                  :error="$errors->first('pesan')" error-id="pesan-error">
                        <x-form.textarea variant="contact" id="pesan" name="pesan" rows="5" required maxlength="3000"
                                         :placeholder="__('app.contact_placeholder_message')"
                                         aria-invalid="{{ $errors->has('pesan') ? 'true' : 'false' }}"
                                         :aria-describedby="$errors->has('pesan') ? 'pesan-error' : null"
                                         :autofocus="$firstError === 'pesan'">{{ old('pesan') }}</x-form.textarea>
                    </x-form.field>
                </div>

                <div class="grid grid-cols-[24px_minmax(0,1fr)] items-start gap-3 min-h-[48px] mt-6">
                    <input type="checkbox" id="persetujuan" name="persetujuan" value="1" required
                           class="w-[22px] h-[22px] mt-[2px] accent-bali-forest cursor-pointer {{ $focusForestCls }}"
                           {{ old('persetujuan') ? 'checked' : '' }}
                           aria-invalid="{{ $errors->has('persetujuan') ? 'true' : 'false' }}"
                           @if($errors->has('persetujuan')) aria-describedby="persetujuan-error" @endif
                           @if($firstError === 'persetujuan') autofocus @endif>
                    <label for="persetujuan" class="block min-h-[44px] text-[#414943] text-[13px]/[1.6] cursor-pointer">{{ __('app.contact_consent') }} <span aria-hidden="true" class="text-bali-forest">*</span></label>
                </div>
                @error('persetujuan')<p class="mt-0 mb-4 ml-9 text-[#7F1D1D] text-[13px] font-semibold leading-[1.5]" id="persetujuan-error">{{ $message }}</p>@enderror

                <p class="sr-only" data-submit-status role="status"></p>
                <button class="contact-submit relative inline-grid min-w-[180px] max-[680px]:w-full min-h-[var(--task-action-min-height)] items-center justify-center mt-5 px-6 py-3 border border-bali-forest rounded-[var(--task-control-radius)] bg-bali-forest text-white font-sans text-[14px]/[20px] font-bold cursor-pointer transition-[background-color,border-color,color] duration-[180ms] ease-out motion-reduce:transition-none hover:border-bali-deep-forest hover:bg-bali-deep-forest active:bg-[#001D12] disabled:border-[#414943] disabled:bg-[#414943] disabled:cursor-not-allowed {{ $focusForestCls }}" type="submit">
                    <span class="contact-submit__spinner" aria-hidden="true" hidden></span>
                    <span class="contact-submit__label">{{ __('app.contact_send_btn') }}</span>
                    <span class="contact-submit__loading" aria-hidden="true">{{ __('app.contact_sending') }}</span>
                </button>
            </form>
        </div>
    </div>
</section>

<section class="public-section bg-bali-soft-ivory" id="contact-support" aria-labelledby="contact-support-title">
    <div class="container-page grid grid-cols-[minmax(250px,0.82fr)_minmax(0,1.18fr)] max-[960px]:grid-cols-1 items-start gap-[clamp(48px,9vw,144px)] max-[960px]:gap-10 max-[680px]:gap-8">
        <div>
            <h2 id="contact-support-title" class="{{ $sectionH2Cls }}">{{ __('app.contact_support_title') }}</h2>
            <p class="max-w-[470px] mt-[22px] mb-0 text-[#414943] public-body">{{ __('app.contact_support_desc') }}</p>
            <a class="inline-flex min-h-[48px] items-center mt-[22px] text-bali-forest text-[14px] font-bold no-underline transition-colors duration-[180ms] motion-reduce:transition-none hover:text-bali-deep-forest {{ $focusForestCls }}" href="{{ route('information.index') }}">
                {{ __('app.contact_information_link') }}
            </a>
        </div>

        <div class="grid grid-cols-1 pt-2 max-[680px]:gap-0">
            @php
                $channelCls = 'grid min-w-0 min-h-[112px] max-[680px]:min-h-0 grid-cols-[minmax(112px,0.45fr)_minmax(0,1.3fr)_minmax(160px,0.9fr)] max-[680px]:grid-cols-1 items-center gap-[clamp(16px,2.2vw,32px)] max-[680px]:gap-2 py-[22px] border-t border-[#717972] text-bali-charcoal no-underline transition-[color,border-color] duration-[180ms] ease-out motion-reduce:transition-none hover:border-bali-forest hover:text-bali-forest ' . $focusForestCls;
            @endphp
            <a class="{{ $channelCls }}" href="mailto:{{ $supportEmail }}">
                <span class="text-bali-forest font-sans text-[12px]/[1.4] font-bold tracking-[0.11em]">{{ __('app.contact_email_label') }}</span>
                <span class="max-w-full [overflow-wrap:anywhere] font-serif text-[clamp(1.05rem,1.7vw,1.4rem)]/[1.35] font-medium">{{ $supportEmail }}</span>
                <span class="m-0 text-[#414943] text-[13px]/[1.6]">{{ __('app.contact_email_desc') }}</span>
            </a>
            <a class="{{ $channelCls }}" href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener noreferrer">
                <span class="text-bali-forest font-sans text-[12px]/[1.4] font-bold tracking-[0.11em]">{{ __('app.contact_whatsapp_label') }}</span>
                <span class="max-w-full [overflow-wrap:anywhere] font-serif text-[clamp(1.05rem,1.7vw,1.4rem)]/[1.35] font-medium">{{ $supportPhone }}</span>
                <span class="m-0 text-[#414943] text-[13px]/[1.6]">{{ __('app.contact_whatsapp_desc') }}</span>
            </a>
        </div>
    </div>
</section>

<section class="public-section bg-bali-soft-ivory" aria-labelledby="contact-explore-title">
    <div class="container-page">
        <div class="grid grid-cols-[minmax(0,1fr)_auto] max-[680px]:grid-cols-1 items-end max-[680px]:items-start gap-[clamp(24px,4vw,64px)] max-[680px]:gap-[18px] mb-[clamp(32px,4vw,48px)]">
            <div>
                <p class="m-0 mb-[14px] text-bali-forest font-sans text-[12px]/[1.4] font-bold tracking-[0.12em] uppercase">{{ __('app.nav_information') }}</p>
                <h2 id="contact-explore-title" class="{{ $sectionH2Cls }} !max-w-[800px] max-[680px]:!max-w-[580px]">{{ __('app.contact_explore_title') }}</h2>
            </div>
            <a class="inline-flex min-h-[48px] items-center justify-between gap-4 max-[680px]:justify-self-start text-bali-forest text-[14px] font-bold no-underline border-b border-current underline-offset-[5px] hover:text-bali-deep-forest {{ $focusForestCls }}" href="{{ route('information.index') }}">
                {{ __('app.contact_explore_all_articles') }}
                <span aria-hidden="true">↗</span>
            </a>
        </div>

        @if($contactArticles->isNotEmpty())
            <div class="grid grid-cols-12 grid-rows-2 max-[960px]:grid-cols-2 max-[960px]:grid-rows-none max-[680px]:grid-cols-1 gap-[24px_clamp(20px,3vw,44px)] max-[960px]:gap-[32px_24px] max-[680px]:gap-7">
                @foreach($contactArticles as $article)
                    @php
                        $storyUrl = route('information.show', ['slug' => $article->slug, 'from' => 'contact']);
                        $storyLayoutCls = match($loop->iteration) {
                            1 => 'contact-explore-story--1 grid col-[1/span_7] row-[1/span_2] grid-rows-[auto_1fr] max-[960px]:col-span-full max-[960px]:row-auto max-[960px]:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] max-[960px]:gap-[clamp(24px,4vw,48px)] max-[680px]:col-span-1 max-[680px]:grid-cols-1 max-[680px]:grid-rows-[auto_1fr] max-[680px]:gap-0',
                            2 => 'contact-explore-story--2 grid col-[8/span_5] row-start-1 grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] items-center gap-[clamp(16px,2vw,28px)] max-[960px]:col-auto max-[960px]:row-auto max-[960px]:grid-cols-1 max-[960px]:items-start max-[960px]:gap-[18px] max-[680px]:col-span-1 max-[680px]:grid-cols-[minmax(0,0.74fr)_minmax(0,1.26fr)] max-[680px]:gap-[14px]',
                            default => 'contact-explore-story--3 grid col-[8/span_5] row-start-2 pt-6 border-t border-[#717972] grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] items-center gap-[clamp(16px,2vw,28px)] max-[960px]:col-auto max-[960px]:row-auto max-[960px]:grid-cols-1 max-[960px]:items-start max-[960px]:gap-[18px] max-[680px]:col-span-1 max-[680px]:grid-cols-[minmax(0,0.74fr)_minmax(0,1.26fr)] max-[680px]:gap-[14px] max-[680px]:pt-5',
                        };
                    @endphp
                    <article class="contact-explore-story min-w-0 {{ $storyLayoutCls }}">
                        <a class="block min-w-0 overflow-hidden bg-bali-warm-ivory {{ $focusForestCls }}"
                           href="{{ $storyUrl }}"
                           aria-label="{{ __('app.info_read_story') }}: {{ $article->localizedTitle() }}">
                            @include('information.partials.article-cover', [
                                'article' => $article,
                                'imageClass' => 'contact-explore-story__cover',
                            ])
                        </a>

                        <div class="min-w-0 {{ $loop->iteration === 1 ? 'pt-[22px] max-[960px]:pt-0 max-[680px]:pt-[18px]' : '' }}">
                            @include('information.partials.article-meta', ['variant' => 'contact'])
                            <h3 class="mt-3 mb-0 text-bali-charcoal {{ $loop->first ? 'max-w-[720px] public-card-title--featured' : '' }} public-card-title">
                                <a href="{{ $storyUrl }}" class="text-inherit no-underline hover:text-bali-forest {{ $focusForestCls }}">{{ $article->localizedTitle() }}</a>
                            </h3>
                            @if($article->localizedExcerpt())
                                <p class="mt-[10px] mb-0 text-on-surface-variant public-body max-[680px]:line-clamp-2 min-[960px]:line-clamp-2">{{ $article->localizedExcerpt() }}</p>
                            @endif
                            <a class="information-article-cta mt-2 !px-0"
                               href="{{ $storyUrl }}">
                                <span class="information-article-cta__label">{{ __('app.info_read_story') }}</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="max-w-[640px] m-0 text-[#414943] public-body">{{ __('app.info_empty_description') }}</p>
        @endif
    </div>
</section>

<section class="contact-closing public-section max-[680px]:py-[72px] max-[680px]:bg-[position:center_50%] bg-bali-deep-forest text-bali-soft-ivory text-left" aria-labelledby="contact-closing-title">
    <div class="container-page grid grid-cols-[minmax(0,1.1fr)_minmax(280px,0.9fr)] max-[960px]:grid-cols-1 items-center gap-[clamp(40px,8vw,120px)] max-[960px]:gap-10">
        <div class="min-w-0">
            <h2 id="contact-closing-title" class="{{ $h2Cls }} max-w-[740px] text-bali-soft-ivory">{{ __('app.contact_closing_title') }}</h2>
        </div>
        <div class="min-w-0">
            <p class="max-w-[520px] m-0 text-bali-soft-ivory public-body">{{ __('app.contact_closing_desc') }}</p>
            <div class="flex flex-wrap items-center justify-start gap-[12px_24px] mt-[30px]">
                <a class="inline-flex min-h-[48px] items-center justify-center py-3 px-[18px] text-[14px] font-bold no-underline border border-bali-soft-ivory bg-bali-soft-ivory text-bali-deep-forest transition-[background-color,color] duration-[180ms] ease-out motion-reduce:transition-none hover:border-bali-sage hover:bg-bali-sage hover:text-bali-deep-forest {{ $focusIvoryCls }}" href="#contact-form">{{ __('app.contact_closing_cta') }}</a>
                <a class="inline-flex min-h-[48px] items-center justify-center py-3 px-[18px] text-[14px] font-bold text-bali-soft-ivory no-underline transition-colors duration-[180ms] ease-out motion-reduce:transition-none hover:text-white {{ $focusIvoryCls }}" href="mailto:{{ $supportEmail }}">{{ __('app.contact_closing_email') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
