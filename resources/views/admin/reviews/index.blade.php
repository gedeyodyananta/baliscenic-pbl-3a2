@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('review.moderation_title'))
@section('page_title', __('review.moderation_title'))

@section('content')

{{-- Page header --}}
<div class="rv-page-header">
    <div>
        <p class="rv-page-desc">{{ __('review.moderation_help') }}</p>
    </div>
    <div class="rv-stats">
        <div class="rv-stat">
            <span class="rv-stat-val">{{ \App\Models\Review::count() }}</span>
            <span class="rv-stat-label">{{ __('review.total') }}</span>
        </div>
        <div class="rv-stat rv-stat--warn">
            <span class="rv-stat-val">{{ \App\Models\Review::pending()->count() }}</span>
            <span class="rv-stat-label">{{ __('app.review_moderation_pending') }}</span>
        </div>
        <div class="rv-stat rv-stat--ok">
            <span class="rv-stat-val">{{ \App\Models\Review::where('status', \App\Models\Review::STATUS_APPROVED)->count() }}</span>
            <span class="rv-stat-label">{{ __('app.review_moderation_approved') }}</span>
        </div>
    </div>
</div>

{{-- Tabs + filter --}}
<div class="rv-toolbar-wrap">
    <div class="rv-tabs">
        <a href="{{ route('admin.reviews.index', array_filter(['destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ !request('status') ? 'rv-tab--active' : '' }}">
            {{ __('review.all') }}
        </a>
        <a href="{{ route('admin.reviews.index', array_filter(['status' => \App\Models\Review::STATUS_PENDING, 'destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ request('status') === \App\Models\Review::STATUS_PENDING ? 'rv-tab--active' : '' }}">
            <span class="rv-tab-dot rv-tab-dot--warn"></span> {{ __('app.review_moderation_pending') }}
        </a>
        <a href="{{ route('admin.reviews.index', array_filter(['status' => \App\Models\Review::STATUS_APPROVED, 'destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ request('status') === \App\Models\Review::STATUS_APPROVED ? 'rv-tab--active' : '' }}">
            <span class="rv-tab-dot rv-tab-dot--ok"></span> {{ __('app.review_moderation_approved') }}
        </a>
        <a href="{{ route('admin.reviews.index', array_filter(['status' => 'rejected', 'destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ request('status') === 'rejected' ? 'rv-tab--active' : '' }}">{{ __('review.rejected') }}</a>
        <a href="{{ route('admin.reviews.index', array_filter(['status' => 'unpublished', 'destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ request('status') === 'unpublished' ? 'rv-tab--active' : '' }}">{{ __('review.unpublished_status') }}</a>
    </div>

    <form method="GET" action="{{ route('admin.reviews.index') }}" class="rv-filter-form">
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <div class="rv-filter-select-wrap">
            <i class="fa-solid fa-location-dot" style="font-size:11px;color:var(--adm-muted);"></i>
            <label for="reviewDestination" class="sr-only">{{ __('review.destination') }}</label>
            <select id="reviewDestination" name="destination_id" class="rv-filter-select" onchange="this.form.submit()">
                <option value="">{{ __('review.all_destinations') }}</option>
                @foreach($destinations as $dest)
                    <option value="{{ $dest->id }}" @selected((string) request('destination_id') === (string) $dest->id)>{{ $dest->name }}</option>
                @endforeach
            </select>
        </div>
        @if(request()->hasAny(['status', 'destination_id']))
            <a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-outline adm-btn-sm bk-filter-btn--clear"
               title="Hapus filter" aria-label="Hapus filter ulasan">
                <i class="fa-solid fa-xmark"></i> {{ __('review.reset') }}
            </a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="rv-panel">
    @if($reviews->isEmpty())
        <div class="rv-empty">
            <i class="fa-solid fa-star-half-stroke" style="font-size:32px;color:var(--adm-muted);display:block;margin-bottom:12px;"></i>
            <strong>{{ __('review.no_reviews') }}</strong>
        </div>
    @else
    <div class="bk-table-wrap adm-priority-list">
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
            @php $state = $review->moderationState(); @endphp
            <tr class="rv-row">
                <td>
                    <div class="rv-booking-code">{{ $review->booking?->booking_code ?? '—' }}</div>
                    <div class="rv-customer-name">{{ $review->booking?->user?->name ?? '—' }}</div>
                </td>
                <td>
                    <div class="rv-dest-name">{{ $review->destination?->name ?? '—' }}</div>
                </td>
                <td>
                    <div class="rv-stars">
                        @for($i=1;$i<=5;$i++)
                            <i class="fa-solid fa-star rv-star {{ $i <= $review->rating ? 'rv-star--filled' : 'rv-star--empty' }}"></i>
                        @endfor
                        <span class="rv-rating-num">{{ $review->rating }}.0</span>
                    </div>
                </td>
                <td class="rv-comment-cell">
                    {{ Str::limit($review->comment ?? '—', 60) }}
                </td>
                <td>
                    @if($state === 'rejected')
                        <span class="rv-badge rv-badge--rejected">{{ __('review.rejected') }}</span>
                        <p class="rv-rejection-reason">{{ $review->rejection_reason }}</p>
                    @elseif($state === 'pending')
                        <span class="rv-badge rv-badge--pending">
                            <span class="rv-badge-dot"></span> {{ __('app.review_moderation_pending') }}
                        </span>
                    @elseif($state === 'unpublished')
                        <span class="rv-badge rv-badge--unpublished">{{ __('review.unpublished_status') }}</span>
                    @else
                        <span class="rv-badge rv-badge--approved">
                            <span class="rv-badge-dot"></span> {{ __('app.review_moderation_approved') }}
                        </span>
                    @endif
                </td>
                <td class="rv-date-cell">{{ $review->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->format('d M Y') }}</td>
                <td>
                    <div class="rv-action-menu">
                        <button type="button" class="rv-action-trigger" aria-haspopup="true" aria-expanded="false"
                                aria-label="{{ __('review.action') }} untuk {{ $review->booking?->user?->name ?? $review->id }}">
                            Tindakan <i class="fa-solid fa-chevron-down rv-action-chevron" aria-hidden="true"></i>
                        </button>
                        <div class="rv-action-dropdown" role="menu" hidden>
                            {{-- Approve --}}
                            @if($state !== 'rejected' && $state !== 'approved')
                            <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="rv-action-form">
                                @csrf
                                <button type="submit" class="rv-btn rv-btn--approve" role="menuitem">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i> {{ __('review.approve') }}
                                </button>
                            </form>
                            @endif

                            {{-- Unpublish --}}
                            @if($state === 'approved')
                            <form method="POST" action="{{ route('admin.reviews.unpublish', $review) }}" class="rv-action-form">
                                @csrf
                                <button type="submit" class="rv-btn rv-btn--unpublish" role="menuitem">
                                    <i class="fa-solid fa-eye-slash" aria-hidden="true"></i> {{ __('review.unpublish') }}
                                </button>
                            </form>
                            @endif

                            {{-- Reject (expandable form) --}}
                            @if($state !== 'rejected')
                            <details class="rv-action-details">
                                <summary class="rv-action-item rv-action-item--default" role="menuitem">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i> {{ __('review.reject') }}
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
                                <summary class="rv-action-item rv-action-item--destructive" role="menuitem">
                                    <i class="fa-solid fa-ticket-slash" aria-hidden="true"></i> {{ __('review.revoke_reward') }}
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
                                <button type="submit" class="rv-action-item rv-action-item--destructive" role="menuitem">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i> {{ __('review.remove') }}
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
<script>
(function () {
    // Accessible Actions dropdown toggling
    function closeAll() {
        document.querySelectorAll('.rv-action-trigger[aria-expanded="true"]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', 'false');
            var dropdown = btn.nextElementSibling;
            if (dropdown) dropdown.hidden = true;
        });
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.rv-action-trigger');
        if (trigger) {
            e.stopPropagation();
            var isOpen = trigger.getAttribute('aria-expanded') === 'true';
            closeAll();
            if (!isOpen) {
                trigger.setAttribute('aria-expanded', 'true');
                var dropdown = trigger.nextElementSibling;
                if (dropdown) {
                    dropdown.hidden = false;
                    // Clamp to viewport
                    var rect = dropdown.getBoundingClientRect();
                    var vw = window.innerWidth;
                    if (rect.right > vw - 8) {
                        dropdown.style.right = '0';
                        dropdown.style.left = 'auto';
                    }
                }
            }
            return;
        }
        if (!e.target.closest('.rv-action-dropdown')) closeAll();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || document.getElementById('admConfirmModal')?.open) return;
        const trigger = document.querySelector('.rv-action-trigger[aria-expanded="true"]');
        if (!trigger) return;
        closeAll();
        trigger.focus();
    });
}());
</script>
@endsection
