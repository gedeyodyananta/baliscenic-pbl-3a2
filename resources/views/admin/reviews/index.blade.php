@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.moderation_title'))
@section('page_title', __('review.moderation_title'))

@section('content')

@php
    $reviewStates = [
        \App\Models\Review::STATUS_PENDING => ['pending', 'app.review_moderation_pending'],
        \App\Models\Review::STATUS_APPROVED => ['approved', 'app.review_moderation_approved'],
        'rejected' => ['cancelled', 'review.audit_state.rejected'],
        'unpublished' => ['neutral', 'review.unpublished_status'],
    ];
    $activeStatus = request('status');
@endphp

{{-- Page header --}}
<div class="rv-page-header">
    <div>
        <p class="rv-page-desc">{{ __('review.moderation_help') }}</p>
    </div>
    <div class="rv-stats">
        <div class="rv-stat">
            <span class="rv-stat-val">{{ $counts['total'] }}</span>
            <span class="rv-stat-label">{{ __('review.total') }}</span>
        </div>
        <div class="rv-stat rv-stat--warn">
            <span class="rv-stat-val">{{ $counts['pending'] }}</span>
            <span class="rv-stat-label">{{ __('app.review_moderation_pending') }}</span>
        </div>
        <div class="rv-stat rv-stat--ok">
            <span class="rv-stat-val">{{ $counts['approved'] }}</span>
            <span class="rv-stat-label">{{ __('app.review_moderation_approved') }}</span>
        </div>
    </div>
</div>

{{-- Tabs + filter --}}
<div class="rv-toolbar-wrap">
    <div class="rv-tabs">
        <a href="{{ route('admin.reviews.index', array_filter(['destination_id' => request('destination_id')])) }}"
           @class(['rv-tab', 'rv-tab--active' => !$activeStatus]) @if(!$activeStatus) aria-current="page" @endif>
            {{ __('review.all') }}
        </a>
        @foreach($reviewStates as $status => [$tone, $label])
            <a href="{{ route('admin.reviews.index', array_filter(['status' => $status, 'destination_id' => request('destination_id')])) }}"
               @class(['rv-tab', 'rv-tab--active' => $activeStatus === $status]) @if($activeStatus === $status) aria-current="page" @endif>
                <span class="rv-tab-dot adm-badge-{{ $tone }}" aria-hidden="true"></span> {{ __($label) }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.reviews.index') }}" class="rv-filter-form">
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <div class="rv-filter-select-wrap">
            <i data-lucide="map-pin" style="font-size:11px;color:var(--adm-muted);"></i>
            <label for="reviewDestination" class="sr-only">{{ __('review.destination') }}</label>
            <select id="reviewDestination" name="destination_id" class="rv-filter-select" data-submit-filter>
                <option value="">{{ __('review.all_destinations') }}</option>
                @foreach($destinations as $dest)
                    <option value="{{ $dest->id }}" @selected((string) request('destination_id') === (string) $dest->id)>{{ $dest->name }}</option>
                @endforeach
            </select>
        </div>
        <noscript><button type="submit" class="adm-btn adm-btn-outline adm-btn-sm">{{ __('review.filter') }}</button></noscript>
        @if(request()->hasAny(['status', 'destination_id']))
            <a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-outline adm-btn-sm bk-filter-btn--clear"
               title="Hapus filter" aria-label="Hapus filter ulasan">
                <i data-lucide="x"></i> {{ __('review.reset') }}
            </a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="rv-panel">
    @if($reviews->isEmpty())
        <div class="rv-empty">
            <i data-lucide="star-half" style="font-size:32px;color:var(--adm-muted);display:block;margin-bottom:12px;"></i>
            <strong>{{ __('review.no_reviews') }}</strong>
        </div>
    @else
    <div class="bk-table-wrap adm-priority-list adm-sticky-actions">
    <table class="rv-table" role="table">
        <thead>
            <tr>
                @foreach(['customer', 'destination', 'rating', 'comment', 'status', 'date', 'action'] as $column)
                    <th scope="col">{{ __('review.'.$column) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($reviews as $review)
            @php
                $state = $review->moderationState();
                [$tone, $label] = $reviewStates[match ($state) {
                    'pending' => \App\Models\Review::STATUS_PENDING,
                    'approved' => \App\Models\Review::STATUS_APPROVED,
                    default => $state,
                }];
                $comment = $review->comment ?? '—';
                $preview = Str::limit($comment, 60);
            @endphp
            <tr class="rv-row">
                <td>
                    <div class="rv-booking-code">{{ $review->booking?->booking_code ?? '—' }}</div>
                    <div class="rv-customer-name">{{ $review->booking?->user?->name ?? '—' }}</div>
                </td>
                <td>
                    <div class="rv-dest-name">{{ $review->destination?->name ?? '—' }}</div>
                </td>
                <td>
                    @include('admin.partials.rating', ['rating' => $review->rating])
                </td>
                <td class="rv-comment-cell">
                    @if($review->rejection_reason || $comment !== $preview)
                        <p>{{ $preview }}</p>
                        <details class="adm-row-details">
                            <summary>{{ __('review.review_details') }}</summary>
                            @if($comment !== $preview)
                                <p>{{ $comment }}</p>
                            @endif
                            @if($review->rejection_reason)
                                <p><strong>{{ __('review.rejection_reason') }}</strong><br>{{ $review->rejection_reason }}</p>
                            @endif
                        </details>
                    @else
                        {{ $comment }}
                    @endif
                </td>
                <td><span class="adm-badge adm-badge-{{ $tone }}">{{ __($label) }}</span></td>
                <td class="rv-date-cell">{{ $review->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y') }}</td>
                <td>
                    <div class="rv-action-menu">
                        <button type="button" class="rv-action-trigger" aria-expanded="false" aria-controls="review-actions-{{ $review->id }}"
                                aria-label="{{ __('review.action') }} untuk {{ $review->booking?->user?->name ?? $review->id }}">
                            Tindakan <i data-lucide="chevron-down" class="rv-action-chevron" aria-hidden="true"></i>
                        </button>
                        <div id="review-actions-{{ $review->id }}" class="rv-action-dropdown" hidden>
                            {{-- Approve --}}
                            @if($state !== 'rejected' && $state !== 'approved')
                            <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="rv-action-form">
                                @csrf
                                <button type="submit" class="rv-btn rv-btn--approve">
                                    <i data-lucide="check" aria-hidden="true"></i> {{ __('review.approve') }}
                                </button>
                            </form>
                            @endif

                            {{-- Unpublish --}}
                            @if($state === 'approved')
                            <form method="POST" action="{{ route('admin.reviews.unpublish', $review) }}" class="rv-action-form">
                                @csrf
                                <button type="submit" class="rv-btn rv-btn--unpublish">
                                    <i data-lucide="eye-off" aria-hidden="true"></i> {{ __('review.unpublish') }}
                                </button>
                            </form>
                            @endif

                            {{-- Reject (expandable form) --}}
                            @if($state !== 'rejected')
                            <details class="rv-action-details">
                                <summary class="rv-action-item rv-action-item--default">
                                    <i data-lucide="x" aria-hidden="true"></i> {{ __('review.reject') }}
                                </summary>
                                <form method="POST" action="{{ route('admin.reviews.reject', $review) }}" class="rv-reject-form">
                                    @csrf
                                    <label for="reason-{{ $review->id }}" class="rv-reject-label">{{ __('review.rejection_reason') }}</label>
                                    <textarea class="adm-form-control rv-reject-textarea" id="reason-{{ $review->id }}" name="reason" required maxlength="1000" rows="2"></textarea>
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline rv-reject-submit">{{ __('review.reject') }}</button>
                                </form>
                            </details>
                            @endif

                            {{-- Revoke reward --}}
                            @if(($voucher = $review->rewardVoucher) && $voucher->isAvailable())
                            <div class="rv-action-divider" role="separator"></div>
                            <details class="rv-action-details">
                                <summary class="rv-action-item rv-action-item--destructive">
                                    <i data-lucide="ticket" aria-hidden="true"></i> {{ __('review.revoke_reward') }}
                                </summary>
                                <form method="POST" action="{{ route('admin.review-rewards.revoke', $voucher) }}"
                                      data-confirm-message="{{ __('review.revoke_help') }}" data-confirm-action="{{ __('review.revoke_reward') }}"
                                      onsubmit="admConfirmSubmit(event, this.dataset.confirmMessage, this.dataset.confirmAction)"
                                      class="rv-reject-form">
                                    @csrf
                                    <label for="revocation-category-{{ $review->id }}" class="rv-reject-label">{{ __('review.report_category') }}</label>
                                    <select id="revocation-category-{{ $review->id }}" class="adm-form-control" name="category" required>
                                        <option value="spam">{{ __('review.spam_confirmed') }}</option>
                                        <option value="fraud">{{ __('review.fraud_confirmed') }}</option>
                                    </select>
                                    <label for="revocation-reason-{{ $review->id }}" class="rv-reject-label">{{ __('review.revoke_reason') }}</label>
                                    <textarea id="revocation-reason-{{ $review->id }}" class="adm-form-control rv-reject-textarea" name="reason" maxlength="1000" required rows="2"></textarea>
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline rv-reject-submit">{{ __('review.revoke_reward') }}</button>
                                </form>
                            </details>
                            @endif

                            {{-- Delete --}}
                            <div class="rv-action-divider" role="separator"></div>
                            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}"
                                  data-confirm-message="{{ __('review.remove_help') }}" data-confirm-action="{{ __('review.remove') }}"
                                  onsubmit="admConfirmSubmit(event, this.dataset.confirmMessage, this.dataset.confirmAction)"
                                  class="rv-action-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rv-action-item rv-action-item--destructive">
                                    <i data-lucide="trash-2" aria-hidden="true"></i> {{ __('review.remove') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>

    @if($reviews->hasPages())
        @include('admin.partials.pagination', ['paginator' => $reviews])
    @endif
    @endif
</div>

@endsection

@section('scripts')
    <script src="{{ asset('js/admin-row-actions.js') }}?v={{ hash_file('sha256', public_path('js/admin-row-actions.js')) }}" defer></script>
@endsection
