@extends('layouts.admin')
@section('title', 'Manage Destinations — Bali SCENIC')
@section('page_title', 'Manage Destinations')

@section('top_actions')
    <button type="button" onclick="openAddModal()" class="adm-btn adm-btn-primary adm-btn-sm">
        <i class="fa-solid fa-plus"></i> Add Destination
    </button>
@endsection

@section('content')
@php
    use Illuminate\Support\Str;
    $activeBookingCount = \App\Models\Booking::where('status','pending')->count();
@endphp

{{-- Flash --}}
@if(session('success'))
<div class="dest-flash dest-flash--success">
    <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    <button onclick="this.parentElement.remove()" class="dest-flash-close">&times;</button>
</div>
@endif
@if($errors->any())
<div class="dest-flash" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;">
    <i class="fa-solid fa-circle-xmark"></i>
    {{ $errors->first() }}
    <button onclick="this.parentElement.remove()" class="dest-flash-close">&times;</button>
</div>
@endif

{{-- ── Page header ─────────────────────────────────────────────────────── --}}
<div class="dest-page-header">
    <div>
        <div class="dest-breadcrumb">
            <span class="dest-breadcrumb-dot"></span>
            <span>Sanctuary Registry</span>
            <span class="dest-breadcrumb-sep">•</span>
            <span>Conservation Zone Co...</span>
        </div>
        <h2 class="dest-page-title">Manage Destinations</h2>
    </div>
</div>

{{-- ── Search + type tabs ───────────────────────────────────────────────── --}}
<div class="dest-toolbar">
    <form method="GET" class="dest-search-form" id="destSearchForm">
        <div class="dest-search-wrap">
            <i class="fa-solid fa-magnifying-glass dest-search-icon"></i>
            <input type="text" name="search" id="destSearchInput" class="dest-search-input"
                   placeholder="Search sanctuary name, region, or type..."
                   value="{{ request('search') }}">
        </div>
    </form>

    <div class="dest-type-tabs">
        @php
            $types = ['all' => 'All Types'] + $destinations->pluck('region')->filter()->unique()->sort()->mapWithKeys(fn($r) => [$r => $r])->toArray();
        @endphp
        @foreach($types as $val => $label)
        <button type="button"
                class="dest-type-tab {{ (request('type','all') === $val) ? 'dest-type-tab--active' : '' }}"
                onclick="filterByType('{{ $val }}')">
            {{ $label }}
        </button>
        @endforeach
    </div>
</div>

{{-- ── Table ───────────────────────────────────────────────────────────── --}}
<div class="dest-list-panel">
    @if($destinations->isEmpty())
        <div class="adm-empty" style="padding:56px 24px;text-align:center;">
            <i class="fa-solid fa-map-location-dot" style="font-size:32px;color:var(--adm-muted);display:block;margin-bottom:12px;"></i>
            No sanctuaries recorded yet.
            <button onclick="openAddModal()" class="adm-btn adm-btn-primary adm-btn-sm" style="margin-left:10px;">
                <i class="fa-solid fa-plus"></i> Add First Destination
            </button>
        </div>
    @else
        <table class="dest-table" id="destTable">
            <thead>
                <tr>
                    <th class="dest-th-photo">Photo</th>
                    <th>Sanctuary Details</th>
                    <th>Region / Location</th>
                    <th>Updated</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($destinations as $d)
                @php
                    $highlight = collect($d->highlights ?? [])->first() ?? '';
                    $desc      = Str::limit(strip_tags($d->description ?? ''), 72);
                @endphp
                <tr class="dest-row" data-region="{{ strtolower($d->region ?? '') }}" data-name="{{ strtolower($d->name) }}">
                    <td class="dest-thumb-cell">
                        @if($d->image_path)
                            <img src="{{ asset($d->image_path) }}" alt="{{ $d->name }}" class="dest-thumb">
                        @else
                            <div class="dest-thumb dest-thumb--empty">
                                <i class="fa-solid fa-image"></i>
                            </div>
                        @endif
                    </td>
                    <td class="dest-detail-cell">
                        <div class="dest-row-name">{{ $d->name }}</div>
                        @if($desc)
                            <div class="dest-row-desc">{{ $desc }}</div>
                        @endif
                        @if($highlight)
                            <div class="dest-row-highlight">{{ $highlight }}</div>
                        @endif
                    </td>
                    <td class="dest-region-cell">
                        @if($d->region)
                            <div class="dest-region-name">
                                <i class="fa-solid fa-location-dot" style="font-size:10px;margin-right:4px;color:var(--adm-accent);"></i>
                                {{ $d->region }}
                            </div>
                        @endif
                        @if($d->map_embed)
                            <div class="dest-region-loc">{{ Str::limit($d->map_embed, 36) }}</div>
                        @endif
                        @if(!empty($d->highlights))
                            <div class="dest-region-tags">
                                @foreach(array_slice($d->highlights ?? [], 0, 2) as $h)
                                    <span class="dest-region-tag">{{ Str::limit($h, 20) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </td>
                    <td class="dest-date-cell">
                        <div>{{ $d->updated_at->format('d M Y') }}</div>
                        <div style="font-size:10px;color:var(--adm-muted);">{{ $d->updated_at->format('H:i') }}</div>
                    </td>
                    <td>
                        <span class="dest-status-pill dest-status-pill--{{ $d->status }}">
                            {{ $d->status === 'published' ? 'Active' : 'Draft' }}
                        </span>
                    </td>
                    <td class="dest-actions-cell">
                        <button type="button" class="dest-action-btn"
                                onclick="openEditModal({{ $d->id }}, {{ json_encode($d) }})">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <button type="button" class="dest-action-btn dest-action-btn--danger"
                                onclick="openDeleteModal({{ $d->id }}, '{{ addslashes($d->name) }}', {{ $activeBookingCount }})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="dest-table-footer">
            Showing <span id="destCount">{{ $destinations->count() }}</span> of {{ $stats['total'] }} recorded sanctuaries
        </div>
    @endif
</div>

{{-- ══════════════════════════════════════════════════════════════════════ --}}
{{-- EDIT / ADD MODAL                                                       --}}
{{-- ══════════════════════════════════════════════════════════════════════ --}}
<div id="destEditModal" class="dest-overlay" style="display:none;">
    <div class="dest-modal-panel">

        {{-- Modal header --}}
        <div class="dest-modal-header">
            <div class="dest-modal-header-left">
                <span class="dest-modal-eyebrow">Edit Sanctuary Record</span>
                <span class="dest-modal-id-badge" id="destModalIdBadge"></span>
            </div>
            <button type="button" onclick="closeEditModal()" class="dest-modal-x">&times;</button>
        </div>
        <h3 class="dest-modal-title" id="destModalTitle">Edit Destination</h3>

        {{-- Form --}}
        <form id="destEditForm" method="POST" enctype="multipart/form-data" class="dest-modal-form">
            @csrf
            <span id="destMethodField"></span>

            <div class="dest-modal-body">

                {{-- Row 1: Name + Type --}}
                <div class="dest-modal-row">
                    <div class="dest-modal-field dest-modal-field--grow">
                        <input type="text" name="name" id="dName" class="dest-minput"
                               placeholder="Sanctuary name" required>
                    </div>
                    <div class="dest-modal-field" style="min-width:140px;">
                        <select name="region" id="dRegion" class="dest-minput">
                            <option value="">— Type —</option>
                            <option value="Waterfall">Waterfall</option>
                            <option value="Temple">Temple</option>
                            <option value="Mountain">Mountain</option>
                            <option value="Lake">Lake</option>
                            <option value="Forest">Forest</option>
                            <option value="Beach">Beach</option>
                            <option value="Rice Terrace">Rice Terrace</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                {{-- Row 2: Location --}}
                <div class="dest-modal-field">
                    <div class="dest-minput-icon-wrap">
                        <i class="fa-solid fa-location-dot dest-minput-icon"></i>
                        <input type="text" name="map_embed" id="dMapEmbed" class="dest-minput dest-minput--icon"
                               placeholder="Lemukih Village, Sawan, Buleleng Regency, North Bali 81171">
                    </div>
                </div>

                {{-- Row 3: Description editor --}}
                <div class="dest-modal-field">
                    <div class="dest-editor-box">
                        <div class="dest-editor-toolbar">
                            <button type="button" onclick="efmt('bold')"><b>B</b></button>
                            <button type="button" onclick="efmt('italic')"><i>I</i></button>
                            <button type="button" onclick="efmt('insertUnorderedList')">≡</button>
                            <button type="button" onclick="efmt('formatBlock','blockquote')" title="Quote">❝</button>
                            <button type="button" onclick="insertLink()" title="Link">🔗</button>
                            <span class="dest-toolbar-sep"></span>
                            <span class="dest-editor-md-hint">Markdown Supported</span>
                        </div>
                        <div id="dDescEditor" class="dest-editor-area" contenteditable="true"
                             data-placeholder="Detailed sanctuary narrative..."></div>
                        <textarea name="description" id="dDescHidden" style="display:none;"></textarea>
                    </div>
                </div>

                {{-- Row 4: Gallery photos --}}
                <div class="dest-modal-field">
                    <div class="dest-gallery-label">
                        <span>Gallery Images (Max 8)</span>
                        <span id="dGalleryCount" class="dest-gallery-count">0 of 8 Photos Uploaded</span>
                    </div>
                    <div class="dest-gallery-grid" id="dGalleryGrid">
                        {{-- filled by JS --}}
                        <label class="dest-gallery-upload-slot" for="dGalleryInput">
                            <i class="fa-solid fa-image" style="font-size:20px;color:var(--adm-muted);"></i>
                            <span style="font-size:11px;color:var(--adm-muted);margin-top:4px;">+ Upload New Photo</span>
                            <input type="file" id="dGalleryInput" name="gallery_upload[]"
                                   accept="image/*" multiple style="display:none;"
                                   onchange="addGalleryPreviews(this)">
                        </label>
                    </div>
                </div>

                {{-- Row 5: Hours + Capacity --}}
                <div class="dest-modal-row dest-modal-row--3">
                    <div class="dest-modal-field">
                        <input type="text" name="open_time" id="dOpenTime" class="dest-minput"
                               placeholder="06:30 AM" value="06:30 AM">
                    </div>
                    <div class="dest-modal-field" style="align-self:center;text-align:center;font-size:12px;color:var(--adm-muted);">to</div>
                    <div class="dest-modal-field">
                        <input type="text" name="close_time" id="dCloseTime" class="dest-minput"
                               placeholder="05:30 PM" value="05:30 PM">
                    </div>
                    <div class="dest-modal-field">
                        <input type="number" name="capacity" id="dCapacity" class="dest-minput"
                               placeholder="250" min="1">
                    </div>
                </div>

                {{-- Row 6: Special rules --}}
                <div class="dest-modal-field">
                    <textarea name="highlights_text" id="dHighlights" class="dest-minput dest-minput--textarea"
                              rows="2" placeholder="Zero single-use plastics permitted. Certified guide required for river trail."></textarea>
                </div>

                {{-- Row 7: Status toggle --}}
                <div class="dest-status-toggle-row">
                    <div>
                        <div class="dest-status-toggle-label">Destination Status</div>
                        <div class="dest-status-toggle-hint">Controls public visibility and reservation availability</div>
                    </div>
                    <label class="pay-toggle">
                        <input type="checkbox" id="dStatus" name="status" value="published" checked
                               onchange="this.value = this.checked ? 'published' : 'draft'">
                        <span class="pay-toggle-track"></span>
                        <span class="pay-toggle-label" id="dStatusLabel">Active</span>
                    </label>
                </div>

            </div>{{-- /modal-body --}}

            {{-- Sticky footer --}}
            <div class="dest-modal-footer">
                <button type="button" onclick="closeEditModal()" class="adm-btn adm-btn-outline">Cancel</button>
                <button type="submit" class="adm-btn adm-btn-primary dest-save-btn">
                    <i class="fa-solid fa-floppy-disk"></i> Save Destination
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════════════ --}}
{{-- DELETE MODAL                                                           --}}
{{-- ══════════════════════════════════════════════════════════════════════ --}}
<div id="destDeleteModal" class="dest-overlay" style="display:none;">
    <div class="dest-delete-box">
        <div class="dest-delete-icon">
            <i class="fa-solid fa-triangle-exclamation" style="color:#dc2626;font-size:18px;"></i>
        </div>
        <h3 class="dest-delete-title">Delete Destination?</h3>
        <p class="dest-delete-body">
            Are you sure you want to delete this sanctuary? This action will disable future bookings and cannot be undone.
        </p>
        <div class="dest-delete-warning" id="destDeleteWarning" style="display:none;">
            <i class="fa-solid fa-circle-info" style="color:#ca8a04;font-size:12px;flex-shrink:0;margin-top:2px;"></i>
            <span id="destDeleteWarningText"></span>
        </div>
        <div class="dest-delete-actions">
            <button type="button" onclick="closeDeleteModal()" class="adm-btn adm-btn-outline">Cancel</button>
            <form id="destDeleteForm" method="POST" style="margin:0;">
                @csrf @method('DELETE')
                <button type="submit" class="dest-btn-del">
                    <i class="fa-solid fa-trash"></i> Yes, Delete Destination
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
// ── Routes passed from PHP ───────────────────────────────────────────────────
const DEST_STORE_URL  = "{{ route('admin.destinations.store') }}";
const DEST_INDEX_URL  = "{{ route('admin.destinations.index') }}";

// ── Open edit modal (existing destination) ───────────────────────────────────
function openEditModal(id, d) {
    const modal = document.getElementById('destEditModal');
    const form  = document.getElementById('destEditForm');

    // Header
    document.getElementById('destModalTitle').textContent = 'Edit Destination — ' + d.name;
    document.getElementById('destModalIdBadge').textContent = 'ID #BAL-' + String(id).padStart(4,'0');
    document.getElementById('destModalIdBadge').style.display = 'inline-block';

    // Method + action
    document.getElementById('destMethodField').innerHTML = '<input type="hidden" name="_method" value="PUT">';
    form.action = '/admin/destinations/' + id;

    // Fill fields
    document.getElementById('dName').value       = d.name || '';
    document.getElementById('dRegion').value      = d.region || '';
    document.getElementById('dMapEmbed').value    = d.map_embed || '';
    document.getElementById('dCapacity').value    = (d.meta && d.meta.capacity) ? d.meta.capacity : '';
    document.getElementById('dOpenTime').value    = (d.meta && d.meta.open_time) ? d.meta.open_time : '06:30 AM';
    document.getElementById('dCloseTime').value   = (d.meta && d.meta.close_time) ? d.meta.close_time : '05:30 PM';

    const highlights = Array.isArray(d.highlights) ? d.highlights.join('\n') : '';
    document.getElementById('dHighlights').value = highlights;

    // Description
    const editor = document.getElementById('dDescEditor');
    editor.innerHTML = d.description || '';

    // Status
    const statusChk = document.getElementById('dStatus');
    statusChk.checked = (d.status === 'published');
    statusChk.value   = d.status || 'draft';
    document.getElementById('dStatusLabel').textContent = statusChk.checked ? 'Active' : 'Inactive';

    // Gallery
    renderGallery(Array.isArray(d.gallery) ? d.gallery : []);

    modal.style.display = 'flex';
}

// ── Open add modal (new destination) ─────────────────────────────────────────
function openAddModal() {
    const modal = document.getElementById('destEditModal');
    const form  = document.getElementById('destEditForm');

    document.getElementById('destModalTitle').textContent = 'Add New Destination';
    document.getElementById('destModalIdBadge').style.display = 'none';
    document.getElementById('destMethodField').innerHTML = '';
    form.action = DEST_STORE_URL;

    // Clear fields
    form.reset();
    document.getElementById('dDescEditor').innerHTML = '';
    document.getElementById('dStatus').checked = true;
    document.getElementById('dStatus').value   = 'published';
    document.getElementById('dStatusLabel').textContent = 'Active';
    renderGallery([]);

    modal.style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('destEditModal').style.display = 'none';
}

// ── Sync editor → hidden textarea before submit ───────────────────────────────
document.getElementById('destEditForm').addEventListener('submit', function() {
    const editor = document.getElementById('dDescEditor');
    const hidden = document.getElementById('dDescHidden');
    if (editor && hidden) hidden.value = editor.innerHTML;
});

// ── Status toggle label update ────────────────────────────────────────────────
document.getElementById('dStatus').addEventListener('change', function() {
    this.value = this.checked ? 'published' : 'draft';
    document.getElementById('dStatusLabel').textContent = this.checked ? 'Active' : 'Inactive';
});

// ── Rich text editor ──────────────────────────────────────────────────────────
function efmt(cmd, val) {
    document.getElementById('dDescEditor').focus();
    document.execCommand(cmd, false, val || null);
}
function insertLink() {
    const url = prompt('URL:');
    if (url) { document.getElementById('dDescEditor').focus(); document.execCommand('createLink', false, url); }
}

// ── Gallery ───────────────────────────────────────────────────────────────────
let galleryPaths = [];

function renderGallery(paths) {
    galleryPaths = paths.slice();
    const grid  = document.getElementById('dGalleryGrid');
    const count = document.getElementById('dGalleryCount');
    // Keep upload slot
    const slot  = grid.querySelector('.dest-gallery-upload-slot');
    grid.innerHTML = '';

    paths.forEach((p, i) => {
        const wrap = document.createElement('div');
        wrap.className = 'dest-gallery-item';
        wrap.innerHTML = `<img src="${p.startsWith('http') ? p : '/' + p}" alt="">
            <button type="button" class="dest-gallery-rm" onclick="removeGalleryItem(${i})">&times;</button>`;
        grid.appendChild(wrap);
    });

    grid.appendChild(slot);
    count.textContent = paths.length + ' of 8 Photos Uploaded';
}

function removeGalleryItem(i) {
    galleryPaths.splice(i, 1);
    renderGallery(galleryPaths);
}

function addGalleryPreviews(input) {
    Array.from(input.files).forEach(file => {
        if (galleryPaths.length >= 8) return;
        const reader = new FileReader();
        reader.onload = e => {
            galleryPaths.push(e.target.result);
            renderGallery(galleryPaths);
        };
        reader.readAsDataURL(file);
    });
}

// ── Delete modal ──────────────────────────────────────────────────────────────
function openDeleteModal(id, name, activeBookings) {
    document.getElementById('destDeleteForm').action = '/admin/destinations/' + id;

    const warning     = document.getElementById('destDeleteWarning');
    const warningText = document.getElementById('destDeleteWarningText');
    if (activeBookings > 0) {
        warningText.textContent = activeBookings + ' active visitor bookings for this sanctuary will be flagged for reassignment.';
        warning.style.display = 'flex';
    } else {
        warning.style.display = 'none';
    }
    document.getElementById('destDeleteModal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('destDeleteModal').style.display = 'none';
}

// Close on backdrop click
['destEditModal','destDeleteModal'].forEach(id => {
    document.getElementById(id).addEventListener('click', function(e) {
        if (e.target === this) {
            id === 'destEditModal' ? closeEditModal() : closeDeleteModal();
        }
    });
});

// ── Live search/filter ────────────────────────────────────────────────────────
let currentType = 'all';

function filterByType(type) {
    currentType = type;
    document.querySelectorAll('.dest-type-tab').forEach(t => {
        t.classList.toggle('dest-type-tab--active', t.textContent.trim().toLowerCase() === type.toLowerCase() || (type === 'all' && t.textContent.trim() === 'All Types'));
    });
    applyFilters();
}

document.getElementById('destSearchInput').addEventListener('input', applyFilters);

function applyFilters() {
    const q    = document.getElementById('destSearchInput').value.toLowerCase();
    let visible = 0;
    document.querySelectorAll('#destTable tbody tr.dest-row').forEach(row => {
        const name   = row.dataset.name   || '';
        const region = row.dataset.region || '';
        const matchQ = !q || name.includes(q) || region.includes(q);
        const matchT = currentType === 'all' || region.includes(currentType.toLowerCase());
        const show   = matchQ && matchT;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    const countEl = document.getElementById('destCount');
    if (countEl) countEl.textContent = visible;
}
</script>
@endsection
