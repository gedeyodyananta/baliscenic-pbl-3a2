 @extends('layouts.admin')

@section('title', 'Destinasi')
@section('page_title', 'Destinasi')

@section('top_actions')
    <a href="{{ route('admin.destinations.create') }}" class="adm-btn adm-btn-gold adm-btn-sm">
        <i data-lucide="plus" aria-hidden="true"></i> Tambah destinasi
    </a>
@endsection

@section('styles')
<style>
.d2-toolbar { display:flex; align-items:center; gap:8px; margin-bottom:16px; flex-wrap:wrap; }
.d2-search-input { flex:1 1 240px; min-width:0; max-width:360px; padding:9px 12px; border-radius:8px; border:1px solid var(--adm-control-border); background:#fff; font-size:13px; color:var(--adm-text); }
.d2-search-input:focus-visible { outline:3px solid var(--adm-primary); outline-offset:2px; }
.d2-panel { background:#fff; border-radius:12px; border:1px solid var(--adm-border); overflow:hidden; }
.d2-table-wrap { overflow-x:auto; overscroll-behavior-inline:contain; }
.d2-table { width:100%; border-collapse:collapse; }
.d2-table { min-width:1080px; table-layout:fixed; }
.d2-table th { background:#F2F1EB; padding:12px 10px; text-align:left; font-size:11px; font-weight:700; color:var(--adm-muted); letter-spacing:.05em; text-transform:uppercase; border-bottom:1px solid var(--adm-border); white-space:nowrap; }
.d2-table td { padding:10px; border-bottom:1px solid var(--adm-border); vertical-align:middle; }
.d2-table th:nth-child(1) { width:78px; }
.d2-table th:nth-child(3) { width:155px; }
.d2-table th:nth-child(4) { width:108px; }
.d2-table th:nth-child(5) { width:93px; }
.d2-table :is(th, td):nth-child(5) { text-align:center; }
.d2-table :is(th, td):nth-child(6),
.d2-table :is(th, td):nth-child(7) { width:142px; }
.d2-table :is(th, td):last-child:not([colspan]) { width:200px; padding-inline-end:16px; }
.d2-category { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.d2-table tr:last-child td { border-bottom:none; }
.d2-table tr:hover td { background:#F8F8F4; }
.d2-thumb { width:56px; height:56px; border-radius:8px; object-fit:cover; border:1px solid var(--adm-border); display:block; }
.d2-thumb-placeholder { width:56px; height:56px; border-radius:8px; background:var(--adm-bg); border:1px solid var(--adm-border); display:flex; align-items:center; justify-content:center; color:var(--adm-muted); font-size:18px; }
.d2-dest-name { font-size:14px; font-weight:700; color:var(--adm-primary); margin-bottom:2px; }
.d2-loc-zone { font-size:12px; color:var(--adm-muted); }
.d2-pin { color:#79551F; margin-right:4px; }
.d2-status { display:inline-flex; align-items:center; justify-content:center; gap:5px; min-height:36px; width:max-content; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:700; line-height:1.25; text-align:center; white-space:nowrap; border:none; }
.d2-status-toggle { cursor:pointer; }
.d2-status-toggle.d2-status-active:hover { background:#166534; color:#fff; }
.d2-status-toggle.d2-status-draft:hover { background:#991b1b; color:#fff; }
.d2-status-toggle:active { transform:translateY(1px); }
.d2-status-toggle:focus-visible { outline:3px solid var(--adm-primary); outline-offset:3px; }
.d2-status::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; flex-shrink:0; }
.d2-status-active { background:#dcfce7; color:#15803d; }
.d2-status-draft { background:#fee2e2; color:#991b1b; }
.d2-table .adm-actions { flex-wrap:nowrap; }
.d2-table .adm-actions .adm-btn { padding-inline:10px; white-space:nowrap; font-size:12px; }
.d2-table .adm-actions .lucide { font-size:12px; }
.d2-table-footer { display:flex; align-items:center; justify-content:space-between; padding:14px 20px; border-top:1px solid var(--adm-border); background:#F8F8F4; flex-wrap:wrap; gap:10px; }
@media (max-width:640px) {
    .d2-search-input { flex-basis:100%; max-width:none; }
    .d2-search-input,
    .d2-toolbar .adm-btn { min-height:44px; }
    .d2-status { min-height:44px; }
}
@media (max-width:767px) {
    .d2-table :is(th, td):nth-child(6),
    .d2-table :is(th, td):nth-child(7),
    .d2-table :is(th, td):last-child:not([colspan]) { width:auto; }
    .d2-table .adm-actions { flex-wrap:wrap; }
}
</style>
@endsection

@section('content')
<form method="GET" class="d2-toolbar">
    <label for="dest-search" class="sr-only">Cari destinasi</label>
    <input type="text" id="dest-search" name="search" value="{{ request('search') }}"
           placeholder="Cari nama atau lokasi..." class="d2-search-input">
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
        <i data-lucide="search" aria-hidden="true"></i> Cari
    </button>
    @if(request()->filled('search'))
        <a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline adm-btn-sm"
           title="Hapus filter" aria-label="Hapus filter destinasi">Hapus filter</a>
    @endif
</form>

<div class="d2-panel">
    <div class="d2-table-wrap adm-priority-list adm-sticky-actions">
        <table class="d2-table" role="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Destinasi</th>
                    <th>Kategori</th>
                    <th>Harga tiket</th>
                    <th>Pemesanan</th>
                    <th title="Menentukan apakah destinasi ditayangkan di situs publik">Publikasi</th>
                    <th title="Menentukan apakah destinasi sedang dibuka untuk pengunjung">Ketersediaan</th>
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
                                <div class="d2-thumb-placeholder" style="display:none;"><i data-lucide="image"></i></div>
                            @else
                                <div class="d2-thumb-placeholder"><i data-lucide="image"></i></div>
                            @endif
                        </td>
                        <td>
                            <div class="d2-dest-name">{{ $item->name }}</div>
                            <div class="d2-loc-zone">
                                <i data-lucide="map-pin" class="d2-pin"></i>{{ $item->location ?? '-' }}
                            </div>
                        </td>
                        <td>
                            <span class="d2-category" title="{{ $item->localizedCategory() }}">{{ $item->localizedCategory() ?? '-' }}</span>
                        </td>
                        <td><strong>Rp {{ number_format((float) $item->ticket_price, 0, ',', '.') }}</strong></td>
                        <td><span class="adm-compact-label">Pemesanan</span>{{ $item->bookings_count }}</td>
                        <td>
                            <span class="adm-compact-label">Publikasi</span>
                            <form method="POST" action="{{ route('admin.destinations.toggle', $item) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="d2-status d2-status-toggle {{ $item->is_active ? 'd2-status-active' : 'd2-status-draft' }}"
                                        aria-label="{{ $item->is_active ? 'Sembunyikan' : 'Tampilkan' }} {{ $item->name }}">
                                    {{ $item->is_active ? 'Tayang' : 'Tidak tayang' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <span class="adm-compact-label">Ketersediaan</span>
                            <span class="d2-status {{ $item->isAvailable() ? 'd2-status-active' : 'd2-status-draft' }}">
                                {{ $item->isAvailable() ? 'Buka' : 'Tutup sementara' }}
                            </span>
                        </td>
                        <td>
                            <div class="adm-actions">
                                <a href="{{ route('admin.destinations.edit', $item) }}" class="adm-btn adm-btn-outline adm-btn-sm">
                                    <i data-lucide="pencil" aria-hidden="true"></i> Ubah
                                </a>
                                <form method="POST" action="{{ route('admin.destinations.destroy', $item) }}"
                                      onsubmit="admConfirmSubmit(event, 'Hapus destinasi ini?', 'Hapus')" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">
                                        <i data-lucide="trash-2" aria-hidden="true"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:40px;color:var(--adm-text-muted);">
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
