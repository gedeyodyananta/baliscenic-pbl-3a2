@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.audit'))
@section('page_title', __('review.audit'))
@section('content')
    <section class="rv-panel sf-panel">
        <form method="GET" class="bk-filter-bar sf-audit-filters">
            <label>{{ __('review.review_id') }}<input class="adm-form-control" type="number" name="review_id" min="1" value="{{ $filters['review_id'] ?? '' }}"></label>
            <label>{{ __('review.booking_id') }}<input class="adm-form-control" type="number" name="booking_id" min="1" value="{{ $filters['booking_id'] ?? '' }}"></label>
            <button type="submit" class="adm-btn adm-btn-primary">{{ __('review.filter') }}</button>
        </form>
        @forelse($events as $event)
            <article class="sf-entry">
                <h2 class="sf-audit-title">{{ \App\Support\ReviewAuditText::label('audit_action', $event->action) }}</h2>
                <p>{{ \Carbon\CarbonImmutable::parse($event->created_at, 'UTC')->timezone(\App\Support\BaliTime::TIMEZONE)->translatedFormat('d M Y H:i') }} WITA · <span class="sf-audit-source">{{ \App\Support\ReviewAuditText::label('audit_source', $event->decision_source) }}</span></p>
                <p>{{ __('review.actor_id') }}: {{ $event->actor_id ?? '—' }} · {{ __('review.review_id') }}: {{ $event->review_id ?? '—' }} · {{ __('review.booking_id') }}: {{ $event->booking_id ?? '—' }}</p>
                @if($event->report_id || $event->voucher_id)
                    <p>{{ __('review.report_id') }}: {{ $event->report_id ?? '—' }} · {{ __('review.voucher_id') }}: {{ $event->voucher_id ?? '—' }}</p>
                @endif
                @if($event->previous_state || $event->new_state)<p class="sf-audit-change">{{ \App\Support\ReviewAuditText::state($event->previous_state) }} → {{ \App\Support\ReviewAuditText::state($event->new_state) }}</p>@endif
                @if($event->reason)<p>{{ \App\Support\ReviewAuditText::reason($event) }}</p>@endif
                @if($event->rule_version)
                    @php($rules = array_map(fn ($rule) => \App\Support\ReviewAuditText::label('rule', $rule), json_decode($event->matched_rules ?? '[]', true) ?? []))
                    <p>{{ __('review.rule_version') }}: {{ $event->rule_version }}@if($rules) · {{ implode(', ', $rules) }}@endif</p>
                @endif
            </article>
        @empty
            <p class="sf-empty-state">{{ __('review.no_events') }}</p>
        @endforelse
        @include('admin.partials.pagination', ['paginator' => $events])
    </section>
@endsection
