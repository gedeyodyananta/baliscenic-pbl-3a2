@extends('layouts.admin')

@section('title', 'Destinations')
@section('page_title', 'Destinations')
@section('top_actions')
    <a href="{{ route('admin.destinasi.create') }}" class="adm-btn adm-btn-gold adm-btn-sm">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Destination
    </a>
@endsection

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;">
        <label for="dest-search" class="sr-only">Search destinations</label>
        <input type="text" id="dest-search" name="search" value="{{ request('search') }}"
               placeholder="Name or location" class="adm-form-control" style="width:240px;">
        <button type="submit" class="adm-btn adm-btn-primary">Search</button>
        @if(request()->filled('search'))
            <a href="{{ route('admin.destinasi.index') }}" class="adm-btn adm-btn-outline">Reset</a>
        @endif
    </form>
</div>

<div class="adm-card" style="overflow:auto;">
    <table class="adm-table">
        <thead>
            <tr>
                <th>Destination</th>
                <th>Type</th>
                <th>Price</th>
                <th>Bookings</th>
                <th>Reviews</th>
                <th>Status</th>
                <th>Order</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($destinasi as $item)
                <tr>
                    <td>
                        <strong>{{ $item->nama_destinasi }}</strong><br>
                        <small style="color:var(--adm-text-muted);">{{ $item->lokasi ?? '-' }}</small>
                    </td>
                    <td>{{ $item->jenis_wisata_alam ?? '-' }}</td>
                    <td>Rp {{ number_format((float) $item->harga_tiket, 0, ',', '.') }}</td>
                    <td>{{ $item->pemesanan_count }}</td>
                    <td>{{ $item->ulasan_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.destinasi.toggle', $item) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="adm-btn adm-btn-sm"
                                    style="border:none;background:{{ $item->is_aktif ? '#d1fae5' : '#fee2e2' }};color:{{ $item->is_aktif ? '#065f46' : '#991b1b' }};">
                                {{ $item->is_aktif ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    </td>
                    <td>{{ $item->urutan }}</td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="{{ route('admin.destinasi.edit', $item) }}" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                            <form method="POST" action="{{ route('admin.destinasi.destroy', $item) }}"
                                  onsubmit="return confirm('Delete this destination?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:40px;color:var(--adm-text-muted);">
                        No destinations found.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:16px;">{{ $destinasi->links() }}</div>
@endsection
