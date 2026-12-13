@extends('layouts.admin')

@section('title', $destination->exists ? 'Ubah Destinasi' : 'Tambah Destinasi')
@section('page_title', $destination->exists ? 'Ubah Destinasi' : 'Tambah Destinasi')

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
        <p class="bk-page-desc">Atur informasi destinasi, harga tiket, foto, dan ketersediaan.</p>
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
        <div class="adm-card-head"><h3>Informasi destinasi dan tiket</h3></div>
        <div class="adm-card-body padded">
            <div class="adm-form-grid">
                <div class="adm-form-group">
                    <label for="name">Nama destinasi (bahasa Indonesia) *</label>
                    <input id="name" name="name" class="adm-form-control" required maxlength="150"
                           value="{{ old('name', $destination->name) }}">
                </div>

                <div class="adm-form-group">
                    <label for="name_en">Nama destinasi (bahasa Inggris)</label>
                    <input id="name_en" name="name_en" class="adm-form-control" maxlength="150"
                           value="{{ old('name_en', $destination->name_en) }}"
                           placeholder="Nama bahasa Inggris (opsional)">
                </div>

                <div class="adm-form-group">
                    <label for="location">Lokasi</label>
                    <input id="location" name="location" class="adm-form-control" maxlength="255"
                           value="{{ old('location', $destination->location) }}">
                </div>

                <div class="adm-form-group">
                    <label for="category">Kategori</label>
                    <input id="category" name="category" class="adm-form-control" maxlength="50"
                           value="{{ old('category', $destination->category) }}"
                           placeholder="Pantai, air terjun, gunung...">
                </div>

                <div class="adm-form-group">
                    <label for="ticket_price">Harga tiket (Rp) *</label>
                    <input id="ticket_price" type="number" step="1" min="0" name="ticket_price"
                           class="adm-form-control" required
                           value="{{ old('ticket_price', $destination->ticket_price !== null ? (int) $destination->ticket_price : '') }}">
                </div>

                <div class="adm-form-group">
                    <label for="sort_order">Urutan tampilan</label>
                    <input id="sort_order" type="number" min="0" name="sort_order" class="adm-form-control"
                           value="{{ old('sort_order', $destination->sort_order ?? 0) }}">
                </div>

                <div class="adm-form-group">
                    <label for="availability_status">Ketersediaan *</label>
                    <select id="availability_status" name="availability_status" class="adm-form-control" required>
                        @php $currentAvailability = old('availability_status', $destination->availability_status ?? 'available'); @endphp
                        <option value="available" @selected($currentAvailability === 'available')>Tersedia</option>
                        <option value="temporarily_closed" @selected($currentAvailability === 'temporarily_closed')>Ditutup sementara</option>
                    </select>
                </div>

                <div class="adm-form-group" style="display:flex;align-items:flex-end;padding-bottom:6px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin:0;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1"
                               @checked(old('is_active', $destination->is_active ?? true))>
                        Tampilkan di situs publik
                    </label>
                </div>

                <div class="adm-form-group full">
                    <label for="description">Deskripsi (bahasa Indonesia)</label>
                    <textarea id="description" name="description" class="adm-form-control" rows="5">{{ old('description', $destination->description) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="description_en">Deskripsi (bahasa Inggris)</label>
                    <textarea id="description_en" name="description_en" class="adm-form-control" rows="5" placeholder="Terjemahan bahasa Inggris">{{ old('description_en', $destination->description_en) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="additional_information">Informasi tambahan (bahasa Indonesia)</label>
                    <textarea id="additional_information" name="additional_information" class="adm-form-control" rows="4">{{ old('additional_information', $destination->additional_information) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="additional_information_en">Informasi tambahan (bahasa Inggris)</label>
                    <textarea id="additional_information_en" name="additional_information_en" class="adm-form-control" rows="4" placeholder="Terjemahan bahasa Inggris">{{ old('additional_information_en', $destination->additional_information_en) }}</textarea>
                </div>

                <div class="adm-form-group full">
                    <label for="cover_image">Gambar sampul destinasi</label>
                    @if($destination->cover_image)
                        @php $coverImageExists = \Illuminate\Support\Facades\Storage::disk('public')->exists($destination->cover_image); @endphp
                        @if($coverImageExists)
                            <img id="destCoverPreview" class="dest-cover-preview"
                                 src="{{ asset('storage/' . $destination->cover_image) }}"
                                 alt="Gambar sampul saat ini untuk {{ $destination->localizedName() }}">
                        @endif
                    @endif
                    <input id="cover_image" type="file" name="cover_image"
                           accept="image/jpeg,image/png,image/webp" class="adm-form-control">
                    <div class="dest-upload-hint" style="margin-top:6px;">Pilih gambar JPG, PNG, atau WEBP (maks. 5 MB). Gambar baru akan menggantikan sampul saat ini.</div>
                    <div class="dest-upload-files" id="destCoverFileName" aria-live="polite"></div>
                    @if($destination->cover_image)
                        <label style="display:flex;align-items:center;gap:8px;margin-top:10px;">
                            <input type="checkbox" name="remove_cover_image" value="1">
                            Hapus gambar sampul saat ini
                        </label>
                    @endif
                </div>

                <div class="adm-form-group full">
                    <label for="new_photos">Unggah foto</label>
                    <label for="new_photos" class="dest-upload-box" style="display:block;">
                        <div class="dest-upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                        <div class="dest-upload-title">Pilih foto destinasi</div>
                        <div class="dest-upload-hint">JPG, JPEG, PNG, atau WEBP (maks. 5 MB per gambar; dapat memilih beberapa)</div>
                        <div class="dest-upload-files" id="destUploadFileList"></div>
                    </label>
                    <input id="new_photos" class="adm-visually-hidden-input" type="file" name="new_photos[]" accept="image/*" multiple>
                </div>
            </div>

            @if($destination->exists && $destination->photos->count() > 0)
                <h3 style="margin:24px 0 12px;font-size:14px;color:var(--adm-primary);">Foto saat ini</h3>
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
                                        <span>Gambar tidak tersedia</span>
                                    </div>
                                @else
                                    <div class="dest-photo-placeholder">
                                        <i class="fa-solid fa-image"></i>
                                        <span>Gambar tidak tersedia</span>
                                    </div>
                                @endif
                            </div>
                            <span class="dest-photo-delete">
                                <input type="checkbox" name="delete_photos[]" value="{{ $photo->id }}">
                                Hapus foto
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            <div style="margin-top:24px;display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="adm-btn adm-btn-primary">Simpan destinasi</button>
                <a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline">Batal</a>
            </div>
        </div>
    </div>

    {{-- Visitor Information --}}
    <div class="adm-card" style="margin-top:20px;">
        <div class="adm-card-head"><h3>Informasi pengunjung</h3></div>
        <div class="adm-card-body padded">
            <p style="margin:0 0 20px;font-size:13px;color:var(--adm-text-muted);">Semua kolom bersifat opsional. Kosongkan jika informasi belum tersedia.</p>
            <div class="adm-form-grid">

                <div class="adm-form-group">
                    <label for="opening_hours">Jam operasional</label>
                    <input id="opening_hours" name="opening_hours" class="adm-form-control" maxlength="100"
                           value="{{ old('opening_hours', $destination->opening_hours) }}"
                           placeholder="mis. 08.00–18.00 WITA">
                    <span style="font-size:11px;color:var(--adm-text-muted);">Contoh: 08.00–18.00 WITA atau 24 jam</span>
                </div>

                <div class="adm-form-group">
                    <label for="open_days">Hari operasional</label>
                    <input id="open_days" name="open_days" class="adm-form-control" maxlength="100"
                           value="{{ old('open_days', $destination->open_days) }}"
                           placeholder="mis. Senin–Minggu atau Setiap hari">
                    <span style="font-size:11px;color:var(--adm-text-muted);">Contoh: Senin–Minggu atau Setiap hari</span>
                </div>

                <div class="adm-form-group full">
                    <label for="address">Alamat (bahasa Indonesia)</label>
                    <input id="address" name="address" class="adm-form-control" maxlength="500"
                           value="{{ old('address', $destination->address) }}"
                           placeholder="mis. Jl. Raya Sekumpul, Lemukih, Sawan, Buleleng, Bali">
                </div>

                <div class="adm-form-group full">
                    <label for="address_en">Alamat (bahasa Inggris)</label>
                    <input id="address_en" name="address_en" class="adm-form-control" maxlength="500"
                           value="{{ old('address_en', $destination->address_en) }}"
                           placeholder="e.g. Jl. Raya Sekumpul, Lemukih, Sawan, Buleleng, Bali">
                </div>

                <div class="adm-form-group full">
                    <label for="maps_url">Tautan Google Maps</label>
                    <input id="maps_url" type="url" name="maps_url" class="adm-form-control" maxlength="1000"
                           value="{{ old('maps_url', $destination->maps_url) }}"
                           placeholder="https://maps.google.com/?q=...">
                    <span style="font-size:11px;color:var(--adm-text-muted);">Tempel tautan berbagi dari Google Maps.</span>
                </div>

                <div class="adm-form-group full">
                    <label for="facilities">Fasilitas tersedia (bahasa Indonesia)</label>
                    <textarea id="facilities" name="facilities" class="adm-form-control" rows="3"
                              placeholder="Satu fasilitas per baris, mis.&#10;Toilet umum&#10;Tempat parkir&#10;Warung makan">{{ old('facilities', $destination->facilities) }}</textarea>
                    <span style="font-size:11px;color:var(--adm-text-muted);">Satu fasilitas per baris.</span>
                </div>

                <div class="adm-form-group full">
                    <label for="facilities_en">Fasilitas tersedia (bahasa Inggris)</label>
                    <textarea id="facilities_en" name="facilities_en" class="adm-form-control" rows="3"
                              placeholder="One facility per line, e.g.&#10;Public restroom&#10;Parking area&#10;Food stall">{{ old('facilities_en', $destination->facilities_en) }}</textarea>
                    <span style="font-size:11px;color:var(--adm-text-muted);">One facility per line.</span>
                </div>

                <div class="adm-form-group full">
                    <label for="visitor_guidelines">Panduan pengunjung (bahasa Indonesia)</label>
                    <textarea id="visitor_guidelines" name="visitor_guidelines" class="adm-form-control" rows="4"
                              placeholder="Satu panduan per baris, mis.&#10;Pakai pakaian sopan saat masuk pura&#10;Dilarang membuang sampah sembarangan">{{ old('visitor_guidelines', $destination->visitor_guidelines) }}</textarea>
                    <span style="font-size:11px;color:var(--adm-text-muted);">Satu panduan per baris.</span>
                </div>

                <div class="adm-form-group full">
                    <label for="visitor_guidelines_en">Panduan pengunjung (bahasa Inggris)</label>
                    <textarea id="visitor_guidelines_en" name="visitor_guidelines_en" class="adm-form-control" rows="4"
                              placeholder="One guideline per line, e.g.&#10;Wear modest clothing when entering temples&#10;Do not litter">{{ old('visitor_guidelines_en', $destination->visitor_guidelines_en) }}</textarea>
                    <span style="font-size:11px;color:var(--adm-text-muted);">One guideline per line.</span>
                </div>

            </div>

            <div style="margin-top:24px;display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="adm-btn adm-btn-primary">Simpan destinasi</button>
                <a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline">Batal</a>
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
            list.textContent = names.length + ' berkas dipilih: ' + names.join(', ');
        });
    }

    var coverInput = document.getElementById('cover_image');
    var coverFileName = document.getElementById('destCoverFileName');
    if (coverInput && coverFileName) {
        coverInput.addEventListener('change', function () {
            var file = coverInput.files && coverInput.files[0];
            coverFileName.textContent = file ? 'Dipilih: ' + file.name : '';

            if (!file) return;
            var preview = document.getElementById('destCoverPreview');
            if (!preview) {
                preview = document.createElement('img');
                preview.id = 'destCoverPreview';
                preview.className = 'dest-cover-preview';
                preview.alt = 'Pratinjau gambar sampul destinasi yang dipilih';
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
