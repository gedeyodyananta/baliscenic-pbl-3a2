@extends('layouts.admin')
@section('title', 'Pemesanan')
@section('page_title', 'Daftar Pemesanan')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Kode / Nama / Email" class="adm-form-control" style="width:220px;">
        <select name="status" class="adm-form-control" style="width:200px;">
            <option value="">Semua Status</option>
            @foreach($statuses as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ \App\Models\Pemesanan::statusLabel($s) }}</option>
            @endforeach
        </select>
        <button type="submit" class="adm-btn adm-btn-primary">Filter</button>
        @if(request()->hasAny(['search','status']))
            <a href="{{ route('admin.pemesanan.index') }}" class="adm-btn adm-btn-outline">Reset</a>
        @endif
    </form>
    <a href="{{ route('admin.pemesanan.export') }}" class="adm-btn adm-btn-outline">
        <i class="fa-solid fa-file-csv"></i> Export CSV
    </a>
</div>

@include('admin.partials.flash')

<div class="adm-card" style="overflow:auto;">
    <table class="adm-table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Tanggal Kunjungan</th>
                <th>Tiket</th>
                <th>Total</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($pemesanan as $p)
            <tr>
                <td><strong style="font-size:12px;letter-spacing:0.5px;">{{ $p->kode_booking }}</strong></td>
                <td>
                    <span style="font-weight:600;">{{ $p->nama_pemesan }}</span><br>
                    <small style="color:var(--adm-text-muted);">{{ $p->email }}</small>
                </td>
                <td>{{ $p->tanggal_kunjungan->format('d M Y') }}</td>
                <td>{{ $p->jumlah_tiket }}</td>
                <td>Rp {{ number_format($p->total_pembayaran, 0, ',', '.') }}</td>
                <td>
                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                        background:{{ match($p->status) {
                            'menunggu_konfirmasi','menunggu_pembayaran','menunggu_verifikasi' => '#fef3cd',
                            'dibayar','selesai' => '#d1fae5',
                            'ditolak','kedaluwarsa','dibatalkan' => '#fee2e2',
                            default => '#f3f4f6'
                        } }};
                        color:{{ match($p->status) {
                            'menunggu_konfirmasi','menunggu_pembayaran','menunggu_verifikasi' => '#92400e',
                            'dibayar','selesai' => '#065f46',
                            'ditolak','kedaluwarsa','dibatalkan' => '#991b1b',
                            default => '#374151'
                        } }};">
                        {{ \App\Models\Pemesanan::statusLabel($p->status) }}
                    </span>
                </td>
                <td>{{ $p->created_at->format('d M Y') }}</td>
                <td><a href="{{ route('admin.pemesanan.show', $p->id_pemesanan) }}" class="adm-btn adm-btn-sm adm-btn-outline">Detail</a></td>
            </tr>
            @empty
            <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--adm-text-muted);">Belum ada pemesanan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:16px;">{{ $pemesanan->links() }}</div>
@endsection
