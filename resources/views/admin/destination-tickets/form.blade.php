@extends('layouts.admin')

@section('title', $destination->exists ? 'Edit Destination' : 'Add Destination')
@section('page_title', $destination->exists ? 'Edit Destination' : 'Add Destination')

@section('styles')
<style>
.dest-upload-box {
    border: 1.5px dashed var(--adm-border);
    border-radius: 12px;
    padding: 20px;
    background: #f8faf7;
    text-align: center;
    cursor: pointer;
    transition: border-color .15s, background .15s;
}
.dest-upload-box:hover {
    border-color: var(--adm-primary);
    background: #f0f4ee;
}
.dest-upload-icon {
    font-size: 22px;
    color: var(--adm-primary);
    margin-bottom: 6px;
}
.dest-upload-title {
    font-size: 13px;
    font-weight: 600;
    color: var(--adm-text);
    margin-bottom: 2px;
}
.dest-upload-hint {
    font-size: 12px;
    color: var(--adm-text-muted);
}
.dest-upload-files {
    margin-top: 10px;
    font-size: 12px;
    color: var(--adm-primary);
    font-weight: 500;
}
.dest-cover-preview {
    display: block;
    width: min(100%, 560px);
    max-height: 280px;
    margin-top: 12px;
    border-radius: 8px;
    object-fit: cover;
    background: #f0f2ee;
}
.dest-photo-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 14px;
}
.dest-photo-card {
    display: flex;
    flex-direction: column;
    border: 1.5px solid var(--adm-border);
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
    cursor: pointer;
}
.dest-photo-media {
    width: 100%;
    height: 115px;
    background: #f0f2ee;
    position: relative;
}
.dest-photo-media img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.dest-photo-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    color: #9aab96;
    font-size: 11px;
}
.dest-photo-placeholder i {
    font-size: 20px;
}
.dest-photo-delete {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 8px 10px;
    font-size: 12px;
    font-weight: 500;
    color: #dc2626;
    border-top: 1px solid var(--adm-border);
    background: #fff;
}
</style>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Configure destination details, ticket pricing, photos, and availability.</p>
    </div>
</div>

@if($errors->any())
    <div class="adm-alert adm-alert-error" style="margin-bottom:20px;">
        <ul style="margin:0;padding-left:18px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $destination->exists ? route('admin.destinations.update', $destination) : route('admin.destinations.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($destination->exists)
        @method('PUT')
    @endif

    <div class="adm-card">
        <div class="adm-card-head"><h3>Destination Ticket Details</h3></div>
        <div class="adm-card-body padded">
            <div class="adm-form-grid">
                <div class="adm-form-group">
                    <label for="name">Name (Indonesian) *</label>
                    <input id="name" name="name" class="adm-form-control" required maxlength="150"
                           value="{{ old('name', $destination->name) }}">
                </div>

                <div class="adm-form-group">
                    <label for="name_en">Name (English)</label>
                    <input id="name_en" name="name_en" class="adm-form-control" maxlength="150"
                           value="{{ old('name_en', $destination->name_en) }}"
                           placeholder="Optional English name">
                </div>

                <div class="adm-form-group">
                    <label for="location">Location</label>
                    <input id="location" name="location" class="adm-form-control" maxlength="255"
                           value="{{ old('location', $destination->location) }}">
                </div>

                <div class="adm-form-group">
                    <label for="category">Type</label>
                    <input id="category" name="category" class="adm-form-control" maxlength="50"
                           value="{{ old('category', $destination->category) }}"
                           placeholder="Beach, Waterfall, Mountain...">
                </div>

                <div class="adm-form-group">
                    <label for="ticket_price">Ticket Price (IDR) *</label>
                    <input id="ticket_price" type="number" step="1" min="0" name="ticket_price"
                           class="adm-form-control" required
                           value="{{ old('ticket_price', $destination->ticket_price !== null ? (int) $destination->ticket_price : '') }}">
                </div>

                <div class="adm-form-group">
                    <label for="sort_order">Display Order</label>
                    <input id="sort_order" type="number" min="0" name="sort_order" class="adm-form-control"
                           value="{{ old('sort_order', $destination->sort_order ?? 0) }}">
                </div>

                <div class="adm-form-group">
                    <label for="availability_status">Availability *</label>
                    <select id="availability_status" name="availability_status" class="adm-form-control" required>
                        @php $currentAvailability = old('availability_status', $destination->availability_status ?? 'available'); @endphp
                        <option value="available" @selected($currentAvailability === 'available')>Available</option>
                        <option value="temporarily_closed" @selected($currentAvailability === 'temporarily_closed')>Temporarily Closed</option>
                    </select>
                </div>

                <div class="adm-form-group" style="display:flex;align-items:flex-end;padding-bottom:6px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin:0;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               @checked(old('is_active', $destination->is_active ?? true))>
                        Visible on the public site
                    </label>
                </div>

                <div class="adm-form-group full">
                    <label for="description">Description (Indonesian)</label>
                    <textarea id="description" name="description" class="adm-form-control" rows="5">{{ old('description', $destination->description) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="description_en">Description (English)</label>
                    <textarea id="description_en" name="description_en" class="adm-form-control" rows="5" placeholder="Manual English translation">{{ old('description_en', $destination->description_en) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="additional_information">Additional Information (Indonesian)</label>
                    <textarea id="additional_information" name="additional_information" class="adm-form-control" rows="4">{{ old('additional_information', $destination->additional_information) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="additional_information_en">Additional Information (English)</label>
                    <textarea id="additional_information_en" name="additional_information_en" class="adm-form-control" rows="4" placeholder="Manual English translation">{{ old('additional_information_en', $destination->additional_information_en) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="cover_image">Destination Cover Image</label>
                    @if($destination->cover_image)
                        @php $coverImageExists = \Illuminate\Support\Facades\Storage::disk('public')->exists($destination->cover_image); @endphp
                        @if($coverImageExists)
                            <img id="destCoverPreview" class="dest-cover-preview"
                                 src="{{ asset('storage/' . $destination->cover_image) }}"
                                 alt="Current cover image for {{ $destination->localizedName() }}">
                        @endif
                    @endif
                    <input id="cover_image" type="file" name="cover_image"
                           accept="image/jpeg,image/png,image/webp" class="adm-form-control">
                    <div class="dest-upload-hint" style="margin-top:6px;">Choose a JPG, PNG, or WEBP image (max 5 MB). Uploading a new image replaces the current cover.</div>
                    <div class="dest-upload-files" id="destCoverFileName" aria-live="polite"></div>
                    @if($destination->cover_image)
                        <label style="display:flex;align-items:center;gap:8px;margin-top:10px;">
                            <input type="checkbox" name="remove_cover_image" value="1">
                            Remove current cover image
                        </label>
                    @endif
                </div>

                <div class="adm-form-group full">
                    <label for="new_photos">Upload Photos</label>
                    <label for="new_photos" class="dest-upload-box" style="display:block;">
                        <div class="dest-upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                        <div class="dest-upload-title">Click to select destination photos</div>
                        <div class="dest-upload-hint">JPG, JPEG, PNG, or WEBP (max 5 MB per image, multiple selection supported)</div>
                        <div class="dest-upload-files" id="destUploadFileList"></div>
                    </label>
                    <input id="new_photos" type="file" name="new_photos[]" accept="image/*" multiple
                           style="position:absolute;width:1px;height:1px;opacity:0;overflow:hidden;">
                </div>
            </div>

            @if($destination->exists && $destination->photos->count() > 0)
                <h3 style="margin:24px 0 12px;font-size:14px;color:var(--adm-primary);">Existing Photos</h3>
                <div class="dest-photo-grid">
                    @foreach($destination->photos as $photo)
                        @php
                            $photoExists = str_starts_with($photo->image_path, 'images/')
                                ? file_exists(public_path($photo->image_path))
                                : \Illuminate\Support\Facades\Storage::disk('public')->exists($photo->image_path);
                        @endphp
                        <label class="dest-photo-card">
                            <div class="dest-photo-media">
                                @if($photoExists)
                                    <img src="{{ $photo->url }}" alt="{{ $destination->name }}"
                                         width="240" height="160" loading="lazy"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div class="dest-photo-placeholder" style="display:none;">
                                        <i class="fa-solid fa-image"></i>
                                        <span>Image unavailable</span>
                                    </div>
                                @else
                                    <div class="dest-photo-placeholder">
                                        <i class="fa-solid fa-image"></i>
                                        <span>Image unavailable</span>
                                    </div>
                                @endif
                            </div>
                            <span class="dest-photo-delete">
                                <input type="checkbox" name="delete_photos[]" value="{{ $photo->id }}">
                                Delete photo
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            <div style="margin-top:24px;display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="adm-btn adm-btn-primary">Save Destination</button>
                <a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline">Cancel</a>
            </div>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('new_photos');
    var list = document.getElementById('destUploadFileList');
    if (input && list) {
        input.addEventListener('change', function () {
            if (!input.files || input.files.length === 0) {
                list.textContent = '';
                return;
            }
            var names = Array.from(input.files).map(function (file) { return file.name; });
            list.textContent = names.length + ' file(s) selected: ' + names.join(', ');
        });
    }

    var coverInput = document.getElementById('cover_image');
    var coverFileName = document.getElementById('destCoverFileName');
    if (coverInput && coverFileName) {
        coverInput.addEventListener('change', function () {
            var file = coverInput.files && coverInput.files[0];
            coverFileName.textContent = file ? 'Selected: ' + file.name : '';

            if (!file) return;
            var preview = document.getElementById('destCoverPreview');
            if (!preview) {
                preview = document.createElement('img');
                preview.id = 'destCoverPreview';
                preview.className = 'dest-cover-preview';
                preview.alt = 'Selected destination cover image preview';
                coverFileName.insertAdjacentElement('afterend', preview);
            }
            if (preview.dataset.previewUrl) URL.revokeObjectURL(preview.dataset.previewUrl);
            preview.dataset.previewUrl = URL.createObjectURL(file);
            preview.src = preview.dataset.previewUrl;
        });
    }
});
</script>
@endsection
