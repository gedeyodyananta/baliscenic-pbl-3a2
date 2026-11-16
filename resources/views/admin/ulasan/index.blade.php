@extends('layouts.admin')
@section('title', 'Ulasan')
@section('page_title', 'Moderasi Ulasan')

@section('content')
<div style="margin-bottom:20px;">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;">
        <select name="status" class="adm-form-control" style="width:180px;">
            <option value="">Semua Status</option>
            <option value="menunggu" @selected(request('status')==='menunggu')>Menunggu</option>
            <option value="disetujui" @selected(request('status')==='disetujui')>Disetujui</option>
        </select>
        <button type="submit" class="adm-btn adm-btn-primary">Filter</button>
        @if(request('status'))
            <a href="{{ route('admin.ulasan.index') }}" class="adm-btn adm-btn-outline">Reset</a>
        @endif
    </form>
</div>

@include('admin.partials.flash')

<div class="adm-card" style="overflow:auto;">
    <table class="adm-table">
        <thead>
            <tr>
                <th>Pemesan</th>
                <th>Destinasi</th>
                <th>Rating</th>
                <th>Komentar</th>
                <th>Status</th>
                <th>Tanggal</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($ulasan as $u)
            <tr>
                <td>
                    <span style="font-size:12px;font-weight:600;">{{ $u->pemesanan?->kode_booking ?? '-' }}</span><br>
                    <small style="color:var(--adm-text-muted);">{{ $u->pemesanan?->user?->name ?? '-' }}</small>
                </td>
                <td>{{ $u->destinasi?->name ?? '-' }}</td>
                <td>
                    <span style="display:flex;gap:2px;">
                        @for($i=1;$i<=5;$i++)
                            <i class="fa-solid fa-star" style="font-size:11px;color:{{ $i <= $u->rating ? '#f59e0b' : '#d1d5db' }};"></i>
                        @endfor
                    </span>
                </td>
                <td style="max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $u->komentar ?? '-' }}</td>
                <td>
                    <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                        background:{{ $u->status_moderasi === 'disetujui' ? '#d1fae5' : '#fef3cd' }};
                        color:{{ $u->status_moderasi === 'disetujui' ? '#065f46' : '#92400e' }};">
                        {{ ucfirst($u->status_moderasi) }}
                    </span>
                </td>
                <td>{{ $u->created_at->format('d M Y') }}</td>
                <td style="display:flex;gap:6px;flex-wrap:wrap;">
                    @if($u->status_moderasi === 'menunggu')
                        <form method="POST" action="{{ route('admin.ulasan.approve', $u->id_ulasan) }}">
                            @csrf
                            <button class="adm-btn adm-btn-sm" style="background:#059669;color:white;border:none;">Setujui</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.ulasan.reject', $u->id_ulasan) }}">
                            @csrf
                            <button class="adm-btn adm-btn-sm adm-btn-outline">Tarik</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.ulasan.destroy', $u->id_ulasan) }}" onsubmit="return confirm('Hapus ulasan ini?')">
                        @csrf @method('DELETE')
                        <button class="adm-btn adm-btn-sm" style="background:#dc2626;color:white;border:none;">Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--adm-text-muted);">Belum ada ulasan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:16px;">{{ $ulasan->links() }}</div>
@endsection
