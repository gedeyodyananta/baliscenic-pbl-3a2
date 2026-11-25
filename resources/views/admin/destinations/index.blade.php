@extends('layouts.admin')
@section('title', 'Manage Destinations — Bali SCENIC')
@section('page_title', 'Manage Destinations')

@section('top_actions')
    <button type="button" onclick="d2OpenAdd()" class="adm-btn adm-btn-primary adm-btn-sm">
        <i class="fa-solid fa-plus"></i> Add Destination
    </button>
@endsection

@section('styles')
<style>
/* ── Page shell ───────────────────────────────────────────────── */
.d2-page { background:#f0f2ee; min-height:100%; padding:20px 24px 40px; }

/* ── Toast ───────────────────────────────────────────────────── */
.d2-toast {
    position:fixed; top:20px; right:24px; z-index:9999;
    background:#15803d; color:#fff; border-radius:8px;
    padding:12px 16px; display:flex; align-items:center; gap:10px;
    font-size:13px; box-shadow:0 4px 16px rgba(0,0,0,0.18);
    animation: d2-fadein 0.3s ease;
}
.d2-toast-err { background:#dc2626; }
.d2-toast-close { background:none; border:none; color:#fff; cursor:pointer; font-size:16px; line-height:1; padding:0; margin-left:8px; }
@keyframes d2-fadein { from{opacity:0;transform:translateY(-10px)} to{opacity:1;transform:translateY(0)} }

/* ── Page header ─────────────────────────────────────────────── */
.d2-header { margin-bottom:18px; }
.d2-breadcrumb { display:flex; align-items:center; gap:6px; font-size:11px; color:#6b7c72; margin-bottom:4px; }
.d2-breadcrumb-dot { width:6px; height:6px; border-radius:50%; background:#C5A85A; display:inline-block; }
.d2-page-title { font-size:22px; font-weight:700; color:#123C24; margin:0; }

/* ── Toolbar ─────────────────────────────────────────────────── */
.d2-toolbar {
    display:flex; align-items:center; gap:12px; flex-wrap:wrap;
    background:#fff; border-radius:10px; padding:12px 16px;
    margin-bottom:16px; box-shadow:0 2px 8px rgba(18,60,36,0.06);
}
.d2-search-wrap {
    position:relative; flex:1; min-width:200px;
}
.d2-search-icon {
    position:absolute; left:10px; top:50%; transform:translateY(-50%);
    color:#9ca3af; font-size:13px;
}
.d2-search-input {
    width:100%; padding:7px 10px 7px 32px;
    border:1px solid #d1d5db; border-radius:7px;
    font-size:13px; outline:none; color:#374151;
    background:#fafafa;
}
.d2-search-input:focus { border-color:#123C24; background:#fff; }

/* Type tabs */
.d2-tabs { display:flex; gap:6px; flex-wrap:wrap; }
.d2-tab {
    padding:5px 13px; border-radius:20px; border:1.5px solid #d1d5db;
    background:#fff; color:#374151; font-size:12px; cursor:pointer;
    transition:all 0.15s ease; white-space:nowrap;
}
.d2-tab:hover { border-color:#123C24; color:#123C24; }
.d2-tab--active { background:#123C24; color:#fff; border-color:#123C24; }

/* Status dropdown */
.d2-status-sel {
    padding:6px 12px; border:1.5px solid #d1d5db; border-radius:7px;
    font-size:12px; color:#374151; background:#fff; cursor:pointer;
    outline:none;
}
.d2-status-sel:focus { border-color:#123C24; }

/* ── Table panel ─────────────────────────────────────────────── */
.d2-panel {
    background:#fff; border-radius:12px;
    box-shadow:0 2px 16px rgba(18,60,36,0.07);
    overflow:hidden;
}
.d2-table { width:100%; border-collapse:collapse; }
.d2-table thead th {
    padding:11px 14px; text-align:left;
    font-size:11px; font-weight:600; letter-spacing:0.05em;
    color:#6b7c72; text-transform:uppercase;
    background:#f8faf7; border-bottom:1px solid #e8ede6;
}
.d2-table tbody tr { border-bottom:1px solid #f1f5ef; transition:background 0.1s; }
.d2-table tbody tr:last-child { border-bottom:none; }
.d2-table tbody tr:hover { background:#f8faf7; }
.d2-table td { padding:12px 14px; vertical-align:middle; }

/* Thumbnail */
.d2-thumb {
    width:56px; height:56px; border-radius:8px;
    object-fit:cover; display:block;
}
.d2-thumb-empty {
    width:56px; height:56px; border-radius:8px;
    background:#f1f5ef; display:flex; align-items:center;
    justify-content:center; color:#9ca3af; font-size:20px;
}

/* Sanctuary details cell */
.d2-det-name { font-weight:700; color:#123C24; font-size:14px; }
.d2-det-desc { font-size:12px; color:#6b7c72; margin-top:2px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; max-width:220px; }
.d2-det-tag { font-size:11px; color:#9ca3af; font-style:italic; margin-top:2px; }

/* Regency cell */
.d2-reg-name { font-size:13px; color:#374151; display:flex; align-items:center; gap:5px; }
.d2-reg-zone { font-size:11px; color:#9ca3af; margin-top:2px; }

/* Nature type badge */
.d2-badge {
    display:inline-block; padding:3px 10px; border-radius:20px;
    font-size:11px; font-weight:600;
}
.d2-badge-waterfall { background:#d1fae5; color:#065f46; }
.d2-badge-lake      { background:#dbeafe; color:#1e40af; }
.d2-badge-rice, .d2-badge-terrace { background:#fef9c3; color:#854d0e; }
.d2-badge-mountain  { background:#ffedd5; color:#9a3412; }
.d2-badge-beach     { background:#e0f2fe; color:#0369a1; }
.d2-badge-temple    { background:#ede9fe; color:#5b21b6; }
.d2-badge-forest    { background:#dcfce7; color:#15803d; }
.d2-badge-default   { background:#f3f4f6; color:#374151; }

/* Status badge */
.d2-status {
    display:inline-block; padding:3px 10px; border-radius:20px;
    font-size:11px; font-weight:600;
}
.d2-status-active     { background:#dcfce7; color:#15803d; }
.d2-status-restricted { background:#ffedd5; color:#c2410c; }
.d2-status-seasonal   { background:#fef3c7; color:#b45309; }
.d2-status-draft      { background:#f3f4f6; color:#6b7280; }

/* Quota */
.d2-quota-num { font-size:12px; font-weight:600; color:#374151; display:block; margin-bottom:3px; }
.d2-quota-bar { height:4px; border-radius:2px; background:#e5e7eb; overflow:hidden; min-width:70px; }
.d2-quota-fill { height:100%; border-radius:2px; background:#15803d; }
.d2-quota-fill--warn { background:#ea580c; }
.d2-quota-fill--danger { background:#dc2626; }

/* Actions */
.d2-act-edit {
    display:inline-flex; align-items:center; gap:5px;
    padding:5px 11px; border-radius:6px;
    border:1.5px solid #123C24; color:#123C24;
    background:#fff; font-size:12px; cursor:pointer;
    transition:all 0.15s;
}
.d2-act-edit:hover { background:#123C24; color:#fff; }
.d2-act-del {
    display:inline-flex; align-items:center;
    padding:5px 8px; border-radius:6px;
    border:1.5px solid #fca5a5; color:#dc2626;
    background:#fff; font-size:12px; cursor:pointer;
    transition:all 0.15s; margin-left:6px;
}
.d2-act-del:hover { background:#dc2626; color:#fff; border-color:#dc2626; }

/* Table footer */
.d2-table-footer {
    padding:12px 16px; font-size:12px; color:#6b7c72;
    background:#f8faf7; border-top:1px solid #e8ede6;
    display:flex; align-items:center; justify-content:space-between;
}

/* Pagination */
.d2-pagination { display:flex; gap:4px; align-items:center; }
.d2-page-btn {
    padding:4px 12px; border-radius:6px; border:1.5px solid #d1d5db;
    background:#fff; color:#374151; font-size:12px; cursor:pointer;
    text-decoration:none; display:inline-flex; align-items:center;
    transition:all 0.15s;
}
.d2-page-btn:hover, .d2-page-btn--active { background:#123C24; color:#fff; border-color:#123C24; }
.d2-page-btn--disabled { opacity:0.4; pointer-events:none; }

/* ── Drawer (Edit/Add panel) ─────────────────────────────────── */
.d2-backdrop {
    position:fixed; inset:0; background:rgba(0,0,0,0.4);
    z-index:999; display:none;
}
.d2-backdrop.show { display:block; }
.d2-drawer {
    position:fixed; top:0; right:0; height:100vh; width:520px;
    background:#fff; box-shadow:-8px 0 32px rgba(0,0,0,0.15);
    transform:translateX(100%); transition:transform 0.3s ease;
    z-index:1000; display:flex; flex-direction:column;
}
.d2-drawer.open { transform:translateX(0); }
.d2-drawer-header {
    padding:20px 24px 14px; border-bottom:1px solid #e8ede6;
    display:flex; align-items:flex-start; justify-content:space-between;
    flex-shrink:0;
}
.d2-drawer-eyebrow { font-size:10px; letter-spacing:0.1em; color:#9ca3af; text-transform:uppercase; display:block; margin-bottom:4px; }
.d2-drawer-id { background:#dcfce7; color:#15803d; border-radius:4px; padding:2px 7px; font-size:11px; font-weight:600; margin-left:8px; }
.d2-drawer-title { font-size:18px; font-weight:700; color:#123C24; margin:0; }
.d2-drawer-x { background:none; border:none; font-size:22px; color:#9ca3af; cursor:pointer; padding:0; line-height:1; }
.d2-drawer-x:hover { color:#374151; }
.d2-drawer-body { flex:1; overflow-y:auto; padding:20px 24px; }
.d2-drawer-footer { padding:16px 24px; border-top:1px solid #e8ede6; display:flex; gap:10px; justify-content:flex-end; flex-shrink:0; }

/* Drawer form elements */
.d2-row { display:grid; gap:12px; margin-bottom:14px; }
.d2-row-2 { grid-template-columns:1fr 1fr; }
.d2-row-4 { grid-template-columns:1fr auto 1fr 1fr; align-items:center; }
.d2-field-label { font-size:11px; font-weight:600; color:#374151; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px; }
.d2-minput {
    width:100%; padding:8px 10px; border:1.5px solid #d1d5db;
    border-radius:7px; font-size:13px; color:#374151;
    background:#fff; outline:none; transition:border-color 0.15s;
    font-family:inherit;
}
.d2-minput:focus { border-color:#123C24; }
.d2-minput-wrap { position:relative; }
.d2-minput-pin { position:absolute; left:9px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:13px; }
.d2-minput--icon { padding-left:28px; }
.d2-minput-to { text-align:center; font-size:12px; color:#9ca3af; padding-top:8px; }

/* Rich text editor */
.d2-editor-wrap { border:1.5px solid #d1d5db; border-radius:7px; overflow:hidden; }
.d2-editor-wrap:focus-within { border-color:#123C24; }
.d2-editor-toolbar {
    display:flex; align-items:center; gap:4px; padding:6px 10px;
    background:#f8faf7; border-bottom:1px solid #e8ede6;
}
.d2-editor-toolbar button {
    padding:3px 8px; border:1px solid #d1d5db; border-radius:4px;
    background:#fff; cursor:pointer; font-size:12px; color:#374151;
}
.d2-editor-toolbar button:hover { background:#f1f5ef; }
.d2-editor-area {
    min-height:80px; padding:10px; font-size:13px;
    color:#374151; outline:none; line-height:1.5;
}
.d2-editor-area:empty:before { content:attr(data-placeholder); color:#9ca3af; }

/* Gallery */
.d2-gallery-label { display:flex; justify-content:space-between; font-size:12px; color:#6b7c72; margin-bottom:6px; }
.d2-gallery-grid { display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; }
.d2-gallery-item { position:relative; border-radius:7px; overflow:hidden; aspect-ratio:1; }
.d2-gallery-item img { width:100%; height:100%; object-fit:cover; display:block; }
.d2-gallery-rm {
    position:absolute; top:4px; right:4px; width:20px; height:20px;
    border-radius:50%; background:rgba(0,0,0,0.6); color:#fff;
    border:none; cursor:pointer; font-size:12px; display:flex;
    align-items:center; justify-content:center; line-height:1;
}
.d2-gallery-slot {
    border:2px dashed #d1d5db; border-radius:7px; aspect-ratio:1;
    display:flex; flex-direction:column; align-items:center;
    justify-content:center; cursor:pointer; color:#9ca3af;
    font-size:11px; gap:4px; transition:border-color 0.15s;
}
.d2-gallery-slot:hover { border-color:#123C24; color:#123C24; }

/* Status toggle */
.d2-toggle-row {
    display:flex; align-items:center; justify-content:space-between;
    padding:12px 0; border-top:1px solid #f1f5ef; margin-top:8px;
}
.d2-toggle-label { font-size:13px; font-weight:600; color:#374151; }
.d2-toggle-hint { font-size:11px; color:#9ca3af; margin-top:2px; }

/* ── Delete modal ────────────────────────────────────────────── */
.d2-modal-overlay {
    position:fixed; inset:0; background:rgba(0,0,0,0.5);
    display:flex; align-items:center; justify-content:center;
    z-index:1100;
}
.d2-modal-box {
    background:#fff; border-radius:12px; padding:28px;
    width:400px; max-width:90vw;
    box-shadow:0 8px 32px rgba(0,0,0,0.18);
}
.d2-del-icon {
    width:52px; height:52px; border-radius:50%; background:#fee2e2;
    display:flex; align-items:center; justify-content:center;
    margin:0 auto 16px;
}
.d2-del-title { font-size:18px; font-weight:700; color:#111827; text-align:center; margin:0 0 8px; }
.d2-del-body { font-size:13px; color:#6b7c72; text-align:center; margin:0 0 16px; }
.d2-del-warn {
    background:#fefce8; border:1px solid #fde68a; border-radius:7px;
    padding:10px 12px; font-size:12px; color:#92400e;
    display:flex; gap:8px; align-items:flex-start; margin-bottom:16px;
}
.d2-del-actions { display:flex; gap:10px; justify-content:flex-end; }
.d2-del-confirm {
    padding:8px 16px; border-radius:7px; background:#dc2626;
    color:#fff; border:none; cursor:pointer; font-size:13px;
    font-weight:600; display:inline-flex; align-items:center; gap:6px;
}
.d2-del-confirm:hover { background:#b91c1c; }
</style>
@endsection

@section('content')
@php
    use Illuminate\Support\Str;
    // Determine active bookings count safely
    $activeBookingCount = 0;
    try {
        if (class_exists(\App\Models\Booking::class)) {
            $activeBookingCount = \App\Models\Booking::where('status','pending')->count();
        }
    } catch (\Throwable $e) {
        $activeBookingCount = 0;
    }
@endphp

<div class="d2-page">

{{-- Toast flash --}}
@if(session('success'))
<div class="d2-toast" id="d2Toast">
    <i class="fa-solid fa-circle-check"></i>
    {{session('success')}}
    <button onclick="this.parentElement.remove()" class="d2-toast-close">&times;</button>
</div>
<script>setTimeout(()=>{ const t=document.getElementById('d2Toast'); if(t) t.remove(); }, 4000);</script>
@endif
@if($errors->any())
<div class="d2-toast d2-toast-err">
    <i class="fa-solid fa-circle-xmark"></i>
    {{$errors->first()}}
    <button onclick="this.parentElement.remove()" class="d2-toast-close">&times;</button>
</div>
@endif

{{-- Page header --}}
<div class="d2-header">
    <div class="d2-breadcrumb">
        <span class="d2-breadcrumb-dot"></span>
        <span>Admin</span>
        <span>›</span>
        <span>Sanctuary Registry</span>
    </div>
    <h2 class="d2-page-title">Manage Destinations</h2>
</div>

{{-- Toolbar --}}
<div class="d2-toolbar">
    <div class="d2-search-wrap">
        <i class="fa-solid fa-magnifying-glass d2-search-icon"></i>
        <input type="text" id="d2SearchInput" class="d2-search-input"
               placeholder="Search sanctuary name, region, or type..."
               value="{{request('search')}}" oninput="d2ApplyFilters()">
    </div>

    <div class="d2-tabs">
        <button type="button" class="d2-tab d2-tab--active" data-type="all" onclick="d2FilterType(this,'all')">All Types</button>
        <button type="button" class="d2-tab" data-type="waterfall" onclick="d2FilterType(this,'waterfall')">Waterfalls</button>
        <button type="button" class="d2-tab" data-type="rice terrace" onclick="d2FilterType(this,'rice terrace')">Rice Terraces</button>
        <button type="button" class="d2-tab" data-type="lake" onclick="d2FilterType(this,'lake')">Lakes</button>
        <button type="button" class="d2-tab" data-type="mountain" onclick="d2FilterType(this,'mountain')">Mountains</button>
        <button type="button" class="d2-tab" data-type="beach" onclick="d2FilterType(this,'beach')">Beaches</button>
    </div>

    <select class="d2-status-sel" id="d2StatusSel" onchange="d2ApplyFilters()">
        <option value="all">Status: All Sanctuaries</option>
        <option value="published">Active / Open</option>
        <option value="draft">Inactive</option>
    </select>
</div>

{{-- Table panel --}}
<div class="d2-panel">
    @if($destinations->isEmpty())
        <div style="padding:56px 24px;text-align:center;color:#9ca3af;">
            <i class="fa-solid fa-map-location-dot" style="font-size:32px;display:block;margin-bottom:12px;"></i>
            No sanctuaries recorded yet.
            <button onclick="d2OpenAdd()" class="adm-btn adm-btn-primary adm-btn-sm" style="margin-left:10px;">
                <i class="fa-solid fa-plus"></i> Add First Destination
            </button>
        </div>
    @else
        <table class="d2-table" id="d2Table">
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Sanctuary Details</th>
                    <th>Regency / Location</th>
                    <th>Nature Type</th>
                    <th>Status</th>
                    <th>Daily Quota</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($destinations as $d)
                @php
                    $nt    = strtolower($d->nature_type ?? $d->region ?? '');
                    $quota = (int)($d->daily_quota ?? 0);
                    $booked = (int)($d->booked_today ?? 0);
                    $pct   = $quota > 0 ? round($booked / $quota * 100) : 0;
                    $fillClass = $pct >= 90 ? 'd2-quota-fill--danger' : ($pct >= 70 ? 'd2-quota-fill--warn' : '');
                    $badgeClass = match(true) {
                        str_contains($nt,'waterfall') => 'd2-badge-waterfall',
                        str_contains($nt,'lake')      => 'd2-badge-lake',
                        str_contains($nt,'rice') || str_contains($nt,'terrace') => 'd2-badge-terrace',
                        str_contains($nt,'mountain')  => 'd2-badge-mountain',
                        str_contains($nt,'beach')     => 'd2-badge-beach',
                        str_contains($nt,'temple')    => 'd2-badge-temple',
                        str_contains($nt,'forest')    => 'd2-badge-forest',
                        default                       => 'd2-badge-default',
                    };
                    $statusLabel = match($d->status) {
                        'published' => ['label' => 'Active / Open', 'class' => 'd2-status-active'],
                        default     => ['label' => 'Inactive',      'class' => 'd2-status-draft'],
                    };
                    $desc = Str::limit(strip_tags($d->description ?? ''), 72);
                    $tag  = collect($d->highlights ?? [])->first() ?? '';
                @endphp
                <tr class="d2-tr"
                    data-name="{{strtolower($d->name)}}"
                    data-type="{{$nt}}"
                    data-status="{{$d->status}}">
                    <td>
                        @if($d->image_path)
                            <img src="{{asset($d->image_path)}}" alt="{{$d->name}}" class="d2-thumb">
                        @else
                            <div class="d2-thumb-empty"><i class="fa-solid fa-image"></i></div>
                        @endif
                    </td>
                    <td>
                        <div class="d2-det-name">{{$d->name}}</div>
                        @if($desc)<div class="d2-det-desc">{{$desc}}</div>@endif
                        @if($tag)<div class="d2-det-tag">{{$tag}}</div>@endif
                    </td>
                    <td>
                        <div class="d2-reg-name">
                            <i class="fa-solid fa-location-dot" style="color:#C5A85A;font-size:11px;"></i>
                            {{$d->regency ?: ($d->region ?: '—')}}
                        </div>
                        @if($d->zone)<div class="d2-reg-zone">{{$d->zone}}</div>@endif
                    </td>
                    <td>
                        <span class="d2-badge {{$badgeClass}}">
                            {{$d->nature_type ?: ($d->region ?: '—')}}
                        </span>
                    </td>
                    <td>
                        <span class="d2-status {{$statusLabel['class']}}">{{$statusLabel['label']}}</span>
                    </td>
                    <td>
                        @if($quota > 0)
                        <div class="d2-quota-wrap">
                            <span class="d2-quota-num">{{$booked}}/{{$quota}}</span>
                            <div class="d2-quota-bar">
                                <div class="d2-quota-fill {{$fillClass}}" style="width:{{$pct}}%"></div>
                            </div>
                        </div>
                        @else
                        <span style="color:#9ca3af;font-size:12px;">—</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="d2-act-edit"
                                onclick="d2OpenEdit({{$d->id}}, {{json_encode($d)}})">
                            <i class="fa-solid fa-pen"></i> Edit
                        </button>
                        <button type="button" class="d2-act-del"
                                onclick="d2OpenDelete({{$d->id}}, '{{addslashes($d->name)}}', {{$activeBookingCount}})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="d2-table-footer">
            <span>Showing <span id="d2Count">{{$destinations->count()}}</span> of {{$stats['total']}} sanctuaries</span>
        </div>
    @endif
</div>

</div>{{-- /d2-page --}}

{{-- ══ BACKDROP ══════════════════════════════════════════════════════════ --}}
<div id="d2Backdrop" class="d2-backdrop" onclick="d2CloseDrawer()"></div>

{{-- ══ EDIT / ADD DRAWER ══════════════════════════════════════════════════ --}}
<div id="d2Drawer" class="d2-drawer">
    <div class="d2-drawer-header">
        <div>
            <span class="d2-drawer-eyebrow">Edit Sanctuary Record</span>
            <div style="display:flex;align-items:center;gap:8px;">
                <span class="d2-drawer-title" id="d2DrawerTitle">Edit Destination</span>
                <span class="d2-drawer-id" id="d2DrawerId" style="display:none;"></span>
            </div>
        </div>
        <button type="button" class="d2-drawer-x" onclick="d2CloseDrawer()">&times;</button>
    </div>

    <form id="d2Form" method="POST" enctype="multipart/form-data" style="display:flex;flex-direction:column;flex:1;overflow:hidden;">
        @csrf
        <span id="d2MethodField"></span>

        <div class="d2-drawer-body">

            {{-- Row 1: Name + Nature Type --}}
            <div class="d2-row d2-row-2">
                <div>
                    <div class="d2-field-label">Sanctuary Name</div>
                    <input type="text" name="name" id="d2Name" class="d2-minput" placeholder="Sanctuary name" required>
                </div>
                <div>
                    <div class="d2-field-label">Nature Type</div>
                    <select name="nature_type" id="d2NatureType" class="d2-minput">
                        <option value="">— Select Type —</option>
                        @foreach($natureTypes ?? ['Waterfall','Temple','Mountain','Lake','Forest','Beach','Rice Terrace','Other'] as $nt)
                        <option value="{{$nt}}">{{$nt}}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Row 2: Regency + Zone --}}
            <div class="d2-row d2-row-2">
                <div>
                    <div class="d2-field-label">Regency</div>
                    <div class="d2-minput-wrap">
                        <i class="fa-solid fa-location-dot d2-minput-pin"></i>
                        <input type="text" name="regency" id="d2Regency" class="d2-minput d2-minput--icon" placeholder="e.g. Buleleng">
                    </div>
                </div>
                <div>
                    <div class="d2-field-label">Zone / Area</div>
                    <input type="text" name="zone" id="d2Zone" class="d2-minput" placeholder="e.g. Heritage Zone">
                </div>
            </div>

            {{-- Row 3: Location/Map --}}
            <div>
                <div class="d2-field-label">Full Location / Map Embed</div>
                <input type="text" name="map_embed" id="d2MapEmbed" class="d2-minput" placeholder="Lemukih Village, Sawan, Buleleng Regency">
            </div>
            <div style="margin-bottom:14px;"></div>

            {{-- Row 4: Description editor --}}
            <div>
                <div class="d2-field-label">Description</div>
                <div class="d2-editor-wrap">
                    <div class="d2-editor-toolbar">
                        <button type="button" onclick="d2Fmt('bold')"><b>B</b></button>
                        <button type="button" onclick="d2Fmt('italic')"><i>I</i></button>
                        <button type="button" onclick="d2Fmt('insertUnorderedList')">≡</button>
                    </div>
                    <div id="d2DescEditor" class="d2-editor-area" contenteditable="true" data-placeholder="Detailed sanctuary narrative..."></div>
                    <textarea name="description" id="d2DescHidden" style="display:none;"></textarea>
                </div>
            </div>
            <div style="margin-bottom:14px;"></div>

            {{-- Row 5: Gallery --}}
            <div>
                <div class="d2-gallery-label">
                    <span>Gallery Images (Max 8)</span>
                    <span id="d2GalleryCount">0 of 8 Photos</span>
                </div>
                <div class="d2-gallery-grid" id="d2GalleryGrid">
                    <label class="d2-gallery-slot" for="d2GalleryInput">
                        <i class="fa-solid fa-image" style="font-size:20px;"></i>
                        <span>+ Upload Photo</span>
                        <input type="file" id="d2GalleryInput" name="gallery_upload[]"
                               accept="image/*" multiple style="display:none;"
                               onchange="d2AddGallery(this)">
                    </label>
                </div>
            </div>
            <div style="margin-bottom:14px;"></div>

            {{-- Row 6: Hours + Quota --}}
            <div class="d2-row d2-row-4">
                <div>
                    <div class="d2-field-label">Open Time</div>
                    <input type="text" name="open_time" id="d2OpenTime" class="d2-minput" placeholder="06:30 AM">
                </div>
                <div class="d2-minput-to">to</div>
                <div>
                    <div class="d2-field-label">Close Time</div>
                    <input type="text" name="close_time" id="d2CloseTime" class="d2-minput" placeholder="05:30 PM">
                </div>
                <div>
                    <div class="d2-field-label">Daily Quota</div>
                    <input type="number" name="daily_quota" id="d2Quota" class="d2-minput" placeholder="250" min="0">
                </div>
            </div>

            {{-- Row 7: Notes --}}
            <div>
                <div class="d2-field-label">Notes / Rules</div>
                <textarea name="notes" id="d2Notes" class="d2-minput" rows="2"
                          placeholder="Zero single-use plastics permitted..."
                          style="resize:vertical;"></textarea>
            </div>

            {{-- Row 8: Status toggle --}}
            <div class="d2-toggle-row">
                <div>
                    <div class="d2-toggle-label">Destination Status</div>
                    <div class="d2-toggle-hint">Controls public visibility and reservation availability</div>
                </div>
                <label class="pay-toggle">
                    <input type="checkbox" id="d2Status" name="status" value="published" checked
                           onchange="this.value=this.checked?'published':'draft'; document.getElementById('d2StatusLbl').textContent=this.checked?'Active':'Inactive';">
                    <span class="pay-toggle-track"></span>
                    <span class="pay-toggle-label" id="d2StatusLbl">Active</span>
                </label>
            </div>

        </div>{{-- /drawer-body --}}

        <div class="d2-drawer-footer">
            <button type="button" onclick="d2CloseDrawer()" class="adm-btn adm-btn-outline">Cancel</button>
            <button type="submit" class="adm-btn adm-btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Save Destination
            </button>
        </div>
    </form>
</div>

{{-- ══ DELETE MODAL ═══════════════════════════════════════════════════════ --}}
<div id="d2DelModal" class="d2-modal-overlay" style="display:none;">
    <div class="d2-modal-box">
        <div class="d2-del-icon">
            <i class="fa-solid fa-triangle-exclamation" style="color:#dc2626;font-size:20px;"></i>
        </div>
        <h3 class="d2-del-title">Delete Destination?</h3>
        <p class="d2-del-body">
            Are you sure you want to delete this sanctuary? This will disable future bookings and cannot be undone.
        </p>
        <div class="d2-del-warn" id="d2DelWarn" style="display:none;">
            <i class="fa-solid fa-circle-info" style="color:#ca8a04;font-size:12px;flex-shrink:0;margin-top:2px;"></i>
            <span id="d2DelWarnText"></span>
        </div>
        <div class="d2-del-actions">
            <button type="button" onclick="d2CloseDelete()" class="adm-btn adm-btn-outline">Cancel</button>
            <form id="d2DelForm" method="POST" style="margin:0;">
                @csrf @method('DELETE')
                <button type="submit" class="d2-del-confirm">
                    <i class="fa-solid fa-trash"></i> Yes, Delete Destination
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
const D2_STORE = "{{route('admin.destinations.store')}}";

// ── Drawer open/close ─────────────────────────────────────────────────────────
function d2OpenDrawer() {
    document.getElementById('d2Drawer').classList.add('open');
    document.getElementById('d2Backdrop').classList.add('show');
}
function d2CloseDrawer() {
    document.getElementById('d2Drawer').classList.remove('open');
    document.getElementById('d2Backdrop').classList.remove('show');
}

// ── Open edit ─────────────────────────────────────────────────────────────────
function d2OpenEdit(id, d) {
    const form = document.getElementById('d2Form');
    document.getElementById('d2DrawerTitle').textContent = 'Edit Destination — ' + d.name;
    document.getElementById('d2DrawerId').textContent = 'ID #BAL-' + String(id).padStart(4,'0');
    document.getElementById('d2DrawerId').style.display = 'inline-block';
    document.getElementById('d2MethodField').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    form.action = '/admin/destinations/' + id;

    document.getElementById('d2Name').value      = d.name || '';
    document.getElementById('d2NatureType').value = d.nature_type || d.region || '';
    document.getElementById('d2Regency').value    = d.regency || d.region || '';
    document.getElementById('d2Zone').value       = d.zone || '';
    document.getElementById('d2MapEmbed').value   = d.map_embed || '';
    document.getElementById('d2OpenTime').value   = d.open_time || (d.meta && d.meta.open_time) || '06:30 AM';
    document.getElementById('d2CloseTime').value  = d.close_time || (d.meta && d.meta.close_time) || '05:30 PM';
    document.getElementById('d2Quota').value      = d.daily_quota || '';
    document.getElementById('d2Notes').value      = d.notes || '';
    document.getElementById('d2DescEditor').innerHTML = d.description || '';

    const chk = document.getElementById('d2Status');
    chk.checked = (d.status === 'published');
    chk.value   = d.status || 'draft';
    document.getElementById('d2StatusLbl').textContent = chk.checked ? 'Active' : 'Inactive';

    d2RenderGallery(Array.isArray(d.gallery) ? d.gallery : []);
    d2OpenDrawer();
}

// ── Open add ─────────────────────────────────────────────────────────────────
function d2OpenAdd() {
    const form = document.getElementById('d2Form');
    document.getElementById('d2DrawerTitle').textContent = 'Add New Destination';
    document.getElementById('d2DrawerId').style.display = 'none';
    document.getElementById('d2MethodField').innerHTML = '';
    form.action = D2_STORE;
    form.reset();
    document.getElementById('d2DescEditor').innerHTML = '';
    const chk = document.getElementById('d2Status');
    chk.checked = true; chk.value = 'published';
    document.getElementById('d2StatusLbl').textContent = 'Active';
    d2RenderGallery([]);
    d2OpenDrawer();
}

// ── Sync editor on submit ─────────────────────────────────────────────────────
document.getElementById('d2Form').addEventListener('submit', function() {
    const h = document.getElementById('d2DescHidden');
    if (h) h.value = document.getElementById('d2DescEditor').innerHTML;
});

// ── Rich text ─────────────────────────────────────────────────────────────────
function d2Fmt(cmd) {
    document.getElementById('d2DescEditor').focus();
    document.execCommand(cmd, false, null);
}

// ── Gallery ───────────────────────────────────────────────────────────────────
let d2GalleryPaths = [];

function d2RenderGallery(paths) {
    d2GalleryPaths = paths.slice();
    const grid = document.getElementById('d2GalleryGrid');
    const slot = grid.querySelector('.d2-gallery-slot');
    grid.innerHTML = '';
    paths.forEach((p, i) => {
        const w = document.createElement('div');
        w.className = 'd2-gallery-item';
        w.innerHTML = `<img src="${p.startsWith('http') || p.startsWith('data:') ? p : '/' + p}" alt="">
            <button type="button" class="d2-gallery-rm" onclick="d2RemoveGallery(${i})">&times;</button>`;
        grid.appendChild(w);
    });
    if (slot) grid.appendChild(slot);
    document.getElementById('d2GalleryCount').textContent = paths.length + ' of 8 Photos';
}

function d2RemoveGallery(i) { d2GalleryPaths.splice(i,1); d2RenderGallery(d2GalleryPaths); }

function d2AddGallery(input) {
    Array.from(input.files).forEach(file => {
        if (d2GalleryPaths.length >= 8) return;
        const r = new FileReader();
        r.onload = e => { d2GalleryPaths.push(e.target.result); d2RenderGallery(d2GalleryPaths); };
        r.readAsDataURL(file);
    });
}

// ── Delete modal ──────────────────────────────────────────────────────────────
function d2OpenDelete(id, name, activeBookings) {
    document.getElementById('d2DelForm').action = '/admin/destinations/' + id;
    const warn = document.getElementById('d2DelWarn');
    if (activeBookings > 0) {
        document.getElementById('d2DelWarnText').textContent =
            activeBookings + ' active booking(s) will be flagged for reassignment.';
        warn.style.display = 'flex';
    } else {
        warn.style.display = 'none';
    }
    document.getElementById('d2DelModal').style.display = 'flex';
}

function d2CloseDelete() {
    document.getElementById('d2DelModal').style.display = 'none';
}

document.getElementById('d2DelModal').addEventListener('click', function(e) {
    if (e.target === this) d2CloseDelete();
});

// ── Filter / search ───────────────────────────────────────────────────────────
let d2CurrentType = 'all';

function d2FilterType(btn, type) {
    d2CurrentType = type;
    document.querySelectorAll('.d2-tab').forEach(t => t.classList.remove('d2-tab--active'));
    btn.classList.add('d2-tab--active');
    d2ApplyFilters();
}

function d2ApplyFilters() {
    const q      = (document.getElementById('d2SearchInput').value || '').toLowerCase();
    const status = document.getElementById('d2StatusSel').value;
    let visible  = 0;
    document.querySelectorAll('#d2Table tbody tr.d2-tr').forEach(row => {
        const name   = row.dataset.name   || '';
        const type   = row.dataset.type   || '';
        const rowSt  = row.dataset.status || '';
        const matchQ = !q || name.includes(q) || type.includes(q);
        const matchT = d2CurrentType === 'all' || type.includes(d2CurrentType);
        const matchS = status === 'all' || rowSt === status;
        const show   = matchQ && matchT && matchS;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    const c = document.getElementById('d2Count');
    if (c) c.textContent = visible;
}

// ── Open edit if ?edit= param present ────────────────────────────────────────
@if(request('edit') && $selected)
d2OpenEdit({{$selected->id}}, {{json_encode($selected)}});
@endif
</script>
@endsection
