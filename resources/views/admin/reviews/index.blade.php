@extends('layouts.admin')
@section('title', 'Review Moderation — Bali SCENIC')
@section('page_title', 'Review Moderation')
@section('top_actions')
    <a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-primary adm-btn-sm">
        <i class="fa-solid fa-star"></i> Kelola Reviews
    </a>
@endsection

@section('styles')
<style>
  height:64px; background:#fff; border-bottom:1.5px solid #e8ede6;
  display:flex; align-items:center; padding:0 28px; gap:16px;
  position:sticky; top:0; z-index:100;
}
.rv-topbar-search {
  flex:1; max-width:360px; display:flex; align-items:center; gap:10px;
  background:#f8faf7; border:1.5px solid #e0e7dc; border-radius:10px;
  padding:8px 14px;
}
.rv-topbar-search input {
  border:none; background:transparent; outline:none; font-size:13px;
  color:#2d3a30; width:100%;
}
.rv-topbar-search input::placeholder { color:#9aab96; }
.rv-topbar-center {
  flex:1; display:flex; align-items:center; justify-content:center; gap:20px;
}
.rv-live-sync {
  display:flex; align-items:center; gap:7px; font-size:12px;
  color:#15803d; font-weight:600;
}
.rv-live-dot {
  width:8px; height:8px; border-radius:50%; background:#22c55e;
  box-shadow:0 0 0 2px #dcfce7; animation:rvpulse 2s infinite;
}
@keyframes rvpulse {
  0%,100% { box-shadow:0 0 0 2px #dcfce7; }
  50% { box-shadow:0 0 0 5px #bbf7d0; }
}
.rv-view-public {
  font-size:12px; color:#123C24; font-weight:600;
  text-decoration:none; padding:5px 12px; border-radius:7px;
  border:1.5px solid #d1fae5; background:#f0fdf4;
}
.rv-view-public:hover { background:#123C24; color:#fff; }
.rv-topbar-right { display:flex; align-items:center; gap:12px; }
.rv-bell {
  width:36px; height:36px; border-radius:9px; border:1.5px solid #e0e7dc;
  background:#f8faf7; display:flex; align-items:center; justify-content:center;
  cursor:pointer; color:#6b7c72; font-size:16px;
}
.rv-avatar {
  width:36px; height:36px; border-radius:50%; background:#123C24;
  display:flex; align-items:center; justify-content:center;
  color:#fff; font-size:14px; font-weight:700; cursor:pointer;
}

/* ── Page wrapper ── */
.rv-page { background:#f0f2ee; min-height:calc(100vh - 57px); padding:24px 28px; }

/* ── Page Header ── */
.rv-breadcrumb {
  font-size:11px; font-weight:700; letter-spacing:.08em;
  color:#9aab96; text-transform:uppercase; display:flex;
  align-items:center; gap:8px; margin-bottom:8px;
}
.rv-breadcrumb-dot { width:7px; height:7px; border-radius:50%; background:#d4a853; flex-shrink:0; }
.rv-header-row {
  display:flex; align-items:flex-start; justify-content:space-between;
  margin-bottom:20px; gap:20px; flex-wrap:wrap;
}
.rv-header-left {}
.rv-title-row { display:flex; align-items:center; gap:12px; margin-bottom:6px; }
.rv-page-title { font-size:30px; font-weight:800; color:#123C24; font-family:var(--adm-font-serif); margin:0; }
.rv-pending-badge {
  background:#dcfce7; color:#15803d; border-radius:20px;
  padding:4px 12px; font-size:12px; font-weight:700;
}
.rv-subtitle { font-size:13px; color:#6b7c72; max-width:600px; line-height:1.6; }
.rv-header-stats { display:flex; gap:12px; flex-wrap:wrap; }
.rv-stat-pill {
  background:#fff; border:1.5px solid #e8ede6; border-radius:10px;
  padding:12px 18px; display:flex; flex-direction:column; gap:3px; min-width:160px;
}
.rv-stat-pill-label { font-size:10px; font-weight:700; color:#9aab96; text-transform:uppercase; letter-spacing:.08em; }
.rv-stat-pill-val { font-size:14px; font-weight:700; color:#123C24; display:flex; align-items:center; gap:7px; }
.rv-stat-green-dot { width:8px; height:8px; border-radius:50%; background:#22c55e; flex-shrink:0; }

/* ── Filter Tabs ── */
.rv-tabs-row { display:flex; gap:4px; margin-bottom:14px; flex-wrap:wrap; }
.rv-tab {
  padding:8px 16px; border-radius:8px; border:1.5px solid #e0e7dc;
  background:#fff; color:#6b7c72; font-size:13px; font-weight:600;
  cursor:pointer; transition:all .15s;
}
.rv-tab:hover { background:#f0f2ee; }
.rv-tab.rv-tab-active { background:#123C24; color:#fff; border-color:#123C24; }

/* ── Filter toolbar ── */
.rv-toolbar {
  display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; align-items:center;
}
.rv-toolbar-search {
  flex:1; min-width:200px; display:flex; align-items:center; gap:8px;
  background:#fff; border:1.5px solid #e0e7dc; border-radius:9px; padding:8px 14px;
}
.rv-toolbar-search input {
  border:none; outline:none; background:transparent; font-size:13px; color:#2d3a30; width:100%;
}
.rv-toolbar-search input::placeholder { color:#9aab96; }
.rv-toolbar-select {
  padding:8px 14px; border-radius:9px; border:1.5px solid #e0e7dc;
  background:#fff; font-size:13px; color:#374151; outline:none; cursor:pointer;
}

/* ── Two-column layout ── */
.rv-layout { display:grid; grid-template-columns:1fr 320px; gap:20px; align-items:start; }
@media(max-width:1100px) { .rv-layout { grid-template-columns:1fr; } }

/* ── Table Panel ── */
.rv-table-panel {
  background:#fff; border-radius:12px; overflow:hidden;
  box-shadow:0 2px 16px rgba(18,60,36,0.07);
}
.rv-table { width:100%; border-collapse:collapse; }
.rv-table th {
  background:#f8faf7; padding:11px 14px; text-align:left;
  font-size:11px; font-weight:700; color:#9aab96;
  letter-spacing:.07em; text-transform:uppercase;
  border-bottom:1.5px solid #e8ede6; white-space:nowrap;
}
.rv-table td {
  padding:14px 14px; border-bottom:1px solid #f3f4f6;
  vertical-align:middle; font-size:13px;
}
.rv-table tr:last-child td { border-bottom:none; }
.rv-row { cursor:pointer; transition:background .1s; }
.rv-row:hover td { background:#f8faf7; }
.rv-row.selected td { background:#f0fdf4; }
.rv-row.selected td:first-child { border-left:3px solid #15803d; }

.rv-customer-name { font-size:13px; font-weight:700; color:#123C24; }
.rv-customer-email { font-size:11px; color:#9aab96; margin-top:2px; }

.rv-dest-name { font-size:13px; font-weight:600; color:#15803d; }
.rv-dest-loc { font-size:11px; color:#9aab96; margin-top:2px; }

.rv-booking-ref { font-size:12px; font-weight:600; color:#15803d; font-family:var(--adm-font-mono); }

.rv-stars { color:#f59e0b; font-size:13px; letter-spacing:1px; }
.rv-rating-val { font-size:11px; color:#6b7c72; margin-left:4px; }

.rv-excerpt { font-size:12px; color:#6b7c72; font-style:italic; max-width:260px; }

.rv-badge {
  display:inline-block; border-radius:20px; padding:3px 10px;
  font-size:11px; font-weight:600;
}
.rv-badge-pending  { background:#fef3c7; color:#b45309; }
.rv-badge-approved { background:#dcfce7; color:#15803d; }
.rv-badge-flagged  { background:#fee2e2; color:#991b1b; }

.rv-empty { text-align:center; padding:40px; color:#9aab96; font-size:14px; }

/* ── Dossier Panel ── */
.rv-dossier {
  background:#fff; border-radius:12px;
  box-shadow:0 2px 16px rgba(18,60,36,0.07);
  position:sticky; top:24px; overflow:hidden;
}
.rv-dossier-placeholder {
  padding:40px 24px; text-align:center; color:#9aab96;
}
.rv-dossier-placeholder-icon { font-size:36px; margin-bottom:12px; }
.rv-dossier-placeholder-text { font-size:13px; line-height:1.6; }
.rv-dossier-content { display:none; }
.rv-dossier-head {
  background:#f8faf7; padding:16px 20px;
  border-bottom:1.5px solid #e8ede6;
  display:flex; align-items:center; justify-content:space-between; gap:8px;
}
.rv-dossier-head-title { font-size:14px; font-weight:800; color:#123C24; }
.rv-action-required {
  background:#fef3c7; color:#b45309; border-radius:6px;
  padding:3px 8px; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.06em;
}
.rv-dossier-body { padding:20px; }

.rv-reviewer-row { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
.rv-reviewer-avatar {
  width:40px; height:40px; border-radius:50%; background:#123C24;
  display:flex; align-items:center; justify-content:center;
  color:#fff; font-size:15px; font-weight:700; flex-shrink:0;
}
.rv-reviewer-name { font-size:14px; font-weight:700; color:#123C24; }
.rv-reviewer-email { font-size:11px; color:#9aab96; margin-top:2px; }
.rv-verified-badge {
  display:inline-block; background:#dcfce7; color:#15803d;
  border-radius:20px; padding:2px 8px; font-size:10px; font-weight:700;
  margin-top:4px;
}

.rv-dossier-rating { display:flex; align-items:center; gap:8px; margin-bottom:16px; }
.rv-dossier-stars { color:#f59e0b; font-size:16px; }
.rv-dossier-rating-text { font-size:13px; font-weight:700; color:#374151; }
.rv-dossier-date { font-size:11px; color:#9aab96; }

.rv-dossier-section { margin-bottom:16px; }
.rv-dossier-section-title {
  font-size:10px; font-weight:700; color:#9aab96; text-transform:uppercase;
  letter-spacing:.08em; margin-bottom:8px;
}
.rv-sentiment-badge {
  display:inline-block; background:#dcfce7; color:#15803d;
  border-radius:20px; padding:3px 10px; font-size:11px; font-weight:600;
  margin-bottom:8px;
}
.rv-dossier-quote {
  font-size:13px; color:#374151; font-style:italic; line-height:1.7;
  background:#f8faf7; border-left:3px solid #d4a853;
  padding:12px 14px; border-radius:0 8px 8px 0;
}

.rv-ledger { display:flex; flex-direction:column; gap:8px; }
.rv-ledger-row { display:flex; justify-content:space-between; align-items:flex-start; gap:8px; }
.rv-ledger-key { font-size:11px; color:#9aab96; font-weight:600; }
.rv-ledger-val { font-size:12px; color:#374151; font-weight:600; text-align:right; }
.rv-ledger-link { color:#15803d; text-decoration:none; }
.rv-ledger-link:hover { text-decoration:underline; }

.rv-dossier-actions { padding:16px 20px; border-top:1.5px solid #e8ede6; display:flex; flex-direction:column; gap:8px; }
.rv-btn-approve {
  width:100%; padding:12px; background:#123C24; color:#fff;
  border:none; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer;
}
.rv-btn-approve:hover { background:#0d2a1a; }
.rv-btn-reject {
  width:100%; padding:12px; background:#fff; color:#dc2626;
  border:1.5px solid #dc2626; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer;
}
.rv-btn-reject:hover { background:#dc2626; color:#fff; }
.rv-dossier-signer { font-size:11px; color:#9aab96; text-align:center; padding:0 20px 16px; }

/* ── Guidelines Box ── */
.rv-guidelines {
  margin-top:20px; background:#fff; border-radius:10px;
  border:1.5px solid #e8ede6; padding:14px 18px;
  font-size:12px; color:#6b7c72; display:flex; align-items:flex-start; gap:10px;
}
.rv-guidelines-dot { color:#d4a853; font-size:16px; flex-shrink:0; margin-top:-1px; }

/* ── Pagination ── */
.rv-table-footer {
  display:flex; align-items:center; justify-content:space-between;
  padding:12px 16px; border-top:1.5px solid #e8ede6; background:#f8faf7;
}
.rv-table-info { font-size:12px; color:#9aab96; }
.rv-pagination { display:flex; gap:4px; }
.rv-page-btn {
  min-width:32px; height:32px; border-radius:7px;
  border:1.5px solid #e0e7dc; background:#fff;
  font-size:12px; color:#374151; cursor:pointer;
  display:flex; align-items:center; justify-content:center; padding:0 8px;
}
.rv-page-btn:hover { background:#f0f2ee; }
.rv-page-btn--active { background:#123C24; color:#fff; border-color:#123C24; font-weight:700; }
.rv-page-btn:disabled { opacity:.4; cursor:default; }

/* ── Toast ── */
.rv-toast {
  position:fixed; top:20px; right:20px; z-index:9999;
  background:#123C24; color:#fff; padding:12px 20px;
  border-radius:10px; font-size:13px; font-weight:600;
  display:flex; align-items:center; gap:10px;
  box-shadow:0 4px 20px rgba(0,0,0,.2);
  animation:rvSlideIn .3s ease;
}
.rv-toast-close { cursor:pointer; opacity:.7; }
.rv-toast-close:hover { opacity:1; }
@keyframes rvSlideIn {
  from { transform:translateX(120%); opacity:0; }
  to { transform:translateX(0); opacity:1; }
}

/* ── Hidden forms ── */
.rv-form-hidden { display:none; }

/* ── Delete confirmation modal ── */
.rv-confirm-overlay {
  position:fixed; inset:0; z-index:9998;
  background:rgba(15,45,28,.55);
  display:none; align-items:center; justify-content:center;
  padding:20px;
}
.rv-confirm-overlay.is-open { display:flex; }
.rv-confirm-modal {
  width:min(420px,100%);
  background:#fff; border-radius:14px;
  border:1px solid #e2e8df;
  box-shadow:0 20px 60px rgba(15,45,28,.24);
  overflow:hidden;
  font-family:var(--adm-font-sans);
}
.rv-confirm-head {
  padding:20px 22px 12px;
  display:flex; align-items:flex-start; gap:12px;
}
.rv-confirm-icon {
  width:38px; height:38px; border-radius:50%;
  background:#fee2e2; color:#dc2626;
  display:flex; align-items:center; justify-content:center;
  flex-shrink:0;
}
.rv-confirm-head h3 {
  margin:1px 0 4px;
  font-family:var(--adm-font-serif);
  color:#123C24;
  font-size:20px;
}
.rv-confirm-head p {
  margin:0; color:#6b7c72; font-size:13px; line-height:1.5;
}
.rv-confirm-actions {
  display:flex; justify-content:flex-end; gap:10px;
  padding:14px 22px 20px;
  border-top:1px solid #edf1eb;
}
.rv-confirm-actions button {
  border-radius:8px; padding:9px 16px;
  font-size:13px; font-weight:700; cursor:pointer;
  font-family:var(--adm-font-sans);
}
.rv-confirm-cancel {
  background:#fff; color:#374151; border:1.5px solid #dbe3d7;
}
.rv-confirm-delete {
  background:#dc2626; color:#fff; border:1.5px solid #dc2626;
}
.rv-confirm-delete:hover { background:#b91c1c; }
</style>
@endsection

@section('content')

@if(session('success'))
<div class="rv-toast" id="rvToast">
  <span>✓ {{session('success')}}</span>
  <span class="rv-toast-close" onclick="document.getElementById('rvToast').remove()">×</span>
</div>
@endif

{{-- Hidden approve/reject forms --}}
<form id="rvApproveForm" class="rv-form-hidden" method="POST">
  @csrf
</form>
<form id="rvRejectForm" class="rv-form-hidden" method="POST">
  @csrf
  @method('DELETE')
</form>

<div class="rv-confirm-overlay" id="rvDeleteModal" role="dialog" aria-modal="true" aria-labelledby="rvDeleteTitle">
  <div class="rv-confirm-modal">
    <div class="rv-confirm-head">
      <div class="rv-confirm-icon"><i class="fa-solid fa-trash"></i></div>
      <div>
        <h3 id="rvDeleteTitle">Hapus ulasan?</h3>
        <p>Ulasan yang dihapus tidak dapat dikembalikan.</p>
      </div>
    </div>
    <div class="rv-confirm-actions">
      <button type="button" class="rv-confirm-cancel" onclick="rvCloseDeleteModal()">Batal</button>
      <button type="button" class="rv-confirm-delete" onclick="rvConfirmDelete()">Hapus Ulasan</button>
    </div>
  </div>
</div>

{{-- Page --}}
<div class="rv-page">

  {{-- Header --}}
  <div class="rv-breadcrumb">
    <span class="rv-breadcrumb-dot"></span>
    COMMUNITY STEWARDSHIP &amp; QUALITY AUDIT
  </div>
  <div class="rv-header-row">
    <div class="rv-header-left">
      <div class="rv-title-row">
        <h1 class="rv-page-title">Review Moderation</h1>
        @if($pendingCount > 0)
          <span class="rv-pending-badge">{{$pendingCount}} Pending Audit{{$pendingCount != 1 ? 's' : ''}}</span>
        @endif
      </div>
      <div class="rv-subtitle">Audit, verify, and publish visitor reviews across Bali ecotourism sanctuaries to safeguard authentic community storytelling.</div>
    </div>
    <div class="rv-header-stats">
      <div class="rv-stat-pill">
        <div class="rv-stat-pill-label">Queue Response SLA</div>
        <div class="rv-stat-pill-val"><span class="rv-stat-green-dot"></span> &lt; 2.4 Hours Avg</div>
      </div>
      <div class="rv-stat-pill">
        <div class="rv-stat-pill-label">Published Reviews</div>
        <div class="rv-stat-pill-val">{{$approvedCount}} Approved</div>
      </div>
    </div>
  </div>

  {{-- Filter Tabs --}}
  <div class="rv-tabs-row" id="rvTabs">
    <button class="rv-tab rv-tab-active" data-tab="pending" onclick="rvSwitchTab('pending',this)">Pending Moderation {{$pendingCount > 0 ? $pendingCount : ''}}</button>
    <button class="rv-tab" data-tab="all" onclick="rvSwitchTab('all',this)">All Reviews ({{$totalCount}})</button>
    <button class="rv-tab" data-tab="approved" onclick="rvSwitchTab('approved',this)">Published ({{$approvedCount}})</button>
    <button class="rv-tab" data-tab="flagged" onclick="rvSwitchTab('flagged',this)">Flagged / Archived ({{$flaggedCount}})</button>
  </div>

  {{-- Filter toolbar --}}
  <div class="rv-toolbar">
    <div class="rv-toolbar-search">
      <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input type="text" placeholder="Search by reviewer, comment, or..." id="rvSearch" oninput="rvApplyFilters()">
    </div>
    <select class="rv-toolbar-select" id="rvDestFilter" onchange="rvApplyFilters()">
      <option value="">All Destinations ▼</option>
      @php
        $destNames = $reviews->getCollection()->map(function($r){
          if($r->tour) return $r->tour->title ?? $r->tour->name ?? null;
          if($r->dayTour) return $r->dayTour->title ?? $r->dayTour->name ?? null;
          return null;
        })->filter()->unique()->sort()->values();
      @endphp
      @foreach($destNames as $dn)
        <option value="{{$dn}}">{{$dn}}</option>
      @endforeach
    </select>
    <select class="rv-toolbar-select" id="rvStarFilter" onchange="rvApplyFilters()">
      <option value="">All Stars ▼</option>
      <option value="5">★★★★★ 5 Stars</option>
      <option value="4">★★★★☆ 4 Stars</option>
      <option value="3">★★★☆☆ 3 Stars</option>
      <option value="2">★★☆☆☆ 2 Stars</option>
      <option value="1">★☆☆☆☆ 1 Star</option>
    </select>
  </div>

  {{-- Two-column layout --}}
  <div class="rv-layout">

    {{-- Table Panel --}}
    <div class="rv-table-panel">
      <table class="rv-table" id="rvTable">
        <thead>
          <tr>
            <th>CUSTOMER</th>
            <th>DESTINATION</th>
            <th>BOOKING REF</th>
            <th>RATING</th>
            <th>REVIEW EXCERPT</th>
            <th>STATUS</th>
          </tr>
        </thead>
        <tbody id="rvTbody">
          @forelse($reviews as $r)
            @php
              $destName = '';
              $destLoc  = '';
              if ($r->tour) {
                $destName = $r->tour->title ?? $r->tour->name ?? '';
                $destLoc  = $r->tour->regency ?? $r->tour->location ?? '';
              } elseif ($r->dayTour) {
                $destName = $r->dayTour->title ?? $r->dayTour->name ?? '';
                $destLoc  = $r->dayTour->regency ?? $r->dayTour->location ?? '';
              }
              $userEmail = $r->user ? $r->user->email : '';
              $userCountry = $r->customer_country ?? '';
              $bookingRef = '—';
              $approveUrl = route('admin.reviews.approve', $r);
              $deleteUrl  = route('admin.reviews.destroy', $r);
              $ratingStars = str_repeat('★', $r->rating) . str_repeat('☆', 5 - $r->rating);
              $sentimentLabel = $r->rating >= 5 ? 'Highly Positive' : ($r->rating >= 4 ? 'Positive' : ($r->rating >= 3 ? 'Neutral' : 'Negative'));
            @endphp
            <tr
              class="rv-row"
              data-id="{{$r->id}}"
              data-status="{{$r->status}}"
              data-name="{{addslashes($r->customer_name)}}"
              data-email="{{addslashes($userEmail)}}"
              data-country="{{addslashes($userCountry)}}"
              data-dest="{{addslashes($destName)}}"
              data-dest-loc="{{addslashes($destLoc)}}"
              data-rating="{{$r->rating}}"
              data-stars="{{$ratingStars}}"
              data-content="{{addslashes($r->content)}}"
              data-sentiment="{{$sentimentLabel}}"
              data-date="{{$r->created_at ? $r->created_at->format('d M Y') : ''}}"
              data-booking="{{$bookingRef}}"
              data-approve-url="{{$approveUrl}}"
              data-delete-url="{{$deleteUrl}}"
              onclick="rvSelectRow(this)"
            >
              <td>
                <div class="rv-customer-name">{{$r->customer_name}}</div>
                <div class="rv-customer-email">{{$userEmail ?: ($userCountry ?: '—')}}</div>
              </td>
              <td>
                @if($destName)
                  <div class="rv-dest-name">{{$destName}}</div>
                  @if($destLoc)<div class="rv-dest-loc">📍 {{$destLoc}}</div>@endif
                @else
                  <span style="color:#9aab96;">—</span>
                @endif
              </td>
              <td>
                <span class="rv-booking-ref">{{$bookingRef}}</span>
              </td>
              <td>
                <span class="rv-stars">{{$ratingStars}}</span>
                <span class="rv-rating-val">{{number_format($r->rating, 1)}} / 5.0</span>
              </td>
              <td>
                <div class="rv-excerpt">"{{Str::limit($r->content, 80)}}"</div>
              </td>
              <td>
                @php
                  $badgeCls = match($r->status) {
                    'approved' => 'rv-badge-approved',
                    'flagged'  => 'rv-badge-flagged',
                    default    => 'rv-badge-pending',
                  };
                @endphp
                <span class="rv-badge {{$badgeCls}}">{{ucfirst($r->status)}}</span>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="rv-empty">No reviews found.</td></tr>
          @endforelse
        </tbody>
      </table>
      <div class="rv-table-footer">
        <span class="rv-table-info">
          Showing {{$reviews->count()}} of {{$reviews->total()}} reviews
        </span>
        <div class="rv-pagination">
          <button class="rv-page-btn" {{$reviews->onFirstPage() ? 'disabled' : ''}} onclick="window.location='{{$reviews->previousPageUrl()}}'">&laquo; Prev</button>
          @foreach($reviews->getUrlRange(1, $reviews->lastPage()) as $page => $url)
            <button class="rv-page-btn {{$page == $reviews->currentPage() ? 'rv-page-btn--active' : ''}}" onclick="window.location='{{$url}}'">{{$page}}</button>
          @endforeach
          <button class="rv-page-btn" {{!$reviews->hasMorePages() ? 'disabled' : ''}} onclick="window.location='{{$reviews->nextPageUrl()}}'" >Next &raquo;</button>
        </div>
      </div>
    </div>

    {{-- Dossier Panel --}}
    <div class="rv-dossier" id="rvDossier">
      <div class="rv-dossier-placeholder" id="rvDossierPlaceholder">
        <div class="rv-dossier-placeholder-icon">📋</div>
        <div class="rv-dossier-placeholder-text">Select a review row to open its audit dossier.</div>
      </div>
      <div class="rv-dossier-content" id="rvDossierContent">
        <div class="rv-dossier-head">
          <div class="rv-dossier-head-title">Review Dossier &amp; Audit</div>
          <span class="rv-action-required" id="rvActionBadge">ACTION REQUIRED</span>
        </div>
        <div class="rv-dossier-body">
          <div class="rv-reviewer-row">
            <div class="rv-reviewer-avatar" id="rvReviewerInitial">?</div>
            <div>
              <div class="rv-reviewer-name" id="rvReviewerName"></div>
              <div class="rv-reviewer-email" id="rvReviewerEmail"></div>
              <span class="rv-verified-badge">✓ Verified Visitor</span>
            </div>
          </div>
          <div class="rv-dossier-rating">
            <div class="rv-dossier-stars" id="rvDossierStars"></div>
            <div>
              <div class="rv-dossier-rating-text" id="rvDossierRatingText"></div>
              <div class="rv-dossier-date" id="rvDossierDate"></div>
            </div>
          </div>
          <div class="rv-dossier-section">
            <div class="rv-dossier-section-title">VISITOR STATEMENT</div>
            <span class="rv-sentiment-badge" id="rvSentiment"></span>
            <div class="rv-dossier-quote" id="rvDossierQuote"></div>
          </div>
          <div class="rv-dossier-section">
            <div class="rv-dossier-section-title">BOOKING &amp; LEDGER CONTEXT</div>
            <div class="rv-ledger">
              <div class="rv-ledger-row">
                <span class="rv-ledger-key">Sanctuary</span>
                <span class="rv-ledger-val" id="rvLedgerDest"></span>
              </div>
              <div class="rv-ledger-row">
                <span class="rv-ledger-key">Booking Ref</span>
                <span class="rv-ledger-val" id="rvLedgerBooking"></span>
              </div>
              <div class="rv-ledger-row">
                <span class="rv-ledger-key">Review Date</span>
                <span class="rv-ledger-val" id="rvLedgerDate"></span>
              </div>
            </div>
          </div>
        </div>
        <div class="rv-dossier-actions">
          <button class="rv-btn-approve" id="rvBtnApprove" onclick="rvSubmitApprove()">✓ Approve &amp; Publish Review</button>
          <button class="rv-btn-reject" id="rvBtnReject" onclick="rvSubmitReject()">🗑 Reject / Delete Review</button>
        </div>
        <div class="rv-dossier-signer">Audit timestamp will be signed by Steward {{auth()->user()->name}}.</div>
      </div>
    </div>

  </div>{{-- /rv-layout --}}

  {{-- Guidelines Box --}}
  <div class="rv-guidelines">
    <span class="rv-guidelines-dot">●</span>
    <span><strong>Bali SCENIC Moderation Guidelines:</strong> Approved reviews appear directly on sanctuary detail pages. Reject comments violating ecological respect or safety advice.</span>
  </div>

</div>{{-- /rv-page --}}

@endsection

@section('scripts')
<script>
// ── Routing base
const RV_APPROVE_BASE = '{{url("admin/reviews")}}';
const RV_DELETE_BASE  = '{{url("admin/reviews")}}';

let rvSelected = null;
let rvCurrentTab = 'pending';

// ── Row selection
function rvSelectRow(tr) {
  document.querySelectorAll('.rv-row.selected').forEach(r => r.classList.remove('selected'));
  tr.classList.add('selected');
  rvSelected = tr;

  const name        = tr.dataset.name;
  const email       = tr.dataset.email;
  const country     = tr.dataset.country;
  const dest        = tr.dataset.dest;
  const destLoc     = tr.dataset.destLoc;
  const rating      = parseInt(tr.dataset.rating);
  const stars       = tr.dataset.stars;
  const content     = tr.dataset.content;
  const sentiment   = tr.dataset.sentiment;
  const date        = tr.dataset.date;
  const booking     = tr.dataset.booking;
  const status      = tr.dataset.status;
  const approveUrl  = tr.dataset.approveUrl;
  const deleteUrl   = tr.dataset.deleteUrl;

  // Show dossier
  document.getElementById('rvDossierPlaceholder').style.display = 'none';
  document.getElementById('rvDossierContent').style.display = 'block';

  // Reviewer
  document.getElementById('rvReviewerInitial').textContent = name ? name.charAt(0).toUpperCase() : '?';
  document.getElementById('rvReviewerName').textContent = name;
  document.getElementById('rvReviewerEmail').textContent = email || country || '—';

  // Rating
  document.getElementById('rvDossierStars').textContent = stars;
  const ratingLabels = {5:'Excellent Experience',4:'Great Experience',3:'Good Experience',2:'Below Average',1:'Poor Experience'};
  document.getElementById('rvDossierRatingText').textContent = rating.toFixed(1) + ' / 5.0 (' + (ratingLabels[rating] || '') + ')';
  document.getElementById('rvDossierDate').textContent = date;

  // Sentiment & content
  document.getElementById('rvSentiment').textContent = sentiment;
  document.getElementById('rvDossierQuote').textContent = '\u201c' + content + '\u201d';

  // Ledger
  document.getElementById('rvLedgerDest').textContent = dest ? (dest + (destLoc ? ' · ' + destLoc : '')) : '—';
  document.getElementById('rvLedgerBooking').textContent = booking;
  document.getElementById('rvLedgerDate').textContent = date;

  // Action badge
  const badge = document.getElementById('rvActionBadge');
  if (status === 'approved') {
    badge.textContent = 'APPROVED';
    badge.style.background = '#dcfce7'; badge.style.color = '#15803d';
  } else if (status === 'flagged') {
    badge.textContent = 'FLAGGED';
    badge.style.background = '#fee2e2'; badge.style.color = '#991b1b';
  } else {
    badge.textContent = 'ACTION REQUIRED';
    badge.style.background = '#fef3c7'; badge.style.color = '#b45309';
  }

  // Store URLs for buttons
  document.getElementById('rvBtnApprove').dataset.approveUrl = approveUrl;
  document.getElementById('rvBtnReject').dataset.deleteUrl = deleteUrl;
}

function rvSubmitApprove() {
  const url = document.getElementById('rvBtnApprove').dataset.approveUrl;
  if (!url) return;
  const form = document.getElementById('rvApproveForm');
  form.action = url;
  form.submit();
}

function rvSubmitReject() {
  const url = document.getElementById('rvBtnReject').dataset.deleteUrl;
  if (!url) return;
  const modal = document.getElementById('rvDeleteModal');
  modal.dataset.deleteUrl = url;
  modal.classList.add('is-open');
}

function rvCloseDeleteModal() {
  document.getElementById('rvDeleteModal').classList.remove('is-open');
}

function rvConfirmDelete() {
  const modal = document.getElementById('rvDeleteModal');
  const url = modal.dataset.deleteUrl;
  if (!url) return;
  const form = document.getElementById('rvRejectForm');
  form.action = url;
  form.submit();
}

document.getElementById('rvDeleteModal').addEventListener('click', function (event) {
  if (event.target === this) rvCloseDeleteModal();
});

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') rvCloseDeleteModal();
});

// ── Tab switching
function rvSwitchTab(tab, el) {
  rvCurrentTab = tab;
  document.querySelectorAll('.rv-tab').forEach(t => t.classList.remove('rv-tab-active'));
  el.classList.add('rv-tab-active');
  rvApplyFilters();
}

// ── Filter rows
function rvApplyFilters() {
  const search  = (document.getElementById('rvSearch').value || '').toLowerCase();
  const q = search;
  const destF   = (document.getElementById('rvDestFilter').value || '').toLowerCase();
  const starF   = document.getElementById('rvStarFilter').value;

  document.querySelectorAll('#rvTbody .rv-row').forEach(tr => {
    const status  = tr.dataset.status;
    const name    = (tr.dataset.name || '').toLowerCase();
    const content = (tr.dataset.content || '').toLowerCase();
    const dest    = (tr.dataset.dest || '').toLowerCase();
    const rating  = tr.dataset.rating;

    let tabMatch = true;
    if (rvCurrentTab === 'pending')  tabMatch = status === 'pending';
    if (rvCurrentTab === 'approved') tabMatch = status === 'approved';
    if (rvCurrentTab === 'flagged')  tabMatch = status === 'flagged';

    const qMatch   = !q || name.includes(q) || content.includes(q) || dest.includes(q);
    const destMatch = !destF || dest.includes(destF);
    const starMatch = !starF || rating === starF;

    tr.style.display = (tabMatch && qMatch && destMatch && starMatch) ? '' : 'none';
  });
}

// ── On page load: show pending tab
rvApplyFilters();
</script>
@endsection
