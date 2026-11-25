@extends('layouts.admin')
@section('title', 'Manage Destinations — Bali SCENIC')
@section('page_title', 'Manage Destinations')

@section('top_actions')
    <a href="{{ route('admin.destinations.create') }}" class="adm-btn adm-btn-primary adm-btn-sm">
        <i class="fa-solid fa-plus"></i> Add Destination
    </a>
@endsection

@section('content')

{{-- Flash --}}
@if(session('success'))
<div class="dest-flash dest-flash--success">
    <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    <button onclick="this.parentElement.remove()" class="dest-flash-close">&times;</button>
</div>
@endif

{{-- ── Page header ──────────────────────────────────────────────────────────── --}}
<div class="dest-page-header">
    <div>
        <div class="dest-breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Admin Panel</a>
            <span>/</span>
            <span>Destinations Management</span>
        </div>
        <h2 class="dest-page-title">Manage Destinations</h2>
    </div>
    <div class="dest-stats-row">
        <div class="dest-stat">
            <span class="dest-stat-value">{{ $stats['total'] }}</span>
            <span class="dest-stat-label">All</span>
        </div>
        <div class="dest-stat">
            <span class="dest-stat-value">{{ $stats['total'] }}</span>
            <span class="dest-stat-label">Total</span>
        </div>
        <div class="dest-stat dest-stat--green">
            <span class="dest-stat-value">{{ $stats['published'] }}</span>
            <span class="dest-stat-label">Published</span>
        </div>
    </div>
</div>

{{-- ── Search + filter ──────────────────────────────────────────────────────── --}}
<form method="GET" class="dest-filter-bar">
    @if($selected)<input type="hidden" name="edit" value="{{ $selected->id }}">@endif
    <div class="dest-search-wrap">
        <i class="fa-solid fa-magnifying-glass dest-search-icon"></i>
        <input type="text" name="search" class="dest-search-input"
               placeholder="Search destinations..." value="{{ request('search') }}">
    </div>
    <select name="status" class="dest-filter-select" onchange="this.form.submit()">
        <option value="all" {{ request('status','all')==='all' ? 'selected' : '' }}>All Status</option>
        <option value="published" {{ request('status')==='published' ? 'selected' : '' }}>Published</option>
        <option value="draft" {{ request('status')==='draft' ? 'selected' : '' }}>Draft</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-outline adm-btn-sm">
        <i class="fa-solid fa-magnifying-glass"></i>
    </button>
    @if(request()->hasAny(['search','status']))
        <a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline adm-btn-sm" style="color:#dc2626;">
            <i class="fa-solid fa-xmark"></i>
        </a>
    @endif
</form>

{{-- ── Main layout: list + edit panel ─────────────────────────────────────── --}}
<div class="dest-layout {{ $selected ? 'dest-layout--split' : '' }}">

    {{-- Destination list --}}
    <div class="dest-list-panel">
        @if($destinations->isEmpty())
            <div class="adm-empty" style="padding:48px 24px;">
                <i class="fa-solid fa-map-location-dot" style="font-size:28px;color:var(--adm-muted);display:block;margin-bottom:10px;"></i>
                No destinations yet. <a href="{{ route('admin.destinations.create') }}">Add one</a>.
            </div>
        @else
            <table class="dest-table">
                <thead>
                    <tr>
                        <th style="width:64px;"></th>
                        <th>Destination</th>
                        <th>Last Updated</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($destinations as $d)
                    @php $isActive = $selected && $selected->id === $d->id; @endphp
                    <tr class="dest-row {{ $isActive ? 'dest-row--active' : '' }}">
                        <td class="dest-thumb-cell">
                            @if($d->image_path)
                                <img src="{{ asset($d->image_path) }}" alt="{{ $d->name }}" class="dest-thumb">
                            @else
                                <div class="dest-thumb dest-thumb--placeholder">
                                    <i class="fa-solid fa-image" style="color:var(--adm-border);font-size:18px;"></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="dest-name">{{ $d->name }}</div>
                            @if($d->region)
                                <div class="dest-region">
                                    <i class="fa-solid fa-location-dot" style="font-size:10px;margin-right:3px;"></i>
                                    {{ $d->region }}
                                </div>
                            @endif
                            @if($d->description)
                                <div class="dest-desc-preview">{{ Str::limit(strip_tags($d->description), 60) }}</div>
                            @endif
                        </td>
                        <td class="dest-date-cell">
                            {{ $d->updated_at->format('d M Y') }}<br>
                            <span style="font-size:10px;color:var(--adm-muted);">{{ $d->updated_at->format('H:i') }}</span>
                        </td>
                        <td>
                            <span class="dest-status-badge dest-status-badge--{{ $d->status }}">
                                {{ ucfirst($d->status) }}
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <a href="{{ route('admin.destinations.index', ['edit' => $d->id] + request()->only('search','status')) }}"
                                   class="adm-btn adm-btn-outline adm-btn-sm {{ $isActive ? 'dest-btn-active' : '' }}">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                @php $activeCount = \App\Models\Booking::where('status','pending')->count(); @endphp
                        <button type="button"
                                class="adm-btn adm-btn-danger adm-btn-sm"
                                onclick="openDeleteModal({{ $d->id }}, '{{ addslashes($d->name) }}', {{ $activeCount }})">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="dest-table-footer">
                Showing {{ $destinations->count() }} destination{{ $destinations->count() !== 1 ? 's' : '' }}
            </div>
        @endif
    </div>

    {{-- Inline edit panel --}}
    @if($selected)
    <div class="dest-edit-panel" id="destEditPanel">
        <div class="dest-edit-head">
            <div>
                <div class="dest-edit-breadcrumb">
                    <a href="{{ route('admin.destinations.index') }}">Destinations</a>
                    <span>/</span>
                    <span>Edit Destination</span>
                </div>
                <div class="dest-edit-title">Edit Destination — {{ $selected->name }}</div>
            </div>
            <a href="{{ route('admin.destinations.index', request()->only('search','status')) }}"
               class="dest-edit-close">&times;</a>
        </div>

        <div class="dest-edit-body">
            <form action="{{ route('admin.destinations.update', $selected) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')

                {{-- Name + Region --}}
                <div class="dest-form-row">
                    <div class="dest-form-group">
                        <input type="text" name="name" class="adm-form-control"
                               placeholder="Destination name *" required
                               value="{{ old('name', $selected->name) }}">
                    </div>
                    <div class="dest-form-group">
                        <input type="text" name="region" class="adm-form-control"
                               placeholder="Region"
                               value="{{ old('region', $selected->region) }}">
                    </div>
                </div>

                {{-- Location hint --}}
                <div class="dest-form-group" style="margin-top:8px;">
                    <input type="text" name="map_embed" class="adm-form-control"
                           placeholder="📍 Lempeh Village, Gianyar, Badung Regency, North Bali 🕐"
                           value="{{ old('map_embed', $selected->map_embed) }}">
                </div>

                {{-- Description --}}
                <div class="dest-form-group dest-editor-wrap" style="margin-top:8px;">
                    <div class="dest-editor-toolbar">
                        <button type="button" onclick="execFmt('bold')" title="Bold"><b>B</b></button>
                        <button type="button" onclick="execFmt('italic')" title="Italic"><i>I</i></button>
                        <button type="button" onclick="execFmt('underline')" title="Underline"><u>U</u></button>
                        <span class="dest-toolbar-sep"></span>
                        <button type="button" onclick="execFmt('insertUnorderedList')" title="List">≡</button>
                        <button type="button" onclick="execFmt('insertOrderedList')" title="Numbered">①</button>
                    </div>
                    <div id="destDescEditor" class="dest-editor-area" contenteditable="true"
                         data-placeholder="Description...">{{ old('description', $selected->description) }}</div>
                    <textarea name="description" id="destDescHidden" style="display:none;">{{ old('description', $selected->description) }}</textarea>
                </div>

                {{-- Image preview + upload --}}
                <div class="dest-image-section">
                    @if($selected->image_path)
                        <div class="dest-image-preview">
                            <img src="{{ asset($selected->image_path) }}" alt="{{ $selected->name }}" id="destImgPreview">
                            <button type="button" class="dest-img-overlay" onclick="document.getElementById('destImgInput').click()">
                                <i class="fa-solid fa-camera"></i>
                            </button>
                        </div>
                    @else
                        <div class="dest-image-placeholder" onclick="document.getElementById('destImgInput').click()">
                            <i class="fa-solid fa-image" style="font-size:28px;color:var(--adm-border);"></i>
                            <span style="font-size:12px;color:var(--adm-muted);margin-top:6px;">Click to upload image</span>
                        </div>
                    @endif
                    <input type="file" id="destImgInput" name="cover_image" accept="image/*"
                           style="display:none;" onchange="previewDestImg(this)">
                    <input type="hidden" name="image_path" value="{{ $selected->image_path }}">
                </div>

                {{-- Highlights --}}
                <div class="dest-form-group" style="margin-top:12px;">
                    <label class="dest-form-label">Highlights (one per line)</label>
                    <textarea name="highlights_text" class="adm-form-control" rows="3"
                              placeholder="Waterfall viewpoint&#10;Sacred temple trail&#10;Sunrise trekking">{{ old('highlights_text', implode("\n", $selected->highlights ?? [])) }}</textarea>
                </div>

                {{-- Status toggle --}}
                <div class="dest-status-row">
                    <span class="dest-form-label">Destination Status</span>
                    <label class="pay-toggle">
                        <input type="checkbox" name="status" value="published"
                               {{ old('status', $selected->status) === 'published' ? 'checked' : '' }}
                               onchange="this.value = this.checked ? 'published' : 'draft'">
                        <span class="pay-toggle-track"></span>
                        <span class="pay-toggle-label">Active</span>
                    </label>
                    {{-- Hidden fallback for unchecked --}}
                    <input type="hidden" name="_status_fallback" value="draft">
                </div>

                {{-- Footer --}}
                <div class="dest-edit-footer">
                    <a href="{{ route('admin.destinations.index', request()->only('search','status')) }}"
                       class="adm-btn adm-btn-outline">Cancel</a>
                    <button type="submit" class="adm-btn adm-btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Save Destination
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>{{-- /dest-layout --}}

{{-- ── Delete confirmation modal ───────────────────────────────────────────── --}}
<div id="destDeleteModal" class="dest-modal-backdrop" style="display:none;">
    <div class="dest-modal-box">
        <div class="dest-modal-icon">
            <i class="fa-solid fa-triangle-exclamation" style="color:#dc2626;font-size:20px;"></i>
        </div>
        <h3 class="dest-modal-title">Delete Destination?</h3>
        <p class="dest-modal-body">
            Are you sure you want to delete this sanctuary? This action will disable future bookings and cannot be undone.
        </p>
        <div class="dest-modal-warning" id="destDeleteWarning" style="display:none;">
            <i class="fa-solid fa-circle-info" style="color:#ca8a04;flex-shrink:0;"></i>
            <span id="destDeleteWarningText"></span>
        </div>
        <div class="dest-modal-actions">
            <button type="button" onclick="closeDeleteModal()" class="adm-btn adm-btn-outline">Cancel</button>
            <form id="destDeleteForm" method="POST" style="margin:0;">
                @csrf @method('DELETE')
                <button type="submit" class="dest-btn-delete-confirm">
                    <i class="fa-solid fa-trash"></i> Yes, Delete Destination
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
// ── Delete modal ──────────────────────────────────────────────────────────────
function openDeleteModal(id, name, activeBookings) {
    const form = document.getElementById('destDeleteForm');
    form.action = '/admin/destinations/' + id;

    const warning = document.getElementById('destDeleteWarning');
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

document.getElementById('destDeleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});

// ── Image preview ─────────────────────────────────────────────────────────────
function previewDestImg(input) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById('destImgPreview');
        if (img) {
            img.src = e.target.result;
        } else {
            const placeholder = document.querySelector('.dest-image-placeholder');
            if (placeholder) {
                placeholder.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">';
            }
        }
    };
    reader.readAsDataURL(input.files[0]);
}

// ── Rich text editor ──────────────────────────────────────────────────────────
function execFmt(cmd) {
    document.getElementById('destDescEditor')?.focus();
    document.execCommand(cmd, false, null);
}

// Sync contenteditable → hidden textarea on submit
document.querySelector('form')?.addEventListener('submit', function() {
    const editor = document.getElementById('destDescEditor');
    const hidden = document.getElementById('destDescHidden');
    if (editor && hidden) hidden.value = editor.innerHTML;
});
</script>
@endsection
