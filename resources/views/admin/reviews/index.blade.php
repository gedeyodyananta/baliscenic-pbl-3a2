@extends('layouts.admin')
@section('title', 'Reviews')
@section('page_title', 'Review Moderation')

@section('styles')
<style>
.rv-tabs-row { display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap; }
.rv-tab {
    padding:8px 16px; border-radius:8px; border:1.5px solid #e0e7dc;
    background:#fff; color:#6b7c72; font-size:13px; font-weight:600;
    text-decoration:none; transition:background-color .15s ease, color .15s ease, border-color .15s ease;
}
.rv-tab:hover { background:#f0f2ee; }
.rv-tab.rv-tab-active { background:#123C24; color:#fff; border-color:#123C24; }
.rv-toolbar { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; align-items:center; }
.rv-toolbar-select {
    padding:8px 14px; border-radius:9px; border:1.5px solid #e0e7dc;
    background:#fff; font-size:13px; color:#374151; outline:none; cursor:pointer;
}
</style>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Approve or unpublish visitor reviews before they appear on public destination pages.</p>
    </div>
</div>

<div class="rv-tabs-row">
    <a href="{{ route('admin.reviews.index', array_filter(['destination_id' => request('destination_id')])) }}"
       class="rv-tab {{ !request('status') ? 'rv-tab-active' : '' }}">All</a>
    <a href="{{ route('admin.reviews.index', array_filter(['status' => \App\Models\Review::STATUS_PENDING, 'destination_id' => request('destination_id')])) }}"
       class="rv-tab {{ request('status') === \App\Models\Review::STATUS_PENDING ? 'rv-tab-active' : '' }}">Pending</a>
    <a href="{{ route('admin.reviews.index', array_filter(['status' => \App\Models\Review::STATUS_APPROVED, 'destination_id' => request('destination_id')])) }}"
       class="rv-tab {{ request('status') === \App\Models\Review::STATUS_APPROVED ? 'rv-tab-active' : '' }}">Approved</a>
</div>

<form method="GET" class="rv-toolbar">
    @if(request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}">
    @endif
    <select name="destination_id" class="rv-toolbar-select" onchange="this.form.submit()">
        <option value="">All Destinations</option>
        @foreach($destinations as $dest)
            <option value="{{ $dest->id }}" @selected((string) request('destination_id') === (string) $dest->id)>{{ $dest->name }}</option>
        @endforeach
    </select>
    @if(request()->hasAny(['status', 'destination_id']))
        <a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">Reset</a>
    @endif
</form>

<div class="bk-table-panel">
    <div class="bk-table-wrap">
        <table class="bk-table">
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
                @forelse($reviews as $review)
                <tr class="bk-row">
                    <td>
                        <div class="bk-visitor-name">{{ $review->booking?->booking_code ?? '-' }}</div>
                        <div class="bk-visitor-email">{{ $review->booking?->user?->name ?? '-' }}</div>
                    </td>
                    <td>{{ $review->destination?->name ?? '-' }}</td>
                    <td>
                        <span style="display:flex;gap:2px;">
                            @for($i=1;$i<=5;$i++)
                                <i class="fa-solid fa-star" style="font-size:11px;color:{{ $i <= $review->rating ? '#f59e0b' : '#d1d5db' }};"></i>
                            @endfor
                        </span>
                    </td>
                    <td style="max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $review->comment ?? '-' }}</td>
                    <td>
                        <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                            background:{{ $review->status === \App\Models\Review::STATUS_APPROVED ? '#d1fae5' : '#fef3cd' }};
                            color:{{ $review->status === \App\Models\Review::STATUS_APPROVED ? '#065f46' : '#92400e' }};">
                            {{ ucfirst($review->status) }}
                        </span>
                    </td>
                    <td>{{ $review->created_at->format('d M Y') }}</td>
                    <td>
                        @if($review->status === \App\Models\Review::STATUS_PENDING)
                            <form method="POST" action="{{ route('admin.reviews.approve', $review->id) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="adm-btn adm-btn-sm" style="background:#059669;color:white;border:none;">Approve</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.reviews.reject', $review->id) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline">Unpublish</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center;padding:40px;color:var(--adm-text-muted);">No reviews yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($reviews->hasPages())
        <div style="padding:16px 20px;border-top:1px solid var(--adm-border);">
            {{ $reviews->links() }}
        </div>
    @endif
</div>
@endsection
