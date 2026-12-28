@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.settings'))
@section('page_title', __('review.settings'))
@section('content')

{{-- Detection Rules --}}
<form id="review-settings-form" class="rv-panel sf-panel" method="POST"
      data-confirm-unsaved
      action="{{ route('admin.moderation.settings.update') }}"
      data-saved="{{ __('review.settings_saved') }}"
      data-conflict="{{ __('review.settings_conflict') }}"
      data-session-ended="{{ __('app.auth_session_ended') }}"
      data-failed="{{ __('review.settings_failed') }}">
    @csrf
    @method('PATCH')
    <input type="hidden" name="rule_version" value="{{ $settings['rule_version'] }}">

    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:4px;">
        <h2 style="margin:0;">{{ __('review.settings') }}</h2>
        <span style="font-size:12px;color:var(--adm-muted);">{{ __('review.rule_version') }} {{ $settings['rule_version'] }}</span>
    </div>

    <label>{{ __('review.mode') }}
        <select class="adm-form-control" name="mode" aria-describedby="moderation-mode-help">
            <option value="hybrid" @selected($settings['mode'] === 'hybrid')>{{ __('review.hybrid') }}</option>
            <option value="manual" @selected($settings['mode'] === 'manual')>{{ __('review.manual') }}</option>
        </select>
    </label>

    <div id="moderation-mode-help" class="mod-setting-help">
        <p>{{ __('review.mode_manual_help') }}</p>
        <p>{{ __('review.mode_hybrid_help') }}</p>
        <p>{{ __('review.rules_mode_help') }}</p>
    </div>

    @foreach($settings['rules'] as $key => $rule)
        <fieldset class="sf-entry" data-moderation-rule="{{ $key }}">
            <legend>{{ __('review.rule.'.$key) }}</legend>

            <label><input type="checkbox" name="enabled" @checked($rule['enabled'])> {{ __('review.rule_enabled') }}</label>

            <p id="rule-help-{{ $key }}" class="mod-setting-help">{{ __('review.rule_help.'.$key) }}</p>

            @if(isset($rule['threshold']))
                <label>{{ __('review.rule_threshold') }}
                    <input type="number" class="adm-form-control" name="threshold" max="20" required aria-describedby="rule-help-{{ $key }}"
                           min="{{ $key === 'repetition' ? 4 : ($key === 'links' ? 2 : 1) }}"
                           value="{{ $rule['threshold'] }}">
                </label>
            @endif

            @if(isset($rule['en']))
                @php
                    $countEn = count($rule['en']);
                    $countId = count($rule['id']);
                @endphp
                <div class="mod-keywords-block">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <span style="font-size:12px;color:var(--adm-muted);">
                            EN: <strong>{{ trans_choice('review.keywords_count', $countEn, ['count' => $countEn]) }}</strong>
                            &nbsp;·&nbsp;
                            ID: <strong>{{ trans_choice('review.keywords_count', $countId, ['count' => $countId]) }}</strong>
                        </span>
                        <button type="button"
                                class="adm-btn adm-btn-outline adm-btn-sm mod-keywords-toggle"
                                data-toggle-rule="{{ $key }}"
                                data-label-show="{{ __('review.keywords_show') }}"
                                data-label-hide="{{ __('review.keywords_hide') }}"
                                aria-expanded="false"
                                aria-controls="keywords-{{ $key }}">
                            <i data-lucide="eye" class="mod-kw-icon-show" aria-hidden="true"></i>
                            <i data-lucide="eye-off" class="mod-kw-icon-hide" aria-hidden="true" style="display:none;"></i>
                            <span class="mod-kw-label">{{ __('review.keywords_show') }}</span>
                        </button>
                    </div>

                    {{-- hidden by default via HTML hidden attribute; JS toggles it --}}
                    <div id="keywords-{{ $key }}" class="mod-keywords-fields" hidden>
                        <p style="margin:8px 0 4px;">{{ __('review.keywords_help') }}</p>
                        @foreach(['en', 'id'] as $locale)
                            <label>{{ __('review.keywords_'.$locale) }}
                                <textarea name="{{ $locale }}" class="adm-form-control" rows="3"
                                          aria-label="{{ __('review.keywords_'.$locale) }}, {{ __('review.rule.'.$key) }}">{{ implode("\n", $rule[$locale]) }}</textarea>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
        </fieldset>
    @endforeach

    <div class="sf-status">
        <button type="submit" class="adm-btn adm-btn-primary" disabled>{{ __('review.save') }}</button>
    </div>
    <p data-result role="status" aria-live="polite">{{ __('review.settings_javascript') }}</p>
</form>

{{-- Moderation Test --}}
<form id="review-preview-form" class="rv-panel sf-panel" method="POST"
      action="{{ route('admin.moderation.settings.preview') }}"
      data-approve="{{ __('review.test_result_approve') }}"
      data-flag="{{ __('review.test_result_flag') }}"
      data-matched-label="{{ __('review.test_matched_rules') }}">
    @csrf
    <h2 style="margin:0 0 4px;">{{ __('review.test_section') }}</h2>
    <p style="margin:0 0 12px;font-size:13px;color:var(--adm-muted);">{{ __('review.test_section_desc') }}</p>

    <label>{{ __('review.test_input_label') }}
        <textarea name="text" class="adm-form-control" rows="4"
                  maxlength="2000" required></textarea>
    </label>
    <label>{{ __('review.test_context_label') }}
        <textarea name="recent_comments" class="adm-form-control" rows="3"
                  maxlength="40000"></textarea>
    </label>
    <div class="sf-status">
        <button type="submit" class="adm-btn adm-btn-outline" disabled>{{ __('review.test_run') }}</button>
        <div id="mod-test-result" role="status" aria-live="polite" style="display:none;flex-direction:column;gap:4px;">
            <span class="mod-test-verdict" id="mod-test-verdict"></span>
            <span class="mod-test-rules" id="mod-test-rules"></span>
        </div>
    </div>
</form>

{{-- Settings History --}}
<section class="rv-panel sf-panel">
    <h2>{{ __('review.settings_history') }}</h2>
    @forelse($history as $event)
        <details>
            <summary>{{ __('review.rule_version') }} {{ $event->rule_version }} · {{ \App\Support\ReviewAuditText::state($event->previous_state) }} → {{ \App\Support\ReviewAuditText::state($event->new_state) }}</summary>
            <p>{{ __('review.actor_id') }}: {{ $event->actor_id ?? '—' }} · {{ \Carbon\CarbonImmutable::parse($event->created_at, 'UTC')->timezone(\App\Support\BaliTime::TIMEZONE)->translatedFormat('d M Y H:i') }} WITA</p>
            @foreach(json_decode($event->settings_changes ?? '[]', true) ?? [] as $name => $change)
                <p><strong>{{ __('review.rule.'.$name) }}</strong></p>
                <p>{{ __('review.before') }}: <code>{{ json_encode($change['before'], JSON_UNESCAPED_UNICODE) }}</code></p>
                <p>{{ __('review.after') }}: <code>{{ json_encode($change['after'], JSON_UNESCAPED_UNICODE) }}</code></p>
            @endforeach
        </details>
    @empty
        <p>{{ __('review.no_events') }}</p>
    @endforelse
    @include('admin.partials.pagination', ['paginator' => $history])
</section>

@endsection
@section('scripts')
    <script src="{{ asset('js/review-moderation-settings.js') }}?v={{ sha1_file(public_path('js/review-moderation-settings.js')) }}" defer></script>
@endsection
