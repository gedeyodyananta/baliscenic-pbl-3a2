@extends('layouts.admin')
@section('title', 'Rekening Pembayaran')
@section('page_title', 'Rekening Pembayaran')

@section('content')
<div style="margin-bottom:20px;">
    <a href="{{ route('admin.rekening.create') }}" class="adm-btn adm-btn-primary">
        <i class="fa-solid fa-plus"></i> Tambah Rekening
    </a>
</div>

@include('admin.partials.flash')

<div class="adm-card" style="overflow:auto;">
    <table class="adm-table">
        <thead>
            <tr>
                <th>Jenis</th>
                <th>Detail</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekening as $rek)
            <tr>
                <td><span style="text-transform:uppercase;font-weight:700;font-size:12px;">{{ $rek->jenis }}</span></td>
                <td>{{ $rek->display_name }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.rekening.toggle', $rek->id) }}" style="display:inline;">
                        @csrf
                        <button type="submit" style="border:none;background:none;cursor:pointer;font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                            background:{{ $rek->is_aktif ? '#d1fae5' : '#fee2e2' }};
                            color:{{ $rek->is_aktif ? '#065f46' : '#991b1b' }};">
                            {{ $rek->is_aktif ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                </td>
                <td style="display:flex;gap:6px;">
                    <a href="{{ route('admin.rekening.edit', $rek->id) }}" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                    <form method="POST" action="{{ route('admin.rekening.destroy', $rek->id) }}" onsubmit="return confirm('Hapus rekening ini?')">
                        @csrf @method('DELETE')
                        <button class="adm-btn adm-btn-sm" style="background:#dc2626;color:white;border:none;">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="4" style="text-align:center;padding:40px;color:var(--adm-text-muted);">Belum ada rekening.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
