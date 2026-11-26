@extends('layouts.admin')
@section('title', 'Gallery')
@section('page_title', 'Gallery Management')

@section('top_actions')
    <span class="adm-badge">{{ $images->total() }} image{{ $images->total() === 1 ? '' : 's' }}</span>
@endsection

@section('content')

{{-- Upload --}}
<div class="adm-card adm-gallery-upload-card">
    <h3 class="adm-card-title"><i class="fa-solid fa-cloud-arrow-up"></i> Upload Photos</h3>
    <form action="{{ route('admin.gallery.store') }}" method="POST" enctype="multipart/form-data" id="galleryUploadForm">
        @csrf
        <div class="adm-upload-zone" id="galleryDropZone">
            <i class="fa-solid fa-images"></i>
            <p><strong>Drag & drop images here</strong> or click to browse</p>
            <small>JPG, PNG, WebP — up to 8MB each. Multiple files supported.</small>
            <input type="file" name="images[]" id="galleryFileInput" multiple accept="image/*" class="adm-upload-input">
        </div>
        <div class="adm-upload-preview" id="galleryPreview" hidden></div>
        <div class="adm-form-grid" style="margin-top:16px;">
            <div class="adm-form-group">
                <label>Category</label>
                <input name="category" class="adm-form-control" value="{{ old('category', 'general') }}" placeholder="wildlife, beaches, heritage..." list="galleryCategories">
                <datalist id="galleryCategories">
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">
                    @endforeach
                </datalist>
            </div>
            <div class="adm-form-group">
                <label>Default Title <small>(optional — uses filename if empty)</small></label>
                <input name="title" class="adm-form-control" value="{{ old('title') }}" placeholder="Optional title for all uploads">
            </div>
        </div>
        <button type="submit" class="adm-btn adm-btn-primary" id="galleryUploadBtn" disabled>
            <i class="fa-solid fa-upload"></i> Upload Selected Images
        </button>
    </form>
</div>

{{-- Filters --}}
<form class="adm-filters" method="GET">
    <input type="search" name="search" class="adm-form-control" placeholder="Search title or category..." value="{{ request('search') }}" style="max-width:240px;">
    <select name="category" class="adm-form-control" style="width:auto;">
        <option value="">All Categories</option>
        @foreach($categories as $cat)
            <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ ucfirst($cat) }}</option>
        @endforeach
    </select>
    <button type="submit" class="adm-btn adm-btn-outline adm-btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
    @if(request()->hasAny(['category', 'search']))
        <a href="{{ route('admin.gallery.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">Clear</a>
    @endif
</form>

{{-- Gallery Grid --}}
<div class="adm-card">
    @if($images->isEmpty())
        <div class="adm-empty">
            <i class="fa-solid fa-images" style="font-size:40px;margin-bottom:12px;opacity:.4;"></i>
            <p>No gallery images yet. Upload your first photos above.</p>
        </div>
    @else
        <div class="adm-gallery-grid">
            @foreach($images as $img)
                <article class="adm-gallery-item" data-id="{{ $img->id }}">
                    <button type="button" class="adm-gallery-thumb" data-view="{{ $img->id }}" aria-label="View {{ $img->title }}">
                        <img src="{{ asset($img->path) }}" alt="{{ $img->title }}" loading="lazy">
                        @if($img->is_featured)
                            <span class="adm-gallery-badge"><i class="fa-solid fa-star"></i></span>
                        @endif
                        <span class="adm-gallery-overlay"><i class="fa-solid fa-expand"></i> View</span>
                    </button>
                    <div class="adm-gallery-meta">
                        <strong class="adm-gallery-title">{{ $img->title ?: 'Untitled' }}</strong>
                        <small class="adm-gallery-cat">{{ ucfirst($img->category) }}</small>
                        <div class="adm-gallery-actions">
                            <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" data-view="{{ $img->id }}">
                                <i class="fa-solid fa-eye"></i> View
                            </button>
                            <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" data-edit="{{ $img->id }}">
                                <i class="fa-solid fa-pen"></i> Edit
                            </button>
                            <form action="{{ route('admin.gallery.destroy', $img) }}" method="POST" class="adm-gallery-delete-form" onsubmit="admConfirmSubmit(event, 'Hapus gambar ini secara permanen?', 'Hapus Gambar')">
                                @csrf @method('DELETE')
                                <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="adm-pagination">{{ $images->links() }}</div>
    @endif
</div>

{{-- View Lightbox --}}
<div class="adm-lightbox" id="galleryLightbox" hidden>
    <div class="adm-lightbox-backdrop" data-close-lightbox></div>
    <div class="adm-lightbox-panel" role="dialog" aria-modal="true" aria-label="Image preview">
        <button type="button" class="adm-lightbox-close" data-close-lightbox aria-label="Close">&times;</button>
        <div class="adm-lightbox-body">
            <div class="adm-lightbox-image-wrap">
                <img src="" alt="" id="lightboxImage">
            </div>
            <div class="adm-lightbox-info">
                <h3 id="lightboxTitle"></h3>
                <dl class="adm-lightbox-meta">
                    <div><dt>Category</dt><dd id="lightboxCategory"></dd></div>
                    <div><dt>Uploaded</dt><dd id="lightboxDate"></dd></div>
                    <div><dt>Featured</dt><dd id="lightboxFeatured"></dd></div>
                    <div class="adm-lightbox-url-row">
                        <dt>Image URL</dt>
                        <dd>
                            <input type="text" class="adm-form-control" id="lightboxUrl" readonly>
                            <button type="button" class="adm-btn adm-btn-outline adm-btn-sm" id="lightboxCopyBtn">
                                <i class="fa-solid fa-copy"></i> Copy
                            </button>
                        </dd>
                    </div>
                </dl>
                <div class="adm-lightbox-btns">
                    <a href="#" target="_blank" rel="noopener" class="adm-btn adm-btn-outline adm-btn-sm" id="lightboxOpenBtn">
                        <i class="fa-solid fa-up-right-from-square"></i> Open Full Size
                    </a>
                    <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" id="lightboxEditBtn">
                        <i class="fa-solid fa-pen"></i> Edit Details
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Modal --}}
<div class="adm-modal" id="galleryEditModal" hidden>
    <div class="adm-modal-backdrop" data-close-modal></div>
    <div class="adm-modal-panel" role="dialog" aria-modal="true" aria-label="Edit image">
        <div class="adm-modal-header">
            <h3><i class="fa-solid fa-pen"></i> Edit Image</h3>
            <button type="button" class="adm-modal-close" data-close-modal aria-label="Close">&times;</button>
        </div>
        <form id="galleryEditForm" method="POST">
            @csrf @method('PUT')
            <div class="adm-modal-body">
                <div class="adm-edit-preview">
                    <img src="" alt="" id="editPreviewImg">
                </div>
                <div class="adm-form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="editTitle" class="adm-form-control" required>
                </div>
                <div class="adm-form-group">
                    <label>Category</label>
                    <input type="text" name="category" id="editCategory" class="adm-form-control" list="galleryCategories">
                </div>
                <div class="adm-form-group">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" id="editSortOrder" class="adm-form-control" min="0" value="0">
                </div>
                <label class="adm-check-label">
                    <input type="checkbox" name="is_featured" id="editFeatured" value="1">
                    Mark as featured image
                </label>
            </div>
            <div class="adm-modal-footer">
                <button type="button" class="adm-btn adm-btn-outline" data-close-modal>Cancel</button>
                <button type="submit" class="adm-btn adm-btn-primary"><i class="fa-solid fa-check"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dropZone = document.getElementById('galleryDropZone');
    const fileInput = document.getElementById('galleryFileInput');
    const preview = document.getElementById('galleryPreview');
    const uploadBtn = document.getElementById('galleryUploadBtn');
    const lightbox = document.getElementById('galleryLightbox');
    const editModal = document.getElementById('galleryEditModal');
    const editForm = document.getElementById('galleryEditForm');
    let currentImageId = null;

    // ── Upload: click & drag-drop ──
    if (dropZone && fileInput) {
        dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragover'); });
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
        dropZone.addEventListener('drop', e => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            fileInput.files = e.dataTransfer.files;
            renderPreview();
        });
        fileInput.addEventListener('change', renderPreview);
    }

    function renderPreview() {
        preview.innerHTML = '';
        if (!fileInput.files.length) {
            preview.hidden = true;
            uploadBtn.disabled = true;
            return;
        }
        preview.hidden = false;
        uploadBtn.disabled = false;
        Array.from(fileInput.files).forEach(file => {
            const div = document.createElement('div');
            div.className = 'adm-upload-thumb';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            const cap = document.createElement('span');
            cap.textContent = file.name;
            div.appendChild(img);
            div.appendChild(cap);
            preview.appendChild(div);
        });
    }

    // ── View lightbox ──
    document.querySelectorAll('[data-view]').forEach(btn => {
        btn.addEventListener('click', () => openLightbox(btn.dataset.view));
    });

    function openLightbox(id) {
        fetch(`{{ url('/admin/gallery') }}/${id}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            currentImageId = data.id;
            document.getElementById('lightboxImage').src = data.url;
            document.getElementById('lightboxImage').alt = data.title;
            document.getElementById('lightboxTitle').textContent = data.title || 'Untitled';
            document.getElementById('lightboxCategory').textContent = data.category;
            document.getElementById('lightboxDate').textContent = data.created_at || '—';
            document.getElementById('lightboxFeatured').textContent = data.is_featured ? 'Yes' : 'No';
            document.getElementById('lightboxUrl').value = data.url;
            document.getElementById('lightboxOpenBtn').href = data.url;
            document.getElementById('lightboxEditBtn').onclick = () => { closeLightbox(); openEdit(data); };
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';
        });
    }

    function closeLightbox() {
        lightbox.hidden = true;
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-close-lightbox]').forEach(el => el.addEventListener('click', closeLightbox));

    document.getElementById('lightboxCopyBtn')?.addEventListener('click', () => {
        const input = document.getElementById('lightboxUrl');
        input.select();
        navigator.clipboard?.writeText(input.value);
    });

    // ── Edit modal ──
    document.querySelectorAll('[data-edit]').forEach(btn => {
        btn.addEventListener('click', () => {
            fetch(`{{ url('/admin/gallery') }}/${btn.dataset.edit}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(openEdit);
        });
    });

    function openEdit(data) {
        currentImageId = data.id;
        editForm.action = data.update_url;
        document.getElementById('editPreviewImg').src = data.url;
        document.getElementById('editTitle').value = data.title || '';
        document.getElementById('editCategory').value = data.category || 'general';
        document.getElementById('editSortOrder').value = data.sort_order || 0;
        document.getElementById('editFeatured').checked = !!data.is_featured;
        editModal.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeEditModal() {
        editModal.hidden = true;
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-close-modal]').forEach(el => el.addEventListener('click', closeEditModal));

    // ── Keyboard: Escape closes modals ──
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            if (!lightbox.hidden) closeLightbox();
            if (!editModal.hidden) closeEditModal();
        }
    });
});
</script>
@endpush
