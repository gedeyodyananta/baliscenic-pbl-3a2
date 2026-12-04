 @extends('layouts.admin')

@section('title', 'Destinations')
@section('page_title', 'Destinations')

@section('top_actions')
    <a href="{{ route('admin.destinations.create') }}" class="adm-btn adm-btn-gold adm-btn-sm">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Destination
    </a>
@endsection

@section('styles')
<style>
.d2-toolbar { display:flex; align-items:center; gap:12px; margin-bottom:20px; flex-wrap:wrap; }
.d2-search-input { min-width:240px; max-width:300px; padding:8px 12px; border-radius:9px; border:1.5px solid #e0e7dc; background:#fff; font-size:13px; color:#374151; outline:none; }
.d2-search-input:focus { border-color:var(--adm-accent); box-shadow:0 0 0 3px rgba(197,168,90,.12); }
.d2-panel { background:#fff; border-radius:16px; border:1.5px solid #e8ede6; overflow:hidden; }
.d2-table-wrap { overflow-x:auto; }
.d2-table { width:100%; border-collapse:collapse; }
.d2-table th { background:#f8faf7; padding:12px 16px; text-align:left; font-size:11px; font-weight:700; color:#9aab96; letter-spacing:.07em; text-transform:uppercase; border-bottom:1.5px solid #e8ede6; white-space:nowrap; }
.d2-table td { padding:14px 16px; border-bottom:1.5px solid #f3f4f6; vertical-align:middle; }
.d2-table tr:last-child td { border-bottom:none; }
.d2-table tr:hover td { background:#fafcf9; }
.d2-thumb { width:56px; height:56px; border-radius:10px; object-fit:cover; border:1.5px solid #e8ede6; display:block; }
.d2-thumb-placeholder { width:56px; height:56px; border-radius:10px; background:#f0f2ee; border:1.5px solid #e8ede6; display:flex; align-items:center; justify-content:center; color:#9aab96; font-size:18px; }
.d2-dest-name { font-size:14px; font-weight:700; color:#123C24; margin-bottom:2px; }
.d2-loc-zone { font-size:12px; color:#6b7c72; }
.d2-pin { color:#d4a853; margin-right:4px; }
.d2-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:600; background:#f3f4f6; color:#374151; }
.d2-status { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:20px; font-size:11px; font-weight:600; border:none; }
.d2-status-toggle { cursor:pointer; transition:background-color .15s ease,color .15s ease,transform .15s ease; }
.d2-status-toggle.d2-status-active:hover { background:#166534; color:#fff; }
.d2-status-toggle.d2-status-draft:hover { background:#991b1b; color:#fff; }
.d2-status-toggle:active { transform:translateY(1px); }
.d2-status-toggle:focus-visible { outline:3px solid var(--adm-primary); outline-offset:3px; }
.d2-status::before { content:''; width:6px; height:6px; border-radius:50%; background:currentColor; flex-shrink:0; }
.d2-status-active { background:#dcfce7; color:#15803d; }
.d2-status-draft { background:#fee2e2; color:#991b1b; }
.d2-act-edit { display:inline-flex; align-items:center; gap:5px; padding:5px 12px; border-radius:6px; border:1.5px solid #d1fae5; color:#065f46; background:#f0fdf4; font-size:12px; font-weight:500; cursor:pointer; text-decoration:none; }
.d2-act-edit:hover { background:#065f46; color:#fff; }
.d2-act-del { display:inline-flex; align-items:center; gap:5px; padding:5px 10px; border-radius:6px; border:1.5px solid #fecaca; color:#dc2626; background:#fff5f5; font-size:12px; font-weight:500; cursor:pointer; }
.d2-act-del:hover { background:#dc2626; color:#fff; }
.d2-table-footer { display:flex; align-items:center; justify-content:space-between; padding:14px 20px; border-top:1.5px solid #e8ede6; background:#f8faf7; flex-wrap:wrap; gap:10px; }
</style>
@endsection

@section('content')
<div class="d2-toolbar">
    <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <label for="dest-search" class="sr-only">Search destinations</label>
        <input type="text" id="dest-search" name="search" value="{{ request('search') }}"
               placeholder="Search name or location..." class="d2-search-input">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
            <i class="fa-solid fa-magnifying-glass"></i> Search
        </button>
        @if(request()->filled('search'))
            <a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">Reset</a>
        @endif
    </form>
</div>

<div class="d2-panel">
    <div class="d2-table-wrap">
        <table class="d2-table">
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Destination</th>
                    <th>Type</th>
                    <th>Ticket Price</th>
                    <th>Bookings</th>
                    <th>Reviews</th>
                    <th>Status</th>
                    <th>Availability</th>
                    <th>Order</th>
                    <th>Actions</th>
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
                            <span class="d2-badge">{{ $item->category ?? '-' }}</span>
                        </td>
                        <td><strong>Rp {{ number_format((float) $item->ticket_price, 0, ',', '.') }}</strong></td>
                        <td>{{ $item->bookings_count }}</td>
                        <td>{{ $item->reviews_count }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.destinations.toggle', $item) }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="d2-status d2-status-toggle {{ $item->is_active ? 'd2-status-active' : 'd2-status-draft' }}"
                                        aria-label="{{ $item->is_active ? 'Deactivate' : 'Activate' }} {{ $item->name }}">
                                    {{ $item->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            <span class="d2-status {{ $item->isAvailable() ? 'd2-status-active' : 'd2-status-draft' }}">
                                {{ $item->isAvailable() ? __('app.availability_available') : __('app.availability_temporarily_closed') }}
                            </span>
                        </td>
                        <td>{{ $item->sort_order }}</td>
                        <td>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <a href="{{ route('admin.destinations.edit', $item) }}" class="d2-act-edit">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('admin.destinations.destroy', $item) }}"
                                      onsubmit="admConfirmSubmit(event, 'Delete this destination ticket?', 'Delete')" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="d2-act-del">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align:center;padding:40px;color:var(--adm-text-muted);">
                            No destinations found.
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
