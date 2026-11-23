@extends('layouts.admin')
@section('title', 'Bookings Management — Bali SCENIC')
@section('page_title', 'Bookings Management')

@section('top_actions')
    <a href="{{ route('admin.bookings.export') }}" class="adm-btn adm-btn-outline adm-btn-sm">
        <i class="fa-solid fa-download"></i> Export CSV
    </a>
@endsection

@section('content')

{{-- ── Page header ─────────────────────────────────────────────────────── --}}
<div class="bk-page-header">
    <div>
        <h2 class="bk-page-title">Bookings Management</h2>
        <p class="bk-page-desc">Review incoming reservations, verify ticket requests, and manage guest passes across Bali SCENIC destinations.</p>
    </div>
    <div class="bk-stats-row">
        <div class="bk-stat">
            <div class="bk-stat-value">{{ number_format($totalBookings) }}</div>
            <div class="bk-stat-label">Total Bookings</div>
        </div>
        <div class="bk-stat bk-stat--warning">
            <div class="bk-stat-value">{{ $awaitingReview }}</div>
            <div class="bk-stat-label">Awaiting Review</div>
        </div>
        <div class="bk-stat bk-stat--danger">
            <div class="bk-stat-value">{{ $escrowRefund }}</div>
            <div class="bk-stat-label">Escrow / Refund</div>
        </div>
    </div>
</div>

{{-- ── Main layout: table + dossier ───────────────────────────────────── --}}
<div class="bk-layout {{ $selected ? 'bk-layout--split' : '' }}" id="bkLayout">

    {{-- ── Left: table panel ───────────────────────────────────────────── --}}
    <div class="bk-table-panel">

        {{-- Tabs --}}
        <div class="bk-tabs">
            @php
                $tabs = [
                    'all'                   => 'All',
                    'awaiting_confirmation' => 'Awaiting Confirmation',
                    'awaiting_payment'      => 'Awaiting Payment',
                    'verifying'             => 'Verifying',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['tab' => $key, 'page' => 1]) }}"
                   class="bk-tab {{ $tab === $key ? 'bk-tab--active' : '' }}">
                    {{ $label }}
                    @if(isset($tabCounts[$key]) && $tabCounts[$key] > 0)
                        <span class="bk-tab-count">{{ $tabCounts[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Search + filters --}}
        <form method="GET" class="bk-filter-bar" id="bkFilterForm">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if($selected)<input type="hidden" name="booking" value="{{ $selected->id }}">@endif

            <div class="bk-search-wrap">
                <i class="fa-solid fa-magnifying-glass bk-search-icon"></i>
                <input type="text" name="search" class="bk-search-input"
                       placeholder="Search booking reference, visitor name, or sanctuary..."
                       value="{{ request('search') }}">
            </div>

            <div class="bk-filter-select-wrap">
                <i class="fa-solid fa-location-dot" style="color:var(--adm-muted);font-size:12px;"></i>
                <select name="destination" class="bk-filter-select" onchange="this.form.submit()">
                    <option value="">Semua Destinasi</option>
                    @foreach($destinations as $dest)
                        <option value="{{ $dest }}" {{ request('destination') === $dest ? 'selected' : '' }}>{{ $dest }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bk-filter-select-wrap">
                <i class="fa-regular fa-calendar" style="color:var(--adm-muted);font-size:12px;"></i>
                <input type="date" name="date" class="bk-filter-select"
                       value="{{ request('date') }}" onchange="this.form.submit()">
            </div>

            <button type="submit" class="bk-filter-btn" title="Search">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
            @if(request()->hasAny(['search','destination','date']))
                <a href="{{ route('admin.bookings.index', ['tab' => $tab]) }}" class="bk-filter-btn bk-filter-btn--clear" title="Clear filters">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </form>

        {{-- Table --}}
        <div class="bk-table-wrap">
            <table class="bk-table">
                <thead>
                    <tr>
                        <th>Booking Code</th>
                        <th>Visitor</th>
                        <th>Destination</th>
                        <th>Visit Date</th>
                        <th>Guests</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $b)
                    @php
                        $isSelected = $selected && $selected->id === $b->id;
                        $code       = 'BS-' . $b->created_at->format('Y') . '-' . str_pad($b->id, 4, '0', STR_PAD_LEFT);
                        $tourName   = $b->tour?->title ?? $b->dayTour?->title ?? 'Custom';
                        $price      = $b->tour?->price ?? $b->dayTour?->price ?? 0;
                        $total      = $price * max(1, $b->guests_count);
                        $isUrgent   = $b->status === 'pending' || $b->payment_status === 'verifying';
                        $dotColor   = match($b->status) {
                            'confirmed'  => '#22c55e',
                            'completed'  => '#16a34a',
                            'cancelled','declined' => '#ef4444',
                            'expired'    => '#9ca3af',
                            default      => ($b->payment_status === 'verifying' ? '#f97316' : '#eab308'),
                        };
                    @endphp
                    <tr class="bk-row {{ $isSelected ? 'bk-row--selected' : '' }} {{ $isUrgent ? 'bk-row--urgent' : '' }}"
                        onclick="selectBooking({{ $b->id }})" style="cursor:pointer;">
                        <td>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span class="bk-dot" style="background:{{ $dotColor }};"></span>
                                <span class="bk-code {{ $isUrgent ? 'bk-code--urgent' : '' }}">{{ $code }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="bk-visitor-name">{{ $b->customer_name }}</div>
                            <div class="bk-visitor-email">{{ $b->customer_email }}</div>
                        </td>
                        <td>{{ \Illuminate\Support\Str::limit($tourName, 22) }}</td>
                        <td>
                            @if($b->travel_date)
                                {{ $b->travel_date->format('d') }}<br>
                                <span style="font-size:11px;color:var(--adm-muted);">{{ $b->travel_date->format('M Y') }}</span>
                                @if($b->travel_date->isPast())
                                    <div style="text-decoration:line-through;font-size:10px;color:#ef4444;">{{ $b->travel_date->format('Y') }}</div>
                                @endif
                            @else
                                <span style="color:var(--adm-muted);">Flexible</span>
                            @endif
                        </td>
                        <td>{{ $b->guests_count }} {{ $b->guests_count > 1 ? 'Adults' : 'Adult' }}</td>
                        <td>
                            <div class="{{ $b->payment_status === 'refunded' ? 'bk-amount--refund' : '' }}">
                                IDR<br>
                                <strong>{{ $total > 0 ? number_format($total) : '—' }}</strong>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="adm-empty">
                            <i class="fa-solid fa-calendar-xmark" style="font-size:24px;display:block;margin-bottom:8px;color:var(--adm-muted);"></i>
                            Tidak ada booking ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="bk-pagination-row">
            <span class="bk-showing">
                Showing {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ number_format($bookings->total()) }} reservations
            </span>
            <div class="bk-pagination">
                @if($bookings->onFirstPage())
                    <span class="bk-page-btn bk-page-btn--disabled">‹</span>
                @else
                    <a href="{{ $bookings->previousPageUrl() }}" class="bk-page-btn">‹</a>
                @endif

                @foreach($bookings->getUrlRange(max(1, $bookings->currentPage()-1), min($bookings->lastPage(), $bookings->currentPage()+1)) as $page => $url)
                    <a href="{{ $url }}" class="bk-page-btn {{ $page === $bookings->currentPage() ? 'bk-page-btn--active' : '' }}">{{ $page }}</a>
                @endforeach

                @if($bookings->hasMorePages())
                    <a href="{{ $bookings->nextPageUrl() }}" class="bk-page-btn">›</a>
                @else
                    <span class="bk-page-btn bk-page-btn--disabled">›</span>
                @endif
            </div>
        </div>

        {{-- Gate rules notice --}}
        <div class="bk-gate-notice">
            <i class="fa-solid fa-shield-halved" style="color:var(--adm-muted);flex-shrink:0;"></i>
            <span>
                <strong>Conservation Gate Rules:</strong>
                Gate reservations awaiting clearance are automatically held for a maximum of 4 hours before auto-expiry.
                Refund transfers must be executed manually via authorized treasury banking protocols and documented accordingly in the register.
            </span>
        </div>

    </div>{{-- /table panel --}}

    {{-- ── Right: Booking Dossier ──────────────────────────────────────── --}}
    <div class="bk-dossier" id="bkDossier" style="{{ $selected ? '' : 'display:none;' }}">
        @if($selected)
            @include('admin.bookings._dossier', ['booking' => $selected])
        @endif
    </div>

</div>{{-- /bk-layout --}}

@endsection

@section('scripts')
<script>
function selectBooking(id) {
    // Build URL preserving current filters + selecting booking
    const url = new URL(window.location.href);
    url.searchParams.set('booking', id);
    window.location.href = url.toString();
}

function closeDossier() {
    const url = new URL(window.location.href);
    url.searchParams.delete('booking');
    window.location.href = url.toString();
}
</script>
@endsection
