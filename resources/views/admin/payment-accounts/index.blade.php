@extends('layouts.admin')
@section('title', 'Rekening Pembayaran')
@section('page_title', 'Rekening Pembayaran')

@section('content')
<div style="margin-bottom:20px;">
    <a href="{{ route('admin.payment-accounts.create') }}" class="adm-btn adm-btn-primary">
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
            @forelse($paymentAccounts as $account)
            <tr>
                <td><span style="text-transform:uppercase;font-weight:700;font-size:12px;">{{ $account->type }}</span></td>
                <td>{{ $account->display_name }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.payment-accounts.toggle', $account->id) }}" style="display:inline;">
                        @csrf
                        <button type="submit" style="border:none;background:none;cursor:pointer;font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                            background:{{ $account->is_active ? '#d1fae5' : '#fee2e2' }};
                            color:{{ $account->is_active ? '#065f46' : '#991b1b' }};">
                            {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>
                    </form>
                </td>
                <td style="display:flex;gap:6px;">
                    <a href="{{ route('admin.payment-accounts.edit', $account->id) }}" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                    <form method="POST" action="{{ route('admin.payment-accounts.destroy', $account->id) }}" onsubmit="return confirm('Hapus rekening ini?')">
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
