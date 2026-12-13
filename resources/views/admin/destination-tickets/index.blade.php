 @extends('layouts.admin')

@section('title', 'Destinasi')
@section('page_title', 'Destinasi')

@section('top_actions')
    <a href="{{ route('admin.destinations.create') }}" class="adm-btn adm-btn-gold adm-btn-sm">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah destinasi
    </a>
@endsection

@section('styles')
<style>
.d2-toolbar { display:flex; align-items:center; gap:12px; margin-bottom:20px; flex-wrap:wrap; }
.d2-search-input { flex:1 1 240px; min-width:0; max-width:360px; padding:9px 12px; border-radius:8px; border:1px solid var(--adm-control-border); background:#fff; font-size:13px; color:var(--adm-text); }
.d2-search-input:focus-visible { outline:3px solid var(--adm-primary); outline-offset:2px; }
.d2-panel { background:#fff; border-radius:12px; border:1px solid var(--adm-border); overflow:hidden; }
.d2-table-wrap { overflow-x:auto; overscroll-behavior-inline:contain; }
.d2-table { width:100%; border-collapse:collapse; }
.d2-table { min-width:1000px; table-layout:fixed; }
.d2-table th { background:#F2F1EB; padding:12px 10px; text-align:left; font-size:11px; font-weight:700; color:var(--adm-muted); letter-spacing:.05em; text-transform:uppercase; border-bottom:1px solid var(--adm-border); white-space:nowrap; }
.d2-table td { padding:13px 10px; border-bottom:1px solid var(--adm-border); vertical-align:middle; }
.d2-table th:nth-child(1) { width:8%; }
.d2-table th:nth-child(2) { width:15%; }
.d2-table th:nth-child(3) { width:8%; }
.d2-table th:nth-child(4) { width:10%; }
.d2-table th:nth-child(5) { width:7.2%; }
.d2-table th:nth-child(6) { width:6.5%; }
.d2-table th:nth-child(7) { width:8%; }
.d2-table th:nth-child(8) { width:15%; }
.d2-table th:nth-child(9) { width:5.5%; }
.d2-table th:nth-child(10) { width:16.8%; }
.d2-table td:nth-child(3) { padding-left:5px; padding-right:5px; }
.d2-table td:nth-child(3) .d2-badge { padding-left:8px; padding-right:8px; }
.d2-table tr:last-child td { border-bottom:none; }
.d2-table tr:hover td { background:#F8F8F4; }
.d2-thumb { width:56px; height:56px; border-radius:8px; object-fit:cover; border:1px solid var(--adm-border); display:block; }
.d2-thumb-placeholder { width:56px; height:56px; border-radius:8px; background:var(--adm-bg); border:1px solid var(--adm-border); display:flex; align-items:center; justify-content:center; color:var(--adm-muted); font-size:18px; }
.d2-dest-name { font-size:14px; font-weight:700; color:var(--adm-primary); margin-bottom:2px; }
.d2-loc-zone { font-size:12px; color:var(--adm-muted); }
.d2-pin { color:#79551F; margin-right:4px; }
.d2-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px; font-size:11px; font-weight:600; background:#F2F1EB; color:var(--adm-text); }
.d2-status { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:600; border:none; }
.d2-status-toggle { min-height:36px; cursor:pointer; transition:background-color .15s ease,color .15s ease,transform .15s ease; }
.d2-status-toggle.d2-status-active:hover { background:#166534; color:#fff; }
.d2-status-toggle.d2-status-draft:hover { background:#991b1b; color:#fff; }
.d2-status-toggle:active { transform:translateY(1px); }
.d2-status-toggle:focus-visible { outline:3px solid var(--adm-primary); outline-offset:3px; }
.d2-status::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; flex-shrink:0; }
.d2-status-active { background:#dcfce7; color:#15803d; }
.d2-status-draft { background:#fee2e2; color:#991b1b; }
.d2-act-edit { display:inline-flex; align-items:center; gap:5px; padding:6px 12px; min-height:34px; border-radius:7px; border:1px solid var(--adm-control-border); color:var(--adm-primary); background:#fff; font-size:12px; font-weight:600; cursor:pointer; text-decoration:none; }
.d2-act-edit:hover { background:var(--adm-primary); color:#fff; }
.d2-act-del { display:inline-flex; align-items:center; gap:5px; padding:5px 10px; border-radius:6px; border:1.5px solid #fecaca; color:#dc2626; background:#fff5f5; font-size:12px; font-weight:500; cursor:pointer; }
.d2-act-del:hover { background:#dc2626; color:#fff; }
.d2-table-footer { display:flex; align-items:center; justify-content:space-between; padding:14px 20px; border-top:1px solid var(--adm-border); background:#F8F8F4; flex-wrap:wrap; gap:10px; }
.d2-actions { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
@media (max-width:640px) {
    .d2-search-input { flex-basis:100%; max-width:none; }
    .d2-search-input,
    .d2-toolbar .adm-btn,
    .d2-act-edit,
    .d2-act-del { min-height:44px; }
    .d2-status-toggle { min-height:44px; }
}
</style>
@endsection

@section('content')
<div class="d2-toolbar">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <label for="dest-search" class="sr-only">Cari destinasi</label>
        <input type="text" id="dest-search" name="search" value="{{ request('search') }}"
               placeholder="Cari nama atau lokasi..." class="d2-search-input">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Cari
        </button>
        @if(request()->filled('search'))
            <a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline adm-btn-sm"
               title="Hapus filter" aria-label="Hapus filter destinasi">Atur ulang</a>
        @endif
    </form>
</div>

<div class="d2-panel">
    <div class="d2-table-wrap adm-priority-list">
        <table class="d2-table" role="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Destinasi</th>
                    <th>Kategori</th>
                    <th>Harga tiket</th>
                    <th>Pemesanan</th>
                    <th>Ulasan</th>
                    <th title="Menentukan apakah destinasi ditayangkan di situs publik">Tayang</th>
                    <th title="Menentukan apakah destinasi sedang dibuka untuk pengunjung">Buka untuk kunjungan</th>
                    <th>Urutan</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($destinations as $item)
                    @php
                        $coverAvailable = $item->cover_image
                            && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->cover_image);
                        $thumbUrl = $coverAvailable
                            ? asset('storage/' . $item->cover_image)
                            : $item->photos->first(fn ($photo) => $photo->fileExists())?->url;
                    @endphp
                    <tr>
                        <td>
                            @if($thumbUrl)
                                <img src="{{ $thumbUrl }}" alt="{{ $item->name }}" class="d2-thumb" loading="lazy"
                                     onerror="this.onerror=null;this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div class="d2-thumb-placeholder" style="display:none;"><i class="fa-solid fa-image"></i></div>
                            @else
                                <div class="d2-thumb-placeholder"><i class="fa-solid fa-image"></i></div>
                            @endif
                        </td>
                        <td>
                            <div class="d2-dest-name">{{ $item->name }}</div>
                            <div class="d2-loc-zone">
                                <i class="fa-solid fa-location-dot d2-pin"></i>{{ $item->location ?? '-' }}
                            </div>
                        </td>
                        <td>
                            <span class="d2-badge">{{ $item->localizedCategory() ?? '-' }}</span>
                        </td>
                        <td><strong>Rp {{ number_format((float) $item->ticket_price, 0, ',', '.') }}</strong></td>
                        <td><span class="adm-compact-label">Pemesanan</span>{{ $item->bookings_count }}</td>
                        <td><span class="adm-compact-label">Ulasan</span>{{ $item->reviews_count }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.destinations.toggle', $item) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="d2-status d2-status-toggle {{ $item->is_active ? 'd2-status-active' : 'd2-status-draft' }}"
                                        aria-label="{{ $item->is_active ? 'Sembunyikan' : 'Tampilkan' }} {{ $item->name }}">
                                    {{ $item->is_active ? 'Tayang' : 'Tidak tayang' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <span class="d2-status {{ $item->isAvailable() ? 'd2-status-active' : 'd2-status-draft' }}">
                                {{ $item->isAvailable() ? 'Buka' : 'Tutup' }}
                            </span>
                        </td>
                        <td><span class="adm-compact-label">Urutan</span>{{ $item->sort_order }}</td>
                        <td>
                            <div class="d2-actions">
                                <a href="{{ route('admin.destinations.edit', $item) }}" class="d2-act-edit">
                                    <i class="fa-solid fa-pen" aria-hidden="true"></i> Ubah
                                </a>
                                <form method="POST" action="{{ route('admin.destinations.destroy', $item) }}"
                                      onsubmit="admConfirmSubmit(event, 'Hapus destinasi ini?', 'Hapus')" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="d2-act-del">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align:center;padding:40px;color:var(--adm-text-muted);">
                            Tidak ada destinasi yang ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($destinations->hasPages())
        <div class="d2-table-footer">
            @include('admin.partials.pagination', ['paginator' => $destinations])
        </div>
    @endif
</div>
@endsection
