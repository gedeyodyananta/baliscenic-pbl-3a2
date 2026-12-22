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
        <label>{{ __('review.website_rating') }}<select class="adm-form-control" name="rating">
            <option value="">{{ __('review.all_ratings') }}</option>
            @for($rating = 1; $rating <= 5; $rating++)
                <option value="{{ $rating }}" @selected((int) ($filters['rating'] ?? 0) === $rating)>{{ $rating }}/5</option>
            @endfor
        </select></label>
        <label>{{ __('review.search') }}<input class="adm-form-control" type="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}"></label>
        <label>{{ __('review.from_date') }}<input class="adm-form-control" type="date" name="from" lang="id" value="{{ $filters['from'] ?? '' }}"></label>
        <label>{{ __('review.to_date') }}<input class="adm-form-control" type="date" name="to" lang="id" value="{{ $filters['to'] ?? '' }}"></label>
        <div class="sf-status sf-filter-actions">
            <button class="adm-btn adm-btn-primary" type="submit">{{ __('review.filter') }}</button>
            <a class="adm-btn adm-btn-outline" href="{{ route('admin.system-feedback.export', $filters) }}">{{ __('review.export') }}</a>
        </div>
    </form>
</div>

<section class="rv-panel sf-panel" aria-labelledby="sf-entries">
    <h2 id="sf-entries">{{ __('review.entries') }}</h2>
    @forelse($feedback as $entry)
        <article class="sf-entry">
            <p class="sf-entry-meta"><strong>{{ $entry->rating }}/5</strong> · {{ $entry->booking->booking_code }} · {{ $entry->updated_at->timezone(\App\Support\BaliTime::TIMEZONE)->translatedFormat('d M Y, H:i') }} WITA</p>
            <p class="sf-comment">{{ $entry->comment ?? __('review.no_comment') }}</p>
            <form class="sf-status" action="{{ route('admin.system-feedback.update', $entry) }}" method="POST">
                @csrf
                @method('PATCH')
                <select class="adm-form-control" name="status" aria-label="{{ __('review.status') }} · {{ $entry->booking->booking_code }}">
                    @foreach(\App\Models\SystemFeedback::STATUSES as $status)
                        <option value="{{ $status }}" @selected($entry->status === $status)>{{ __('review.feedback_status.'.$status) }}</option>
                    @endforeach
                </select>
                <button class="adm-btn adm-btn-outline" type="submit">{{ __('review.update_status') }}</button>
            </form>
        </article>
    @empty
        <p class="sf-empty-state">{{ __('review.no_feedback') }}</p>
    @endforelse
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
