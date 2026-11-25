@extends('layouts.admin')
@section('title', 'Manage Destinations')
@section('page_title', '')
@section('top_actions'){{-- empty --}}@endsection

@section('styles')
<style>
/* Hide default topbar and reset padding */
.adm-topbar { display:none !important; }
.adm-content { padding:0 !important; background:#f0f2ee !important; }
.adm-main { background:#f0f2ee !important; }
body.adm-body { background:#f0f2ee; }

/* ── Custom Topbar ── */
.d2-topbar {
  height:64px; background:#fff; border-bottom:1.5px solid #e8ede6;
  display:flex; align-items:center; padding:0 28px; gap:16px;
  position:sticky; top:0; z-index:100;
}
.d2-topbar-search {
  flex:1; max-width:360px; display:flex; align-items:center; gap:10px;
  background:#f8faf7; border:1.5px solid #e0e7dc; border-radius:10px;
  padding:8px 14px;
}
.d2-topbar-search input {
  border:none; background:transparent; outline:none; font-size:13px;
  color:#2d3a30; width:100%;
}
.d2-topbar-search input::placeholder { color:#9aab96; }
.d2-topbar-center {
  flex:1; display:flex; align-items:center; justify-content:center; gap:20px;
}
.d2-live-sync {
  display:flex; align-items:center; gap:7px; font-size:12px;
  color:#15803d; font-weight:600;
}
.d2-live-dot {
  width:8px; height:8px; border-radius:50%; background:#22c55e;
  box-shadow:0 0 0 2px #dcfce7; animation:d2pulse 2s infinite;
}
@keyframes d2pulse {
  0%,100% { box-shadow:0 0 0 2px #dcfce7; }
  50% { box-shadow:0 0 0 5px #bbf7d0; }
}
.d2-view-public {
  font-size:12px; color:#123C24; font-weight:600;
  text-decoration:none; padding:5px 12px; border-radius:7px;
  border:1.5px solid #d1fae5; background:#f0fdf4;
}
.d2-view-public:hover { background:#123C24; color:#fff; }
.d2-topbar-right {
  display:flex; align-items:center; gap:12px;
}
.d2-bell {
  width:36px; height:36px; border-radius:9px; border:1.5px solid #e0e7dc;
  background:#f8faf7; display:flex; align-items:center; justify-content:center;
  cursor:pointer; color:#6b7c72; font-size:16px;
}
.d2-avatar {
  width:36px; height:36px; border-radius:50%; background:#123C24;
  display:flex; align-items:center; justify-content:center;
  color:#fff; font-size:14px; font-weight:700; cursor:pointer;
}

/* ── Page wrapper ── */
.d2-page { padding:28px 32px; background:#f0f2ee; min-height:calc(100vh - 57px); }

/* ── Page Header ── */
.d2-breadcrumb {
  font-size:11px; font-weight:700; letter-spacing:.08em;
  color:#9aab96; text-transform:uppercase; display:flex;
  align-items:center; gap:8px; margin-bottom:8px;
}
.d2-breadcrumb-dot {
  width:7px; height:7px; border-radius:50%; background:#d4a853; flex-shrink:0;
}
.d2-page-title {
  font-size:30px; font-weight:800; color:#123C24;
  font-family:'Georgia',serif; margin:0 0 24px;
}

/* ── Toolbar ── */
.d2-toolbar {
  display:flex; align-items:center; gap:12px; margin-bottom:20px; flex-wrap:wrap;
}
.d2-icon-btn {
  width:38px; height:38px; border-radius:9px;
  border:1.5px solid #e0e7dc; background:#fff;
  display:flex; align-items:center; justify-content:center;
  color:#6b7c72; cursor:pointer; font-size:15px;
}
.d2-icon-btn:hover { background:#f0f2ee; }

/* Tabs */
.d2-tabs { display:flex; background:#fff; border-radius:10px; padding:4px; border:1.5px solid #e8ede6; }
.d2-tab {
  padding:6px 14px; border-radius:7px; border:none;
  background:transparent; color:#6b7c72; font-size:12px; cursor:pointer;
  transition:all .15s;
}
.d2-tab--active { background:#123C24; color:#fff; font-weight:600; }

.d2-status-select {
  padding:7px 14px; border-radius:9px; border:1.5px solid #e0e7dc;
  background:#fff; font-size:12px; color:#374151; cursor:pointer; outline:none;
}

.d2-add-btn {
  margin-left:auto; padding:9px 20px; border-radius:9px;
  background:#123C24; color:#fff; font-size:13px; font-weight:600;
  border:none; cursor:pointer; display:flex; align-items:center; gap:7px;
  transition:background .15s;
}
.d2-add-btn:hover { background:#0d2a1a; }

/* ── Stats row ── */
.d2-stats { display:flex; gap:16px; margin-bottom:20px; }
.d2-stat-card {
  flex:1; background:#fff; border-radius:12px;
  border:1.5px solid #e8ede6; padding:16px 20px;
  display:flex; flex-direction:column; gap:4px;
}
.d2-stat-label { font-size:11px; color:#9aab96; font-weight:700; text-transform:uppercase; letter-spacing:.06em; }
.d2-stat-val { font-size:26px; font-weight:800; color:#123C24; }
.d2-stat-sub { font-size:11px; color:#9aab96; }

/* ── Table Panel ── */
.d2-panel {
  background:#fff; border-radius:16px;
  border:1.5px solid #e8ede6; overflow:hidden;
}
.d2-table { width:100%; border-collapse:collapse; }
.d2-table th {
  background:#f8faf7; padding:12px 16px; text-align:left;
  font-size:11px; font-weight:700; color:#9aab96;
  letter-spacing:.07em; text-transform:uppercase;
  border-bottom:1.5px solid #e8ede6; white-space:nowrap;
}
.d2-table td {
  padding:14px 16px; border-bottom:1.5px solid #f3f4f6;
  vertical-align:middle;
}
.d2-table tr:last-child td { border-bottom:none; }
.d2-table tr:hover td { background:#fafcf9; }

.d2-thumb {
  width:60px; height:60px; border-radius:10px; object-fit:cover;
  border:1.5px solid #e8ede6;
}
.d2-thumb-placeholder {
  width:60px; height:60px; border-radius:10px;
  background:#f0f2ee; border:1.5px solid #e8ede6;
  display:flex; align-items:center; justify-content:center;
  color:#9aab96; font-size:20px;
}

.d2-dest-name { font-size:14px; font-weight:700; color:#123C24; margin-bottom:3px; }
.d2-dest-desc {
  font-size:12px; color:#6b7c72; line-height:1.45;
  overflow:hidden; display:-webkit-box;
  -webkit-line-clamp:2; -webkit-box-orient:vertical;
  max-width:260px;
}
.d2-dest-tag { font-size:11px; color:#9aab96; font-style:italic; margin-top:4px; }

.d2-loc-name { font-size:13px; font-weight:600; color:#374151; }
.d2-loc-zone { font-size:11px; color:#9aab96; margin-top:2px; }
.d2-pin { color:#d4a853; margin-right:5px; }

/* Nature type badges */
.d2-badge {
  display:inline-flex; align-items:center; gap:5px;
  padding:4px 10px; border-radius:20px; font-size:11px; font-weight:600;
}
.d2-badge::before {
  content:''; width:6px; height:6px; border-radius:50%;
  background:currentColor; flex-shrink:0;
}
.d2-badge-waterfall { background:#d1fae5; color:#065f46; }
.d2-badge-lake { background:#dbeafe; color:#1e40af; }
.d2-badge-terrace { background:#fef9c3; color:#854d0e; }
.d2-badge-mountain { background:#ffedd5; color:#9a3412; }
.d2-badge-beach { background:#e0f2fe; color:#0369a1; }
.d2-badge-default { background:#f3f4f6; color:#374151; }

/* Status badges */
.d2-status {
  display:inline-flex; align-items:center; gap:5px;
  padding:4px 10px; border-radius:20px; font-size:11px; font-weight:600;
}
.d2-status::before {
  content:''; width:6px; height:6px; border-radius:50%;
  background:currentColor; flex-shrink:0;
}
.d2-status-active { background:#dcfce7; color:#15803d; }
.d2-status-restricted { background:#ffedd5; color:#c2410c; }
.d2-status-seasonal { background:#f3f4f6; color:#6b7280; }
.d2-status-draft { background:#f3f4f6; color:#6b7280; }

/* Quota */
.d2-quota-num  { font-size:12px; font-weight:600; color:#374151; display:block; margin-bottom:3px; }
.d2-quota-bar  { height:4px; border-radius:2px; background:#e5e7eb; min-width:70px; }
.d2-quota-fill { height:100%; border-radius:2px; background:#15803d; }
.d2-quota-fill--warn   { background:#ea580c; }
.d2-quota-fill--danger { background:#dc2626; }

/* Action buttons */
.d2-act-edit {
  display:inline-flex; align-items:center; gap:5px;
  padding:5px 12px; border-radius:6px;
  border:1.5px solid #d1fae5; color:#065f46; background:#f0fdf4;
  font-size:12px; font-weight:500; cursor:pointer; text-decoration:none;
}
.d2-act-edit:hover { background:#065f46; color:#fff; }
.d2-act-del {
  display:inline-flex; align-items:center;
  padding:5px 9px; border-radius:6px;
  border:1.5px solid #fecaca; color:#dc2626; background:#fff5f5;
  font-size:12px; cursor:pointer; margin-left:8px; text-decoration:none;
}
.d2-act-del:hover { background:#dc2626; color:#fff; }

/* Table footer */
.d2-table-footer {
  display:flex; align-items:center; justify-content:space-between;
  padding:14px 20px; border-top:1.5px solid #e8ede6; background:#f8faf7;
}
.d2-table-info { font-size:12px; color:#9aab96; }
.d2-pagination { display:flex; gap:4px; }
.d2-page-btn {
  min-width:32px; height:32px; border-radius:7px;
  border:1.5px solid #e0e7dc; background:#fff;
  font-size:12px; color:#374151; cursor:pointer;
  display:flex; align-items:center; justify-content:center; padding:0 8px;
}
.d2-page-btn:hover { background:#f0f2ee; }
.d2-page-btn--active { background:#123C24; color:#fff; border-color:#123C24; font-weight:700; }
.d2-page-btn:disabled { opacity:.4; cursor:default; }

/* ── Edit/Add Drawer ── */
.d2-backdrop {
  position:fixed; inset:0; background:rgba(0,0,0,.35);
  z-index:1040; display:none;
}
.d2-backdrop.d2-open { display:block; }
.d2-drawer {
  position:fixed; top:0; right:-540px; width:520px; height:100vh;
  background:#fff; z-index:1050; overflow-y:auto;
  box-shadow:-4px 0 32px rgba(0,0,0,.12);
  transition:right .3s cubic-bezier(.4,0,.2,1);
  display:flex; flex-direction:column;
}
.d2-drawer.d2-open { right:0; }
.d2-drawer-head {
  padding:24px 28px 20px; border-bottom:1.5px solid #e8ede6;
  display:flex; align-items:center; justify-content:space-between;
  position:sticky; top:0; background:#fff; z-index:1;
}
.d2-drawer-title { font-size:18px; font-weight:800; color:#123C24; }
.d2-drawer-close {
  width:32px; height:32px; border-radius:8px;
  border:1.5px solid #e0e7dc; background:#f8faf7;
  display:flex; align-items:center; justify-content:center;
  cursor:pointer; color:#6b7c72; font-size:16px;
}
.d2-drawer-body { padding:24px 28px; flex:1; background:#fff; }
.d2-drawer-foot {
  padding:16px 28px; border-top:1.5px solid #e8ede6;
  display:flex; gap:10px; justify-content:flex-end;
  position:sticky; bottom:0; background:#fff;
}

/* Form elements */
.d2-form-group { margin-bottom:18px; }
.d2-form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px; }
.d2-label {
  display:block; font-size:12px; font-weight:700;
  color:#374151; margin-bottom:6px; letter-spacing:.03em;
}
.d2-input, .d2-select, .d2-textarea {
  width:100%; padding:9px 13px; border-radius:9px;
  border:1.5px solid #e0e7dc; background:#f8faf7;
  font-size:13px; color:#2d3a30; outline:none;
  transition:border-color .15s; box-sizing:border-box;
}
.d2-input:focus, .d2-select:focus, .d2-textarea:focus {
  border-color:#123C24; background:#fff;
}
.d2-textarea { resize:vertical; min-height:80px; }

.d2-btn-save {
  padding:9px 24px; border-radius:9px; background:#123C24;
  color:#fff; font-size:13px; font-weight:700; border:none; cursor:pointer;
}
.d2-btn-save:hover { background:#0d2a1a; }
.d2-btn-cancel {
  padding:9px 20px; border-radius:9px;
  border:1.5px solid #e0e7dc; background:#fff;
  color:#374151; font-size:13px; cursor:pointer;
}
.d2-btn-cancel:hover { background:#f0f2ee; }

/* Gallery upload area */
.d2-gallery-wrap { display:flex; flex-wrap:wrap; gap:8px; margin-top:8px; }
.d2-gallery-item {
  width:70px; height:70px; border-radius:8px;
  object-fit:cover; border:1.5px solid #e8ede6;
}
.d2-gallery-add {
  width:70px; height:70px; border-radius:8px;
  border:2px dashed #c8d5c4; background:#f8faf7;
  display:flex; align-items:center; justify-content:center;
  cursor:pointer; color:#9aab96; font-size:22px;
}
.d2-gallery-add:hover { border-color:#123C24; color:#123C24; }

/* ── Cover Upload Drop Zone ── */
.d2-cover-drop {
  position:relative; border:2px dashed #d1d5db; border-radius:10px;
  background:#fafafa; cursor:pointer; transition:all 0.2s ease;
  overflow:hidden; min-height:80px;
}
.d2-cover-drop:hover, .d2-cover-drop.drag-over {
  border-color:#123C24; background:#f0fdf4;
}
.d2-cover-drop.drag-over { border-style:solid; }

/* ── Delete Modal ── */
.d2-modal-wrap {
  position:fixed; inset:0; background:rgba(0,0,0,.45);
  z-index:1060; display:none;
  align-items:center; justify-content:center;
}
.d2-modal-wrap.d2-open { display:flex; }
.d2-modal {
  background:#fff; border-radius:16px; padding:32px 36px;
  width:420px; max-width:90vw;
  box-shadow:0 20px 60px rgba(0,0,0,.2);
  text-align:center;
}
.d2-modal-icon {
  width:60px; height:60px; border-radius:50%;
  background:#fef2f2; border:2px solid #fecaca;
  display:flex; align-items:center; justify-content:center;
  font-size:26px; margin:0 auto 16px;
}
.d2-modal-title { font-size:18px; font-weight:800; color:#1f2937; margin-bottom:8px; }
.d2-modal-body { font-size:13px; color:#6b7280; margin-bottom:24px; line-height:1.6; }
.d2-modal-actions { display:flex; gap:10px; justify-content:center; }
.d2-btn-del-confirm {
  padding:9px 24px; border-radius:9px; background:#dc2626;
  color:#fff; font-size:13px; font-weight:700; border:none; cursor:pointer;
}
.d2-btn-del-confirm:hover { background:#b91c1c; }

/* ── Toast ── */
.d2-toast {
  position:fixed; top:20px; right:20px; z-index:9999;
  background:#123C24; color:#fff; padding:12px 20px;
  border-radius:10px; font-size:13px; font-weight:600;
  display:flex; align-items:center; gap:10px;
  box-shadow:0 4px 20px rgba(0,0,0,.2);
  animation:d2slideIn .3s ease;
}
.d2-toast-close { cursor:pointer; opacity:.7; }
.d2-toast-close:hover { opacity:1; }
@keyframes d2slideIn {
  from { transform:translateX(120%); opacity:0; }
  to { transform:translateX(0); opacity:1; }
}
</style>
@endsection

@section('content')

{{-- Toast (shown on session flash) --}}
@if(session('success'))
<div class="d2-toast" id="d2Toast">
  <span>✓ {{session('success')}}</span>
  <span class="d2-toast-close" onclick="document.getElementById('d2Toast').remove()">×</span>
</div>
@endif

{{-- Custom Topbar --}}
<div class="d2-topbar">
  <div class="d2-topbar-search">
    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <input type="text" placeholder="Search booking reference, visitor name, or sanctuary..." id="d2SearchTop">
  </div>
  <div class="d2-topbar-center">
    <div class="d2-live-sync">
      <div class="d2-live-dot"></div>
      Live Sync: Connected
    </div>
    <a href="/" target="_blank" class="d2-view-public">View Public Website ↗</a>
  </div>
  <div class="d2-topbar-right">
    <div class="d2-bell">🔔</div>
    <div class="d2-avatar" title="{{auth()->user()->name}}">{{strtoupper(substr(auth()->user()->name,0,1))}}</div>
  </div>
</div>

{{-- Page --}}
<div class="d2-page">
  {{-- Header --}}
  <div class="d2-breadcrumb">
    <span class="d2-breadcrumb-dot"></span>
    SANCTUARY REGISTRY • Conservation Zone Control
  </div>
  <h1 class="d2-page-title">Manage Destinations</h1>

  {{-- Stats row --}}
  <div class="d2-stats">
    <div class="d2-stat-card">
      <div class="d2-stat-label">Total Sanctuaries</div>
      <div class="d2-stat-val">{{$stats['total'] ?? 0}}</div>
      <div class="d2-stat-sub">All registered</div>
    </div>
    <div class="d2-stat-card">
      <div class="d2-stat-label">Published</div>
      <div class="d2-stat-val">{{$stats['published'] ?? 0}}</div>
      <div class="d2-stat-sub">Active / Open</div>
    </div>
    <div class="d2-stat-card">
      <div class="d2-stat-label">Draft</div>
      <div class="d2-stat-val">{{$stats['draft'] ?? 0}}</div>
      <div class="d2-stat-sub">Pending publish</div>
    </div>
  </div>

  {{-- Toolbar --}}
  <div class="d2-toolbar">
    <button class="d2-icon-btn" onclick="document.getElementById('d2SearchTop').focus()" title="Search">
      <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    </button>
    <div class="d2-tabs" id="d2Tabs">
      <button class="d2-tab d2-tab--active" onclick="d2FilterType('all',this)">All Types</button>
      <button class="d2-tab" onclick="d2FilterType('waterfall',this)">Waterfalls</button>
      <button class="d2-tab" onclick="d2FilterType('rice',this)">Rice Terraces</button>
      <button class="d2-tab" onclick="d2FilterType('lake',this)">Lakes</button>
      <button class="d2-tab" onclick="d2FilterType('mountain',this)">Mountains</button>
    </div>
    <select class="d2-status-select" id="d2StatusFilter" onchange="d2ApplyFilters()">
      <option value="">Status: All Sanctuaries</option>
      <option value="published">Active / Open</option>
      <option value="restricted">Restricted Quota</option>
      <option value="seasonal">Seasonal Maintenance</option>
      <option value="draft">Inactive</option>
    </select>
    <button class="d2-add-btn" onclick="d2OpenAdd()">
      <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
      Add Destination
    </button>
  </div>

  {{-- Table Panel --}}
  <div class="d2-panel">
    <table class="d2-table" id="d2Table">
      <thead>
        <tr>
          <th>PHOTO</th>
          <th>SANCTUARY DETAILS</th>
          <th>REGENCY / LOCATION</th>
          <th>NATURE TYPE</th>
          <th>STATUS</th>
          <th>DAILY QUOTA</th>
          <th>ACTIONS</th>
        </tr>
      </thead>
      <tbody id="d2Tbody">
        @forelse($destinations as $d)
          @php
            $nt = strtolower($d->nature_type ?? $d->region ?? '');
            $badgeCls = match(true) {
              str_contains($nt,'waterfall') => 'd2-badge-waterfall',
              str_contains($nt,'lake')      => 'd2-badge-lake',
              str_contains($nt,'rice') || str_contains($nt,'terrace') => 'd2-badge-terrace',
              str_contains($nt,'mountain')  => 'd2-badge-mountain',
              str_contains($nt,'beach')     => 'd2-badge-beach',
              default => 'd2-badge-default',
            };
            $badgeLabel = ucfirst($d->nature_type ?? $d->region ?? 'Unknown');
            $stInfo = match($d->status ?? 'draft') {
              'published'  => ['label'=>'Active / Open',       'cls'=>'d2-status-active'],
              'restricted' => ['label'=>'Restricted Quota',    'cls'=>'d2-status-restricted'],
              'seasonal'   => ['label'=>'Seasonal Maintenance','cls'=>'d2-status-seasonal'],
              default      => ['label'=>'Inactive',            'cls'=>'d2-status-draft'],
            };
            $quota  = (int)($d->daily_quota ?? 0);
            $booked = (int)($d->booked_today ?? 0);
            $pct    = $quota > 0 ? round($booked / $quota * 100) : 0;
            $fillCls = $pct >= 90 ? 'd2-quota-fill--danger' : ($pct >= 70 ? 'd2-quota-fill--warn' : '');
          @endphp
          <tr
            data-id="{{$d->id}}"
            data-nt="{{strtolower($d->nature_type ?? $d->region ?? '')}}"
            data-status="{{$d->status ?? 'draft'}}"
          >
            <td>
              @if($d->image_path)
                <img src="{{ url($d->image_path) }}" alt="{{$d->name}}" class="d2-thumb"
                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                <div class="d2-thumb-placeholder" style="display:none;">🏔</div>
              @else
                <div class="d2-thumb-placeholder">🏔</div>
              @endif
            </td>
            <td>
              <div class="d2-dest-name">{{$d->name}}</div>
              <div class="d2-dest-desc">{{$d->description}}</div>
              @if($d->highlights)
                <div class="d2-dest-tag">
                  @php
                    $hl = is_array($d->highlights) ? $d->highlights : json_decode($d->highlights ?? '[]', true);
                    echo e(implode(' · ', array_slice($hl ?? [], 0, 3)));
                  @endphp
                </div>
              @endif
            </td>
            <td>
              <div class="d2-loc-name">
                <span class="d2-pin">📍</span>{{$d->regency ?? $d->region ?? '—'}}
              </div>
              <div class="d2-loc-zone">{{$d->zone ?? ''}}</div>
            </td>
            <td><span class="d2-badge {{$badgeCls}}">{{$badgeLabel}}</span></td>
            <td><span class="d2-status {{$stInfo['cls']}}">{{$stInfo['label']}}</span></td>
            <td>
              @if($quota > 0)
                <span class="d2-quota-num">{{$booked}}/{{$quota}}</span>
                <div class="d2-quota-bar">
                  <div class="d2-quota-fill {{$fillCls}}" style="width:{{$pct}}%"></div>
                </div>
              @else
                <span style="color:#9ca3af;font-size:12px;">—</span>
              @endif
            </td>
            <td style="white-space:nowrap">
              <button class="d2-act-edit" onclick='d2OpenEdit(@json($d))'>✏ Edit</button>
              <button class="d2-act-del" onclick="d2OpenDelete({{$d->id}}, '{{addslashes($d->name)}}')">🗑</button>
            </td>
          </tr>
        @empty
          <tr><td colspan="7" style="text-align:center;padding:40px;color:#9aab96;">No destinations found.</td></tr>
        @endforelse
      </tbody>
    </table>
    <div class="d2-table-footer">
      <span class="d2-table-info">
        Showing {{$destinations instanceof \Illuminate\Pagination\AbstractPaginator ? $destinations->count() : (is_countable($destinations) ? count($destinations) : 0)}}
        of {{$destinations instanceof \Illuminate\Pagination\AbstractPaginator ? $destinations->total() : (is_countable($destinations) ? count($destinations) : 0)}}
        recorded sanctuaries
      </span>
      @if($destinations instanceof \Illuminate\Pagination\AbstractPaginator)
        <div class="d2-pagination">
          <button class="d2-page-btn" {{$destinations->onFirstPage() ? 'disabled' : ''}} onclick="window.location='{{$destinations->previousPageUrl()}}'">&laquo; Previous</button>
          @foreach($destinations->getUrlRange(1, $destinations->lastPage()) as $page => $url)
            <button class="d2-page-btn {{$page == $destinations->currentPage() ? 'd2-page-btn--active' : ''}}" onclick="window.location='{{$url}}'">{{$page}}</button>
          @endforeach
          <button class="d2-page-btn" {{!$destinations->hasMorePages() ? 'disabled' : ''}} onclick="window.location='{{$destinations->nextPageUrl()}}'">Next &raquo;</button>
        </div>
      @endif
    </div>
  </div>
</div>

{{-- Backdrop --}}
<div class="d2-backdrop" id="d2Backdrop" onclick="d2CloseDrawer()"></div>

{{-- Edit/Add Drawer --}}
<div class="d2-drawer" id="d2Drawer">
  <div class="d2-drawer-head">
    <div class="d2-drawer-title" id="d2DrawerTitle">Add Destination</div>
    <button class="d2-drawer-close" onclick="d2CloseDrawer()">✕</button>
  </div>
  <div class="d2-drawer-body">
    <form id="d2Form" method="POST" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="_method" id="d2Method" value="POST">
      <input type="hidden" name="id" id="d2Id">

      <div class="d2-form-group">
        <label class="d2-label">Destination Name *</label>
        <input type="text" name="name" id="d2Name" class="d2-input" required placeholder="e.g. Sekumpul Waterfall">
      </div>

      <div class="d2-form-row">
        <div>
          <label class="d2-label">Regency</label>
          <input type="text" name="regency" id="d2Regency" class="d2-input" placeholder="e.g. Buleleng">
        </div>
        <div>
          <label class="d2-label">Zone</label>
          <input type="text" name="zone" id="d2Zone" class="d2-input" placeholder="e.g. North Bali">
        </div>
      </div>

      <div class="d2-form-row">
        <div>
          <label class="d2-label">Nature Type</label>
          <select name="nature_type" id="d2NatureType" class="d2-select">
            <option value="">— Select Type —</option>
            @foreach($natureTypes ?? [] as $nt)
              <option value="{{$nt}}">{{ucfirst($nt)}}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="d2-label">Status</label>
          <select name="status" id="d2Status" class="d2-select">
            <option value="draft">Inactive</option>
            <option value="published">Active / Open</option>
            <option value="restricted">Restricted Quota</option>
            <option value="seasonal">Seasonal Maintenance</option>
          </select>
        </div>
      </div>

      <div class="d2-form-group">
        <label class="d2-label">Description</label>
        <textarea name="description" id="d2Desc" class="d2-textarea" placeholder="Brief description of this sanctuary..."></textarea>
      </div>

      <div class="d2-form-row">
        <div>
          <label class="d2-label">Open Time</label>
          <input type="time" name="open_time" id="d2OpenTime" class="d2-input">
        </div>
        <div>
          <label class="d2-label">Close Time</label>
          <input type="time" name="close_time" id="d2CloseTime" class="d2-input">
        </div>
      </div>


      <div class="d2-form-group">
        <label class="d2-label">Notes (internal)</label>
        <textarea name="notes" id="d2Notes" class="d2-textarea" placeholder="Internal notes..."></textarea>
      </div>

      <div class="d2-form-group">
        <label class="d2-label">Foto Utama (Cover)</label>
        <div class="d2-cover-drop" id="d2CoverDrop"
             ondragover="event.preventDefault();this.classList.add('drag-over')"
             ondragleave="this.classList.remove('drag-over')"
             ondrop="d2DropCover(event)">
          <div id="d2CoverDropInner" style="text-align:center;padding:24px 16px;">
            <i class="fa-solid fa-cloud-arrow-up" style="font-size:28px;color:#9ca3af;display:block;margin-bottom:8px;"></i>
            <span style="font-size:13px;color:#6b7280;">Drag & drop foto atau <label for="d2CoverInput" style="color:#123C24;cursor:pointer;text-decoration:underline;font-weight:600;">klik untuk upload</label></span>
            <span style="font-size:11px;color:#9ca3af;display:block;margin-top:4px;">JPG, PNG, WEBP — maks 5MB</span>
          </div>
          <img id="d2CoverPreview" src="" alt="" style="display:none;width:100%;height:160px;object-fit:cover;border-radius:8px;"
               onerror="this.style.display='none';document.getElementById('d2CoverDropInner').style.display='block'">
          <button type="button" id="d2CoverRemove" onclick="d2RemoveCover()" style="display:none;position:absolute;top:8px;right:8px;background:rgba(0,0,0,0.6);color:#fff;border:none;border-radius:50%;width:26px;height:26px;cursor:pointer;font-size:14px;line-height:1;">×</button>
        </div>
        <input type="file" id="d2CoverInput" name="cover_image" accept="image/*" style="display:none;" onchange="d2HandleCover(this)">
        <input type="hidden" name="image_path" id="d2ImagePath">
      </div>

      <div class="d2-form-group">
        <label class="d2-label">Gallery Images <span id="d2GalleryCount" style="font-weight:400;color:#9aab96;">0 / 8 foto</span></label>
        <div class="d2-gallery-wrap" id="d2GalleryWrap"></div>
        <label class="d2-gallery-add" for="d2GalleryInput" title="Tambah foto">＋</label>
        <input type="file" id="d2GalleryInput" name="gallery_upload[]" accept="image/*" multiple style="display:none;" onchange="d2AddGallery(this)">
        <input type="hidden" name="gallery" id="d2Gallery">
      </div>
    </form>
  </div>
  <div class="d2-drawer-foot">
    <button class="d2-btn-cancel" onclick="d2CloseDrawer()">Cancel</button>
    <button class="d2-btn-save" onclick="d2SaveForm()">Save Destination</button>
  </div>
</div>

{{-- Delete Modal --}}
<div class="d2-modal-wrap" id="d2DeleteModal">
  <div class="d2-modal">
    <div class="d2-modal-icon">🗑</div>
    <div class="d2-modal-title">Remove Sanctuary</div>
    <div class="d2-modal-body">
      Are you sure you want to permanently remove
      <strong id="d2DeleteName"></strong>?
      This action cannot be undone and all associated data will be lost.
    </div>
    <div class="d2-modal-actions">
      <button class="d2-btn-cancel" onclick="d2CloseDelete()">Cancel</button>
      <form id="d2DeleteForm" method="POST" style="display:inline">
        @csrf
        @method('DELETE')
        <button type="submit" class="d2-btn-del-confirm">Yes, Remove</button>
      </form>
    </div>
  </div>
</div>

@endsection

@section('scripts')
<script>
// Routing
const D2_STORE_URL   = '{{route("admin.destinations.store")}}';
const D2_UPDATE_BASE = '{{url("admin/destinations")}}';
const D2_DELETE_BASE = '{{url("admin/destinations")}}';
const D2_BASE_URL    = '{{rtrim(url("/"), "/")}}'; // e.g. http://127.0.0.1:8000

let d2CurrentType = 'all';
let d2GalleryArr   = [];
let d2GalleryFiles = []; // tracks File objects for new uploads
let d2DeleteId    = null;

function d2OpenAdd() {
  document.getElementById('d2DrawerTitle').textContent = 'Add Destination';
  document.getElementById('d2Method').value = 'POST';
  document.getElementById('d2Form').action  = D2_STORE_URL;
  document.getElementById('d2Id').value = '';
  document.getElementById('d2Form').reset();
  d2GalleryArr = [];
  d2GalleryFiles = [];
  document.getElementById('d2GalleryInput').value = '';
  d2RenderGallery();
  d2SetCoverPreview(null);
  document.getElementById('d2Drawer').classList.add('d2-open');
  document.getElementById('d2Backdrop').classList.add('d2-open');
}

function d2OpenEdit(d) {
  document.getElementById('d2DrawerTitle').textContent = 'Edit Destination';
  document.getElementById('d2Method').value = 'PATCH';
  document.getElementById('d2Form').action  = D2_UPDATE_BASE + '/' + d.id;
  document.getElementById('d2Id').value = d.id;
  document.getElementById('d2Name').value       = d.name ?? '';
  document.getElementById('d2Regency').value    = d.regency ?? '';
  document.getElementById('d2Zone').value       = d.zone ?? '';
  document.getElementById('d2NatureType').value = d.nature_type ?? '';
  document.getElementById('d2Status').value     = d.status ?? 'draft';
  document.getElementById('d2Desc').value       = d.description ?? '';
  document.getElementById('d2OpenTime').value   = d.open_time ?? '';
  document.getElementById('d2CloseTime').value  = d.close_time ?? '';
  document.getElementById('d2DailyQuota') && (document.getElementById('d2DailyQuota').value = d.daily_quota ?? '');
  document.getElementById('d2Notes').value      = d.notes ?? '';
  document.getElementById('d2ImagePath').value  = d.image_path ?? '';
  // Show existing cover image preview — use relative URL for Laragon/artisan serve compatibility
  const imgPath = d.image_path
    ? (d.image_path.startsWith('http') ? d.image_path : D2_BASE_URL + '/' + d.image_path)
    : null;
  d2SetCoverPreview(imgPath);
  d2GalleryArr = Array.isArray(d.gallery) ? d.gallery.filter(p => typeof p === 'string') : (d.gallery ? JSON.parse(d.gallery) : []);
  d2GalleryFiles = [];
  document.getElementById('d2GalleryInput').value = '';
  d2RenderGallery();
  document.getElementById('d2Drawer').classList.add('d2-open');
  document.getElementById('d2Backdrop').classList.add('d2-open');
}

function d2CloseDrawer() {
  document.getElementById('d2Drawer').classList.remove('d2-open');
  document.getElementById('d2Backdrop').classList.remove('d2-open');
}

function d2SaveForm() {
  // Build file input from only the File objects still present in d2GalleryArr
  const dt = new DataTransfer();
  d2GalleryArr.forEach(item => {
    if (item && item.isNew && d2GalleryFiles[item.fileIdx]) {
      dt.items.add(d2GalleryFiles[item.fileIdx]);
    }
  });
  document.getElementById('d2GalleryInput').files = dt.files;

  // Sync server-side paths to hidden field
  const serverPaths = d2GalleryArr.filter(x => typeof x === 'string' && !x.startsWith('data:'));
  document.getElementById('d2Gallery').value = JSON.stringify(serverPaths);

  const form = document.getElementById('d2Form');
  form.enctype = 'multipart/form-data';
  form.submit();
}

function d2OpenDelete(id, name) {
  d2DeleteId = id;
  document.getElementById('d2DeleteName').textContent = name;
  document.getElementById('d2DeleteForm').action = D2_DELETE_BASE + '/' + id;
  document.getElementById('d2DeleteModal').classList.add('d2-open');
}

function d2CloseDelete() {
  document.getElementById('d2DeleteModal').classList.remove('d2-open');
  d2DeleteId = null;
}

function d2FilterType(type, btn) {
  d2CurrentType = type;
  document.querySelectorAll('.d2-tab').forEach(t => t.classList.remove('d2-tab--active'));
  if (btn) btn.classList.add('d2-tab--active');
  d2ApplyFilters();
}

function d2ApplyFilters() {
  const status = document.getElementById('d2StatusFilter').value;
  const search = (document.getElementById('d2SearchTop').value || '').toLowerCase();
  document.querySelectorAll('#d2Tbody tr[data-id]').forEach(row => {
    const nt   = (row.dataset.nt || '').toLowerCase();
    const st   = (row.dataset.status || '').toLowerCase();
    const text = row.textContent.toLowerCase();
    const matchType   = d2CurrentType === 'all' || nt.includes(d2CurrentType);
    const matchStatus = !status || st === status;
    const matchSearch = !search || text.includes(search);
    row.style.display = (matchType && matchStatus && matchSearch) ? '' : 'none';
  });
}

function d2RenderGallery() {
  const wrap = document.getElementById('d2GalleryWrap');
  wrap.innerHTML = '';
  d2GalleryArr.forEach((item, i) => {
    const src = typeof item === 'string' ? d2Fmt(item) : item.preview;
    const div = document.createElement('div');
    div.style.cssText = 'position:relative;display:inline-block;';
    const img = document.createElement('img');
    img.src = src;
    img.className = 'd2-gallery-item';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.innerHTML = '\u00d7';
    btn.style.cssText = 'position:absolute;top:3px;right:3px;width:20px;height:20px;border-radius:50%;background:rgba(0,0,0,0.65);color:#fff;border:none;cursor:pointer;font-size:13px;line-height:1;padding:0;display:flex;align-items:center;justify-content:center;';
    btn.onclick = (() => {
      const idx = i;
      return () => {
        d2GalleryArr.splice(idx, 1);
        d2RenderGallery();
      };
    })();
    div.appendChild(img);
    div.appendChild(btn);
    wrap.appendChild(div);
  });
  document.getElementById('d2Gallery').value = JSON.stringify(
    d2GalleryArr.filter(x => typeof x === 'string')
  );
}

function d2AddGallery(input) {
  if (!input || !input.files) return;
  Array.from(input.files).forEach(file => {
    if (!file.type.startsWith('image/')) return;
    if (d2GalleryArr.length >= 8) return;
    const fileIdx = d2GalleryFiles.length;
    d2GalleryFiles.push(file);
    const reader = new FileReader();
    reader.onload = e => {
      d2GalleryArr.push({ preview: e.target.result, isNew: true, fileIdx: fileIdx });
      d2RenderGallery();
    };
    reader.readAsDataURL(file);
  });
  // Reset so the same file can be re-selected next time
  input.value = '';
}

function d2Fmt(path) {
  if (!path) return '';
  if (path.startsWith('http') || path.startsWith('data:') || path.startsWith('/')) return path;
  return '/' + path;
}

// Wire up search
document.getElementById('d2SearchTop').addEventListener('input', d2ApplyFilters);

// Auto-dismiss toast after 4s
const t = document.getElementById('d2Toast');
if (t) setTimeout(() => t.remove(), 4000);

// ── Cover image upload functions ──────────────────────────────────────────────
function d2HandleCover(input) {
  if (!input.files || !input.files[0]) return;
  const file = input.files[0];
  if (file.size > 5 * 1024 * 1024) { alert('File terlalu besar. Maksimal 5MB.'); input.value=''; return; }
  const reader = new FileReader();
  reader.onload = e => d2SetCoverPreview(e.target.result);
  reader.readAsDataURL(file);
}

function d2DropCover(event) {
  event.preventDefault();
  document.getElementById('d2CoverDrop').classList.remove('drag-over');
  const file = event.dataTransfer.files[0];
  if (!file || !file.type.startsWith('image/')) return;
  if (file.size > 5 * 1024 * 1024) { alert('File terlalu besar. Maksimal 5MB.'); return; }
  // Transfer to file input
  const dt = new DataTransfer();
  dt.items.add(file);
  const input = document.getElementById('d2CoverInput');
  input.files = dt.files;
  const reader = new FileReader();
  reader.onload = e => d2SetCoverPreview(e.target.result);
  reader.readAsDataURL(file);
}

function d2SetCoverPreview(src) {
  const preview  = document.getElementById('d2CoverPreview');
  const inner    = document.getElementById('d2CoverDropInner');
  const removeBtn = document.getElementById('d2CoverRemove');
  if (src) {
    preview.src = src;
    preview.style.display = 'block';
    inner.style.display   = 'none';
    removeBtn.style.display = 'block';
  } else {
    preview.src = '';
    preview.style.display   = 'none';
    inner.style.display     = 'block';
    removeBtn.style.display = 'none';
  }
}

function d2RemoveCover() {
  document.getElementById('d2CoverInput').value = '';
  document.getElementById('d2ImagePath').value  = '';
  d2SetCoverPreview(null);
}

// Make cover drop zone clickable
document.getElementById('d2CoverDrop') && document.getElementById('d2CoverDrop').addEventListener('click', function(e) {
  if (e.target.closest('#d2CoverRemove')) return;
  document.getElementById('d2CoverInput').click();
});
</script>
@endsection