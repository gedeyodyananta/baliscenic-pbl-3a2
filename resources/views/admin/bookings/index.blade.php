@extends('layouts.admin')
@section('title', 'Pemesanan')
@section('page_title', 'Kelola Pemesanan')

@section('top_actions')
    <a href="{{ route('admin.bookings.export', request()->only(['search', 'status', 'recent'])) }}" class="adm-btn adm-btn-outline adm-btn-sm">
        <i class="fa-solid fa-download" aria-hidden="true"></i> Ekspor CSV
    </a>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Kelola pemesanan pelanggan, status pembayaran Midtrans, dan tiket wisata.</p>
    </div>
</div>

<div class="bk-layout">
    <div class="bk-table-panel">
        <form method="GET" class="bk-filter-bar" id="bkFilterForm">
            @if(request()->boolean('recent'))
                <input type="hidden" name="recent" value="1">
                <span>Pemesanan 7 hari terakhir</span>
            @endif
            <div class="bk-search-wrap">
                <i class="fa-solid fa-magnifying-glass bk-search-icon"></i>
                <input type="text" name="search" class="bk-search-input"
                       placeholder="Cari kode pemesanan, nama pelanggan, atau email..."
                       aria-label="Cari pemesanan"
                       value="{{ request('search') }}">
            </div>

            <div class="bk-filter-select-wrap">
                <i class="fa-solid fa-filter" style="color:var(--adm-muted);font-size:12px;"></i>
                <select name="status" class="bk-filter-select" aria-label="Filter pemesanan berdasarkan status" onchange="this.form.requestSubmit()">
                    <option value="">Semua status</option>
                    <option value="payment_reconciliation" @selected(request('status') === 'payment_reconciliation')>
                        {{ __('app.booking_payment_reconciliation.label') }}
                    </option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ \App\Models\Booking::statusLabel($s) }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="bk-filter-btn" aria-label="Cari pemesanan">Cari</button>
            @if(request()->hasAny(['search','status','recent']))
                <a href="{{ route('admin.bookings.index') }}" class="bk-filter-btn bk-filter-btn--clear" title="Hapus filter" aria-label="Hapus filter pemesanan">
                    Hapus filter
                </a>
            @endif
        </form>

        <div class="bk-table-wrap adm-priority-list">
            <table class="bk-table bk-table--bookings" role="table">
                <thead>
                    <tr>
                        <th>Kode pemesanan</th>
                        <th>Pelanggan</th>
                        <th>Tanggal kunjungan</th>
                        <th>Jumlah tiket</th>
                        <th>Total pembayaran</th>
                        <th>Status</th>
                        <th>Tanggal dibuat</th>
                        <th>Tindakan</th>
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
                        <td><span class="adm-compact-label">Tanggal kunjungan</span>{{ $booking->visit_date->locale('id')->translatedFormat('d M Y') }}</td>
                        <td>{{ $booking->ticket_quantity }}</td>
                        <td><span class="adm-compact-label">Total pembayaran</span><strong>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong></td>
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
                                <div style="font-size:11px;font-weight:600;color:#065f46;margin-top:4px;">Dana dikembalikan</div>
                            @endif
                        </td>
                        <td>{{ $booking->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y') }}</td>
                        <td>
                            <a href="{{ route('admin.bookings.show', $booking->id) }}" class="adm-btn adm-btn-sm adm-btn-outline" aria-label="Lihat detail {{ $booking->booking_code }}">Lihat detail</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:40px;color:var(--adm-text-muted);">Tidak ada pemesanan yang ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bookings->hasPages())
            <div class="adm-pagination-wrap">
                @include('admin.partials.pagination', ['paginator' => $bookings])
            </div>
        @endif
    </div>
</div>
@endsection
