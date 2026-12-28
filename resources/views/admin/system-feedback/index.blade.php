@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.feedback_title'))
@section('page_title', __('review.feedback_title'))

@section('content')
<div class="rv-page-header">
    <p class="rv-page-desc">{{ __('review.feedback_private') }}</p>
    <a class="adm-btn adm-btn-outline" href="{{ route('admin.system-feedback.inquiries') }}">Pesan Kontak</a>
</div>

<div class="rv-panel sf-panel">
    <form class="sf-filters" method="GET">
        <label>{{ __('review.status') }}<select class="adm-form-control" name="status">
            <option value="">{{ __('review.all_statuses') }}</option>
            @foreach(\App\Models\SystemFeedback::STATUSES as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ __('review.feedback_status.'.$status) }}</option>
            @endforeach
        </select></label>
        <label>{{ __('review.rating') }}<select class="adm-form-control" name="rating">
            <option value="">{{ __('review.all_ratings') }}</option>
            @for($rating = 1; $rating <= 5; $rating++)
                <option value="{{ $rating }}" @selected((int) ($filters['rating'] ?? 0) === $rating)>{{ $rating }}/5</option>
            @endfor
        </select></label>
        <label>{{ __('review.search') }}<input class="adm-form-control" type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}"></label>
        <label>{{ __('review.feedback_period') }}<select class="adm-form-control" name="month">
            <option value="">{{ __('review.all_periods') }}</option>
            @foreach($periods as $period)
                <option value="{{ $period }}" @selected(($filters['month'] ?? null) === $period)>
                    {{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $period, \App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('F Y') }}
                </option>
            @endforeach
        </select></label>
        <div class="sf-status sf-filter-actions">
            <button class="adm-btn adm-btn-primary" type="submit">{{ __('review.filter') }}</button>
            <a class="adm-btn adm-btn-outline" href="{{ route('admin.system-feedback.export', $filters) }}">{{ __('review.export') }}</a>
        </div>
    </form>
</div>

<section class="rv-panel sf-panel" aria-labelledby="sf-entries">
    <h2 id="sf-entries">{{ __('review.entries') }}</h2>
    <div class="adm-priority-list">
        <table class="bk-table adm-compact-table" role="table" aria-labelledby="sf-entries">
            <thead>
                <tr>
                    <th scope="col">{{ __('review.csv_date') }}</th>
                    <th scope="col">{{ __('review.rating') }}</th>
                    <th scope="col">{{ __('review.csv_feedback') }}</th>
                    <th scope="col">{{ __('review.status') }}</th>
                    <th scope="col">{{ __('review.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($feedback as $entry)
                    @php($tone = match ($entry->status) {
                        'new' => 'new',
                        'in_progress' => 'pending',
                        'resolved' => 'approved',
                        default => 'neutral',
                    })
                    <tr class="bk-row">
                        <td>
                            {{ $entry->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}
                            <div class="bk-code">{{ $entry->booking->booking_code }}</div>
                        </td>
                        <td>
                            @include('admin.partials.rating', ['rating' => $entry->rating])
                        </td>
                        <td class="adm-full-row sf-comment">{{ $entry->comment ?? __('review.no_comment') }}</td>
                        <td><span class="adm-badge adm-badge-{{ $tone }}">{{ __('review.feedback_status.'.$entry->status) }}</span></td>
                        <td class="adm-row-controls">
                            <div class="rv-action-menu">
                                <button type="button" class="rv-action-trigger" aria-expanded="false" aria-controls="feedback-actions-{{ $entry->id }}"
                                        aria-label="{{ __('review.update_status') }} · {{ $entry->booking->booking_code }}">
                                    {{ __('review.update_status') }} <i data-lucide="chevron-down" class="rv-action-chevron" aria-hidden="true"></i>
                                </button>
                                <form id="feedback-actions-{{ $entry->id }}" class="rv-action-dropdown rv-action-form" action="{{ route('admin.system-feedback.update', $entry) }}" method="POST" hidden>
                                    @csrf
                                    @method('PATCH')
                                    @foreach(\App\Models\SystemFeedback::STATUSES as $status)
                                        @continue($entry->status === $status)
                                        <button class="rv-action-item rv-action-item--default" type="submit" name="status" value="{{ $status }}">
                                            {{ __('review.feedback_change_to', ['status' => __('review.feedback_status.'.$status)]) }}
                                        </button>
                                    @endforeach
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="sf-empty-state">{{ __('review.no_feedback') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.pagination', ['paginator' => $feedback])
</section>

<section class="rv-panel sf-panel" aria-labelledby="sf-distribution">
    <h2 id="sf-distribution">{{ __('review.distribution') }}</h2>
    <div class="sf-summary-metrics">
        <p>{{ __('review.average') }}: <strong>{{ $average === null ? '—' : number_format($average, 1, app()->isLocale('id') ? ',' : '.') . '/5' }}</strong></p>
        <p>{{ __('review.total') }}: <strong>{{ $feedback->total() }}</strong></p>
    </div>
    <dl class="sf-distribution">
        @for($rating = 1; $rating <= 5; $rating++)
            <div><dt>{{ $rating }}/5</dt><dd>{{ $distribution->get($rating, 0) }}</dd></div>
        @endfor
    </dl>
    <details>
        <summary>{{ __('review.status_distribution') }}</summary>
        <ul>
            @foreach(\App\Models\SystemFeedback::STATUSES as $status)
                <li>{{ __('review.feedback_status.'.$status) }}: {{ $statuses->get($status, 0) }}</li>
            @endforeach
        </ul>
    </details>
    <details>
        <summary>{{ __('review.trend') }}</summary>
        <ul>
            @forelse($trend as $day)
                <li>{{ $day->day }} · {{ $day->total }} · {{ __('review.average') }}: {{ number_format($day->average, 1, app()->isLocale('id') ? ',' : '.') }}/5</li>
            @empty
                <li>{{ __('review.no_feedback') }}</li>
            @endforelse
        </ul>
    </details>
</section>

@endsection

@section('scripts')
    <script src="{{ asset('js/admin-row-actions.js') }}?v={{ hash_file('sha256', public_path('js/admin-row-actions.js')) }}" defer></script>
@endsection
