@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.reports'))
@section('page_title', __('review.reports'))
@section('content')
    <section class="rv-panel sf-panel">
        <form method="GET" class="sf-status sf-report-filter">
            <label for="report-status">{{ __('review.status') }}</label>
            <select id="report-status" name="status" class="adm-form-control">
                @foreach(['pending', 'resolved', 'dismissed'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ __('review.report_status.'.$option) }}</option>
                @endforeach
            </select>
            <button type="submit" class="adm-btn adm-btn-primary">{{ __('review.filter') }}</button>
        </form>
        @forelse($reports as $report)
            <article class="sf-entry">
                <h2>{{ $report->review->destination?->localizedName() }} · {{ __('review.category.'.$report->category) }}</h2>
                @php $snapshot = $report->review_snapshot; @endphp
                <p>{{ __('review.review_text') }} ({{ $snapshot['rating'] ?? $report->review->rating }}/5):
                    {{ $snapshot === null ? $report->review->comment : $snapshot['comment'] }}</p>
                @if($report->comment)<p>{{ __('review.report_detail') }}: {{ $report->comment }}</p>@endif
                @if($report->status === 'pending')
                    <form method="POST" action="{{ route('admin.review-reports.update', $report) }}" class="sf-entry">
                        @csrf
                        @method('PATCH')
                        <label>
                            {{ __('review.report_decision') }}
                            <select name="status" class="adm-form-control" required>
                                <option value="resolved">{{ __('review.report_status.resolved') }}</option>
                                <option value="dismissed">{{ __('review.report_status.dismissed') }}</option>
                            </select>
                        </label>
                        <label>{{ __('review.decision_reason') }}<textarea class="adm-form-control" name="reason" maxlength="1000" required></textarea></label>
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
