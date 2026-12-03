@extends('layouts.admin')
@section('title', 'Reviews')
@section('page_title', 'Review Moderation')

@section('content')

{{-- Flash --}}
@if(session('success'))
<div class="rv-flash rv-flash--success">
    <i class="fa-solid fa-circle-check"></i>
    {{ session('success') }}
    <button onclick="this.parentElement.remove()" class="rv-flash-close">&times;</button>
</div>
@endif

{{-- Page header --}}
<div class="rv-page-header">
    <div>
        <p class="rv-eyebrow">
            <i class="fa-solid fa-star" style="color:var(--adm-accent);margin-right:4px;"></i>
            Content Moderation
        </p>
        <h2 class="rv-page-title">Review Moderation</h2>
        <p class="rv-page-desc">Approve or unpublish visitor reviews before they appear on public destination pages.</p>
    </div>
    <div class="rv-stats">
        <div class="rv-stat">
            <span class="rv-stat-val">{{ \App\Models\Review::count() }}</span>
            <span class="rv-stat-label">Total</span>
        </div>
        <div class="rv-stat rv-stat--warn">
            <span class="rv-stat-val">{{ \App\Models\Review::where('status', \App\Models\Review::STATUS_PENDING)->count() }}</span>
            <span class="rv-stat-label">Pending</span>
        </div>
        <div class="rv-stat rv-stat--ok">
            <span class="rv-stat-val">{{ \App\Models\Review::where('status', \App\Models\Review::STATUS_APPROVED)->count() }}</span>
            <span class="rv-stat-label">Approved</span>
        </div>
    </div>
</div>

{{-- Tabs + filter --}}
<div class="rv-toolbar-wrap">
    <div class="rv-tabs">
        <a href="{{ route('admin.reviews.index', array_filter(['destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ !request('status') ? 'rv-tab--active' : '' }}">
            All
        </a>
        <a href="{{ route('admin.reviews.index', array_filter(['status' => \App\Models\Review::STATUS_PENDING, 'destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ request('status') === \App\Models\Review::STATUS_PENDING ? 'rv-tab--active' : '' }}">
            <span class="rv-tab-dot rv-tab-dot--warn"></span> Pending
        </a>
        <a href="{{ route('admin.reviews.index', array_filter(['status' => \App\Models\Review::STATUS_APPROVED, 'destination_id' => request('destination_id')])) }}"
           class="rv-tab {{ request('status') === \App\Models\Review::STATUS_APPROVED ? 'rv-tab--active' : '' }}">
            <span class="rv-tab-dot rv-tab-dot--ok"></span> Approved
        </a>
    </div>

    <form method="GET" action="{{ route('admin.reviews.index') }}" class="rv-filter-form">
        @if(request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <div class="rv-filter-select-wrap">
            <i class="fa-solid fa-location-dot" style="font-size:11px;color:var(--adm-muted);"></i>
            <select name="destination_id" class="rv-filter-select" onchange="this.form.submit()">
                <option value="">All Destinations</option>
                @foreach($destinations as $dest)
                    <option value="{{ $dest->id }}" @selected((string) request('destination_id') === (string) $dest->id)>{{ $dest->name }}</option>
                @endforeach
            </select>
        </div>
        @if(request()->hasAny(['status', 'destination_id']))
            <a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-outline adm-btn-sm" style="color:#dc2626;">
                <i class="fa-solid fa-xmark"></i> Reset
            </a>
        @endif
    </form>
</div>

{{-- Table --}}
<div class="rv-panel">
    @if($reviews->isEmpty())
        <div class="rv-empty">
            <i class="fa-solid fa-star-half-stroke" style="font-size:32px;color:var(--adm-muted);display:block;margin-bottom:12px;"></i>
            <strong>No reviews found.</strong>
            <p style="font-size:13px;color:var(--adm-muted);margin-top:4px;">Try adjusting your filters.</p>
        </div>
    @else
    <table class="rv-table">
        <thead>
            <tr>
                <th>Customer</th>
                <th>Destination</th>
                <th>Rating</th>
                <th>Comment</th>
                <th>Status</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reviews as $review)
            @php $isPending = $review->status === \App\Models\Review::STATUS_PENDING; @endphp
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
                    @if($isPending)
                        <span class="rv-badge rv-badge--pending">
                            <span class="rv-badge-dot"></span> Pending
                        </span>
                    @else
                        <span class="rv-badge rv-badge--approved">
                            <span class="rv-badge-dot"></span> Approved
                        </span>
                    @endif
                </td>
                <td class="rv-date-cell">{{ $review->created_at->format('d M Y') }}</td>
                <td>
                    <div class="rv-actions">
                        {{-- Approve / Unpublish --}}
                        <form method="POST" action="{{ route($isPending ? 'admin.reviews.approve' : 'admin.reviews.reject', $review) }}">
                            @csrf
                            @if($isPending)
                                <button type="submit" class="rv-btn rv-btn--approve">
                                    <i class="fa-solid fa-check"></i> Approve
                                </button>
                            @else
                                <button type="submit" class="rv-btn rv-btn--unpublish">
                                    <i class="fa-solid fa-eye-slash"></i> Unpublish
                                </button>
                            @endif
                        </form>

                        {{-- Delete (custom modal) --}}
                        <button type="button"
                                class="rv-btn rv-btn--delete"
                                onclick="openDeleteReview({{ $review->id }}, '{{ addslashes($review->booking?->user?->name ?? 'this review') }}')">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($reviews->hasPages())
        @include('admin.partials.pagination', ['paginator' => $reviews])
    @endif
    @endif
</div>

{{-- Delete Confirmation Modal --}}
<div id="rvDeleteModal" class="rv-modal-backdrop" style="display:none;">
    <div class="rv-modal-box">
        <div class="rv-modal-icon">
            <i class="fa-solid fa-triangle-exclamation" style="color:#dc2626;font-size:20px;"></i>
        </div>
        <h3 class="rv-modal-title">Delete Review?</h3>
        <p class="rv-modal-body">
            You are about to permanently delete the review by
            <strong id="rvDeleteName"></strong>.
            This action cannot be undone.
        </p>
        <div class="rv-modal-actions">
            <button type="button" onclick="closeDeleteReview()" class="adm-btn adm-btn-outline">Cancel</button>
            <form id="rvDeleteForm" method="POST" style="margin:0;">
                @csrf
                @method('DELETE')
                <button type="submit" class="rv-btn-del-confirm">
                    <i class="fa-solid fa-trash"></i> Yes, Delete
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
function openDeleteReview(id, name) {
    document.getElementById('rvDeleteName').textContent = name;
    document.getElementById('rvDeleteForm').action = '/admin/ulasan/' + id;
    document.getElementById('rvDeleteModal').style.display = 'flex';
}
function closeDeleteReview() {
    document.getElementById('rvDeleteModal').style.display = 'none';
}
document.getElementById('rvDeleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteReview();
});
</script>
@endsection
