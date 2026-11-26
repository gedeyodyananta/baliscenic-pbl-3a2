@extends('layouts.admin')
@section('title', $paymentAccount->id ? 'Edit Rekening' : 'Tambah Rekening')
@section('page_title', $paymentAccount->id ? 'Edit Rekening' : 'Tambah Rekening')

@section('content')
<div style="max-width:520px;">
    <div class="adm-card" style="padding:28px;">
        @if($errors->any())
            <div class="alert alert-error" style="margin-bottom:16px;">
                @foreach($errors->all() as $e)<p style="margin:2px 0;font-size:13px;">{{ $e }}</p>@endforeach
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ $paymentAccount->id ? route('admin.payment-accounts.update', $paymentAccount->id) : route('admin.payment-accounts.store') }}">
            @csrf
            @if($paymentAccount->id) @method('PUT') @endif

            <div class="adm-form-group">
                <label>Jenis</label>
                <select name="type" class="adm-form-control" id="typeSelect" onchange="toggleFields(this.value)">
                    <option value="bank" @selected(old('type', $paymentAccount->type) === 'bank')>Bank Transfer</option>
                    <option value="qris" @selected(old('type', $paymentAccount->type) === 'qris')>QRIS</option>
                </select>
            </div>

            <div id="bankFields">
                <div class="adm-form-group">
                    <label>Nama Bank</label>
                    <input type="text" name="bank_name" class="adm-form-control" value="{{ old('bank_name', $paymentAccount->bank_name) }}" placeholder="cth: BCA, Mandiri">
                </div>
                <div class="adm-form-group">
                    <label>No. Rekening</label>
                    <input type="text" name="account_number" class="adm-form-control" value="{{ old('account_number', $paymentAccount->account_number) }}">
                </div>
                <div class="adm-form-group">
                    <label>Atas Nama</label>
                    <input type="text" name="account_holder" class="adm-form-control" value="{{ old('account_holder', $paymentAccount->account_holder) }}">
                </div>
            </div>

            <div id="qrisFields" style="display:none;">
                <div class="adm-form-group">
                    <label for="qr_code_image">QRIS image</label>
                    <input id="qr_code_image" type="file" name="qr_code_image" class="adm-form-control" accept="image/*">
                </div>
            </div>

            <div class="adm-form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $paymentAccount->is_active ?? true) ? 'checked' : '' }}>
                    Aktifkan rekening ini
                </label>
            </div>

            <div style="display:flex;gap:12px;margin-top:8px;">
                <button type="submit" class="adm-btn adm-btn-primary">Simpan</button>
                <a href="{{ route('admin.payment-accounts.index') }}" class="adm-btn adm-btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
function toggleFields(val) {
    document.getElementById('bankFields').style.display = val === 'bank' ? '' : 'none';
    document.getElementById('qrisFields').style.display = val === 'qris' ? '' : 'none';
}
toggleFields(document.getElementById('typeSelect').value);
</script>
@endsection
