@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.audit'))
@section('page_title', __('review.audit'))

@section('content')
    <section class="rv-panel sf-panel" aria-label="{{ __('review.audit') }}">
        <form method="GET" class="bk-filter-bar sf-audit-filters">
            <label>{{ __('review.review_id') }}<input class="adm-form-control" type="number" name="review_id" min="1" value="{{ $filters['review_id'] ?? '' }}"></label>
            <label>{{ __('review.booking_id') }}<input class="adm-form-control" type="number" name="booking_id" min="1" value="{{ $filters['booking_id'] ?? '' }}"></label>
            <button type="submit" class="adm-btn adm-btn-primary">{{ __('review.filter') }}</button>
        </form>

        <div class="adm-priority-list">
            <table class="bk-table adm-compact-table adm-audit-table" role="table" aria-label="{{ __('review.audit') }}">
                <thead>
                    <tr>
                        <th scope="col">{{ __('review.csv_date') }}</th>
                        <th scope="col">{{ __('review.action') }}</th>
                        <th scope="col">{{ __('review.event_source') }}</th>
                        <th scope="col">{{ __('review.event_details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        @php
                            $time = \Carbon\CarbonImmutable::parse($event->created_at, 'UTC')->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale());
                        @endphp
                        <tr class="bk-row">
                            <td><time datetime="{{ $time->toIso8601String() }}">{{ $time->translatedFormat('d M Y, H:i') }}</time></td>
                            <td><strong>{{ \App\Support\ReviewAuditText::label('audit_action', $event->action) }}</strong></td>
                            <td><span class="adm-badge adm-badge-neutral">{{ \App\Support\ReviewAuditText::label('audit_source', $event->decision_source) }}</span></td>
                            <td class="adm-row-controls">
                                <details class="adm-row-details">
                                    <summary>{{ __('review.event_details') }}</summary>
                                    <dl class="adm-event-meta">
                                        <div><dt>{{ __('review.event_id') }}</dt><dd>{{ $event->id }}</dd></div>
                                        @foreach(['actor_id', 'review_id', 'booking_id', 'report_id', 'voucher_id'] as $field)
                                            @if($event->{$field} !== null)
                                                <div><dt>{{ __('review.'.$field) }}</dt><dd>{{ $event->{$field} }}</dd></div>
                                            @endif
                                        @endforeach
                                        @if($event->previous_state !== $event->new_state)
                                            <div>
                                                <dt>{{ __('review.status') }}</dt>
                                                <dd>{{ \App\Support\ReviewAuditText::state($event->previous_state) }} → {{ \App\Support\ReviewAuditText::state($event->new_state) }}</dd>
                                            </div>
                                        @endif
                                        @if($event->rule_version)
                                            @php($rules = array_map(fn ($rule) => \App\Support\ReviewAuditText::label('rule', $rule), json_decode($event->matched_rules ?? '[]', true) ?? []))
                                            <div><dt>{{ __('review.rule_version') }}</dt><dd>{{ $event->rule_version }}@if($rules) · {{ implode(', ', $rules) }}@endif</dd></div>
                                        @endif
                                        @if($event->reason)
                                            <div><dt>{{ __('customer_management.reason') }}</dt><dd>{{ \App\Support\ReviewAuditText::reason($event) }}</dd></div>
                                        @endif
                                    </dl>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="sf-empty-state">{{ __('review.no_events') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $events])
    </section>
@endsection
