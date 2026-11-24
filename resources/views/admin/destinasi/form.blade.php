@extends('layouts.admin')

@section('title', $destinasi->exists ? 'Edit Destination' : 'Add Destination')
@section('page_title', $destinasi->exists ? 'Edit Destination' : 'Add Destination')

@section('content')
<form method="POST"
      action="{{ $destinasi->exists ? route('admin.destinasi.update', $destinasi) : route('admin.destinasi.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($destinasi->exists)
        @method('PUT')
    @endif

    <div class="adm-card" style="padding:24px;">
        <div class="adm-form-grid">
            <div class="adm-form-group">
                <label for="nama_destinasi">Name *</label>
                <input id="nama_destinasi" name="nama_destinasi" class="adm-form-control" required maxlength="150"
                       value="{{ old('nama_destinasi', $destinasi->nama_destinasi) }}">
            </div>

            <div class="adm-form-group">
                <label for="lokasi">Location</label>
                <input id="lokasi" name="lokasi" class="adm-form-control" maxlength="255"
                       value="{{ old('lokasi', $destinasi->lokasi) }}">
            </div>

            <div class="adm-form-group">
                <label for="jenis_wisata_alam">Type</label>
                <input id="jenis_wisata_alam" name="jenis_wisata_alam" class="adm-form-control" maxlength="50"
                       value="{{ old('jenis_wisata_alam', $destinasi->jenis_wisata_alam) }}"
                       placeholder="Beach, Waterfall, Mountain...">
            </div>

            <div class="adm-form-group">
                <label for="harga_tiket">Ticket Price (IDR) *</label>
                <input id="harga_tiket" type="number" step="0.01" min="0" name="harga_tiket"
                       class="adm-form-control" required
                       value="{{ old('harga_tiket', $destinasi->harga_tiket) }}">
            </div>

            <div class="adm-form-group">
                <label for="urutan">Display Order</label>
                <input id="urutan" type="number" min="0" name="urutan" class="adm-form-control"
                       value="{{ old('urutan', $destinasi->urutan ?? 0) }}">
            </div>

            <div class="adm-form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="hidden" name="is_aktif" value="0">
                    <input type="checkbox" name="is_aktif" value="1"
                           @checked(old('is_aktif', $destinasi->is_aktif ?? true))>
                    Visible on the public site
                </label>
            </div>

            <div class="adm-form-group full">
                <label for="deskripsi">Description</label>
                <textarea id="deskripsi" name="deskripsi" class="adm-form-control" rows="5">{{ old('deskripsi', $destinasi->deskripsi) }}</textarea>
            </div>

            <div class="adm-form-group full">
                <label for="informasi_lainnya">Additional Information</label>
                <textarea id="informasi_lainnya" name="informasi_lainnya" class="adm-form-control" rows="4">{{ old('informasi_lainnya', $destinasi->informasi_lainnya) }}</textarea>
            </div>

            <div class="adm-form-group full">
                <label for="foto_baru">Add Photos</label>
                <input id="foto_baru" type="file" name="foto_baru[]" class="adm-form-control"
                       accept="image/*" multiple>
            </div>
        </div>

        @if($destinasi->exists && $destinasi->foto->count() > 0)
            <h3 style="margin:24px 0 12px;font-size:14px;">Existing Photos</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;">
                @foreach($destinasi->foto as $foto)
                    <label style="display:block;border:1px solid var(--adm-border);border-radius:8px;overflow:hidden;cursor:pointer;">
                        <img src="{{ $foto->url }}" alt="{{ $destinasi->nama_destinasi }}"
                             width="240" height="160" loading="lazy"
                             style="display:block;width:100%;height:100px;object-fit:cover;">
                        <span style="display:flex;align-items:center;gap:6px;padding:8px;font-size:12px;">
                            <input type="checkbox" name="hapus_foto[]" value="{{ $foto->id }}">
                            Delete
                        </span>
                    </label>
                @endforeach
            </div>
        @endif

        <div style="margin-top:24px;display:flex;gap:10px;">
            <button type="submit" class="adm-btn adm-btn-primary">Save Destination</button>
            <a href="{{ route('admin.destinasi.index') }}" class="adm-btn adm-btn-outline">Cancel</a>
        </div>
    </div>
</form>
@endsection
