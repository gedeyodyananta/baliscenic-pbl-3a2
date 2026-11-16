@extends('layouts.admin')
@section('title', $rekening->id ? 'Edit Rekening' : 'Tambah Rekening')
@section('page_title', $rekening->id ? 'Edit Rekening' : 'Tambah Rekening')

@section('content')
<div style="max-width:520px;">
    <div class="adm-card" style="padding:28px;">
        @if($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach($errors->all() as $e)<p style="margin:2px 0;font-size:13px;">{{ $e }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ $rekening->id ? route('admin.rekening.update', $rekening->id) : route('admin.rekening.store') }}">
            @csrf
            @if($rekening->id) @method('PUT') @endif

            <div class="adm-form-group">
                <label>Jenis</label>
                <select name="jenis" class="adm-form-control" id="jenisSelect" onchange="toggleFields(this.value)">
                    <option value="bank" @selected(old('jenis', $rekening->jenis) === 'bank')>Bank Transfer</option>
                    <option value="qris" @selected(old('jenis', $rekening->jenis) === 'qris')>QRIS</option>
                </select>
            </div>

            <div id="bankFields">
                <div class="adm-form-group">
                    <label>Nama Bank</label>
                    <input type="text" name="nama_bank" class="adm-form-control" value="{{ old('nama_bank', $rekening->nama_bank) }}" placeholder="cth: BCA, Mandiri">
                </div>
                <div class="adm-form-group">
                    <label>No. Rekening</label>
                    <input type="text" name="no_rekening" class="adm-form-control" value="{{ old('no_rekening', $rekening->no_rekening) }}">
                </div>
                <div class="adm-form-group">
                    <label>Atas Nama</label>
                    <input type="text" name="atas_nama" class="adm-form-control" value="{{ old('atas_nama', $rekening->atas_nama) }}">
                </div>
            </div>

            <div id="qrisFields" style="display:none;">
                <div class="adm-form-group">
                    <label>Nama QRIS</label>
                    <input type="text" name="nama_qris" class="adm-form-control" value="{{ old('nama_qris', $rekening->nama_qris) }}" placeholder="cth: Bali Scenic Official">
                </div>
            </div>

            <div class="adm-form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $rekening->is_aktif ?? true) ? 'checked' : '' }}>
                    Aktifkan rekening ini
                </label>
            </div>

            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="adm-btn adm-btn-primary">Simpan</button>
                <a href="{{ route('admin.rekening.index') }}" class="adm-btn adm-btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleFields(val) {
    document.getElementById('bankFields').style.display = val === 'bank' ? '' : 'none';
    document.getElementById('qrisFields').style.display = val === 'qris' ? '' : 'none';
}
toggleFields(document.getElementById('jenisSelect').value);
</script>
@endsection
