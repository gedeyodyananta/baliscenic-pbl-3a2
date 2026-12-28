@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.reports'))
@section('page_title', __('review.reports'))
@section('content')
    <section class="rv-panel sf-panel">
        @if($status === \App\Models\ReviewReport::LEGACY_RESOLVED)
            <h2>{{ __('review.report_status.resolved') }}</h2>
            <p>{{ __('review.report_history_help') }}</p>
            <p><a class="adm-btn adm-btn-outline adm-btn-sm" href="{{ route('admin.review-reports.index', [], false) }}">{{ __('review.report_back_to_pending') }}</a></p>
        @else
            <form method="GET" action="{{ route('admin.review-reports.index', [], false) }}" class="sf-status sf-report-filter">
                <label for="report-status">{{ __('review.status') }}</label>
                <select id="report-status" name="status" class="adm-form-control" data-submit-filter>
                    @foreach(\App\Models\ReviewReport::PRIMARY_STATUSES as $option)
                        <option value="{{ $option }}" @selected($status === $option)>{{ __('review.report_status.'.$option) }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="adm-btn adm-btn-primary">{{ __('review.filter') }}</button></noscript>
            </form>
            @if($hasHistory)
                <p><a class="adm-btn adm-btn-outline adm-btn-sm" href="{{ route('admin.review-reports.index', ['status' => \App\Models\ReviewReport::LEGACY_RESOLVED], false) }}">{{ __('review.report_history_link') }}</a></p>
            @endif
        @endif
        @forelse($reports as $report)
            <article class="sf-entry">
                <h2>{{ $report->review->destination?->localizedName() }} · {{ __('review.category.'.$report->category) }}</h2>
                <p>{{ __('review.report_status_label') }} <strong>{{ __('review.report_status.'.$report->status) }}</strong>
                    · {{ __('review.review_publication_label') }}
                    <strong>{{ __('review.audit_state.'.($report->review->trashed() ? 'removed' : $report->review->moderationState())) }}</strong>
                </p>
                @php $snapshot = $report->review_snapshot; @endphp
                <p>{{ __('review.review_text') }} ({{ $snapshot['rating'] ?? $report->review->rating }}/5):
                    {{ $snapshot === null ? $report->review->comment : $snapshot['comment'] }}</p>
                @if($report->comment)<p>{{ __('review.report_detail') }}: {{ $report->comment }}</p>@endif
                @if($report->status === \App\Models\ReviewReport::PENDING)
                    <form method="POST" action="{{ route('admin.review-reports.update', $report, false) }}" class="sf-entry"
                          data-confirm-accept="{{ __('review.report_confirm_accept') }}"
                          data-confirm-action="{{ __('review.save') }}"
                          onsubmit="if (this.elements.status.value === 'accepted') admConfirmSubmit(event, this.dataset.confirmAccept, this.dataset.confirmAction)">
                        @csrf
                        @method('PATCH')
                        <label>
                            {{ __('review.report_decision') }}
                            <select name="status" class="adm-form-control" required>
                                <option value="">{{ __('review.report_choose_decision') }}</option>
                                @foreach(\App\Models\ReviewReport::DECISIONS as $decision)
                                    <option value="{{ $decision }}" @selected(old('status') === $decision && old('report_id') == $report->id)>{{ __('review.report_status.'.$decision) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <p>{{ __('review.report_decision_help') }}</p>
                        <input type="hidden" name="report_id" value="{{ $report->id }}">
                        <label>{{ __('review.decision_reason') }}<textarea class="adm-form-control" name="reason" maxlength="1000" required>{{ old('report_id') == $report->id ? old('reason') : '' }}</textarea></label>
                        @if(old('report_id') == $report->id && $errors->any())
                            <p class="adm-field-error" role="alert">{{ $errors->first() }}</p>
                        @endif
                        <button type="submit" class="adm-btn adm-btn-primary">{{ __('review.save') }}</button>
                    </form>
                @else
                    <p>{{ __('review.decision_reason') }}: {{ $report->resolution_reason }}</p>
                @endif
            </article>
        @empty
            <p class="sf-empty-state">{{ __('review.no_reports') }}</p>
        @endforelse
        @include('admin.partials.pagination', ['paginator' => $reports])
    </section>
@endsection
