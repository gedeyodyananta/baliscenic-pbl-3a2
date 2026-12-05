@extends('layouts.admin')
@section('title', 'Bookings')
@section('page_title', 'Bookings Management')

@section('top_actions')
    <a href="{{ route('admin.bookings.export', request()->only(['search', 'status'])) }}" class="adm-btn adm-btn-outline adm-btn-sm">
        <i class="fa-solid fa-download"></i> Export CSV
    </a>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Review incoming reservations, Midtrans payment statuses, and visitor ticket passes.</p>
    </div>
</div>

<div class="bk-layout">
    <div class="bk-table-panel">
        <form method="GET" class="bk-filter-bar" id="bkFilterForm">
            <div class="bk-search-wrap">
                <i class="fa-solid fa-magnifying-glass bk-search-icon"></i>
                <input type="text" name="search" class="bk-search-input"
                       placeholder="Search booking code, visitor name, or email..."
                       aria-label="Search bookings"
                       value="{{ request('search') }}">
            </div>

            <div class="bk-filter-select-wrap">
                <i class="fa-solid fa-filter" style="color:var(--adm-muted);font-size:12px;"></i>
                <select name="status" class="bk-filter-select" aria-label="Filter bookings by status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="payment_reconciliation" @selected(request('status') === 'payment_reconciliation')>
                        {{ __('app.booking_payment_reconciliation.label') }}
                    </option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ \App\Models\Booking::statusLabel($s) }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="bk-filter-btn" title="Search" aria-label="Apply booking filters">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
            @if(request()->hasAny(['search','status']))
                <a href="{{ route('admin.bookings.index') }}" class="bk-filter-btn bk-filter-btn--clear" title="Clear filters" aria-label="Clear booking filters">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            @endif
        </form>

        <div class="bk-table-wrap">
            <table class="bk-table bk-table--bookings">
                <thead>
                    <tr>
                        <th>Booking Code</th>
                        <th>Visitor</th>
                        <th>Visit Date</th>
                        <th>Tickets</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                    <tr class="bk-row">
                        <td>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span class="bk-dot" style="background:{{ \App\Models\Booking::statusColor($booking->status) }};"></span>
                                <span class="bk-code">{{ $booking->booking_code }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="bk-visitor-name">{{ $booking->customer_name }}</div>
                            <div class="bk-visitor-email">{{ $booking->email }}</div>
                        </td>
                        <td>{{ $booking->visit_date->format('d M Y') }}</td>
                        <td>{{ $booking->ticket_quantity }}</td>
                        <td><strong>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong></td>
                        <td>
                            <span class="adm-status-badge" style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                                background:{{ \App\Models\Booking::statusBg($booking->status) }};
                                color:{{ \App\Models\Booking::statusColor($booking->status) }};">
                                {{ \App\Models\Booking::statusLabel($booking->status) }}
                            </span>
                            @if($booking->needs_reconciliation)
                                <div>{{ __('app.booking_payment_reconciliation.label') }}</div>
                            @endif
                            @if($booking->status === \App\Models\Booking::STATUS_CANCELLED && $booking->refund_issued)
                                <div style="font-size:11px;font-weight:600;color:#065f46;margin-top:4px;">Refunded</div>
                            @endif
                        </td>
                        <td>{{ $booking->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->format('d M Y') }}</td>
                        <td>
                            <a href="{{ route('admin.bookings.show', $booking->id) }}" class="adm-btn adm-btn-sm adm-btn-outline">Detail</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:40px;color:var(--adm-text-muted);">No bookings found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bookings->hasPages())
            <div class="adm-pagination-wrap">
                {{-- Previous --}}
                @if($bookings->onFirstPage())
                    <span class="adm-page-btn adm-page-btn--disabled">&laquo; Prev</span>
                @else
                    <a href="{{ $bookings->previousPageUrl() }}" class="adm-page-btn">&laquo; Prev</a>
                @endif

                {{-- Page numbers --}}
                @foreach($bookings->getUrlRange(max(1, $bookings->currentPage()-2), min($bookings->lastPage(), $bookings->currentPage()+2)) as $page => $url)
                    @if($page == $bookings->currentPage())
                        <span class="adm-page-btn adm-page-btn--active">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="adm-page-btn">{{ $page }}</a>
                    @endif
                @endforeach

                {{-- Next --}}
                @if($bookings->hasMorePages())
                    <a href="{{ $bookings->nextPageUrl() }}" class="adm-page-btn">Next &raquo;</a>
                @else
                    <span class="adm-page-btn adm-page-btn--disabled">Next &raquo;</span>
                @endif

                <span class="adm-page-info">
                    {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }} of {{ $bookings->total() }}
                </span>
            </div>
        @endif
    </div>
</div>
@endsection
