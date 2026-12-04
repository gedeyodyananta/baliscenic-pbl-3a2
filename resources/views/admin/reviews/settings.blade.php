@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.settings'))
@section('page_title', __('review.settings'))
@section('content')
    <form id="review-settings-form" class="rv-panel sf-panel" method="POST"
          action="{{ route('admin.moderation.settings.update') }}"
          data-saved="{{ __('review.settings_saved') }}"
          data-conflict="{{ __('review.settings_conflict') }}"
          data-failed="{{ __('review.settings_failed') }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="rule_version" value="{{ $settings['rule_version'] }}">
        <label>{{ __('review.mode') }}
            <select class="adm-form-control" name="mode">
                <option value="hybrid" @selected($settings['mode'] === 'hybrid')>{{ __('review.hybrid') }}</option>
                <option value="manual" @selected($settings['mode'] === 'manual')>{{ __('review.manual') }}</option>
            </select>
        </label>
        @foreach($settings['rules'] as $key => $rule)
            <fieldset class="sf-entry" data-moderation-rule="{{ $key }}">
                <legend>{{ __('review.rule.'.$key) }}</legend>
                <label><input type="checkbox" name="enabled" @checked($rule['enabled'])> {{ __('review.rule_enabled') }}</label>
                @if(isset($rule['threshold']))
                    <label>{{ __('review.rule_threshold') }}
                        <input type="number" class="adm-form-control" name="threshold" max="20" required
                               min="{{ $key === 'repetition' ? 4 : ($key === 'links' ? 2 : 1) }}" value="{{ $rule['threshold'] }}">
                    </label>
                @endif
                @if(isset($rule['en']))
                    <p>{{ __('review.keywords_help') }}</p>
                    @foreach(['en', 'id'] as $locale)
                        <label>{{ __('review.keywords_'.$locale) }}
                            <textarea name="{{ $locale }}" class="adm-form-control" rows="3">{{ implode("\n", $rule[$locale]) }}</textarea>
                        </label>
                    @endforeach
                @endif
            </fieldset>
        @endforeach
        <div class="sf-status">
            <button type="submit" class="adm-btn adm-btn-primary" disabled>{{ __('review.save') }}</button>
        </div>
        <p data-result role="status" aria-live="polite">{{ __('review.settings_javascript') }}</p>
    </form>
    <form id="review-preview-form" class="rv-panel sf-panel" method="POST"
          action="{{ route('admin.moderation.settings.preview') }}"
          data-approve="{{ __('review.preview_approve') }}"
          data-flag="{{ __('review.preview_flag') }}">
        @csrf
        <label>{{ __('review.preview_text') }}
            <textarea name="text" class="adm-form-control" rows="3" maxlength="2000" required></textarea>
        </label>
        <label>{{ __('review.preview_duplicates') }}
            <textarea name="recent_comments" class="adm-form-control" rows="3" maxlength="40000"></textarea>
        </label>
        <div class="sf-status">
            <button type="submit" class="adm-btn adm-btn-outline" disabled>{{ __('review.preview') }}</button>
        </div>
        <p data-result role="status" aria-live="polite"></p>
    </form>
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
