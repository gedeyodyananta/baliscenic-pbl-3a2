@extends('layouts.admin')
@section('title', 'Pemesanan')
@section('page_title', 'Kelola Pemesanan')

@section('top_actions')
    <a href="{{ route('admin.bookings.export', request()->only(['search', 'status', 'recent'])) }}" class="adm-btn adm-btn-outline adm-btn-sm">
        <i data-lucide="download" aria-hidden="true"></i> Ekspor CSV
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
                <i data-lucide="search" class="bk-search-icon"></i>
                <input type="text" name="search" class="bk-search-input"
                       placeholder="Cari kode pemesanan, nama pelanggan, atau email..."
                       aria-label="Cari pemesanan"
                       value="{{ request('search') }}">
            </div>

            <div class="bk-filter-select-wrap">
                <i data-lucide="filter" style="color:var(--adm-muted);font-size:12px;"></i>
                <select name="status" class="bk-filter-select" aria-label="Filter pemesanan berdasarkan status">
                    <option value="">Semua status</option>
                    <option value="payment_reconciliation" @selected(request('status') === 'payment_reconciliation')>
                        Perlu Rekonsiliasi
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
                        <th scope="col" class="bk-quantity">Jumlah tiket</th>
                        <th>Total pembayaran</th>
                        <th>Status</th>
                        <th>Tanggal dibuat</th>
                        <th scope="col" class="bk-row-action">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                    @php
                        $status = $booking->status;
                        $statusTone = $booking->needs_reconciliation ? 'pending' : match ($status) {
                            \App\Models\Booking::STATUS_AWAITING_PAYMENT => 'pending',
                            \App\Models\Booking::STATUS_AWAITING_VERIFICATION => 'new',
                            \App\Models\Booking::STATUS_PAID, \App\Models\Booking::STATUS_COMPLETED => 'approved',
                            \App\Models\Booking::STATUS_CANCELLED => 'cancelled',
                            default => 'neutral',
                        };
                    @endphp
                    <tr class="bk-row">
                        <td><span class="bk-code">{{ $booking->booking_code }}</span></td>
                        <td>
                            <div class="bk-visitor-name">{{ $booking->customer_name }}</div>
                            <div class="bk-visitor-email">{{ $booking->email }}</div>
                        </td>
                        <td><span class="adm-compact-label">Tanggal kunjungan</span>{{ $booking->visit_date->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="bk-quantity"><span class="adm-compact-label">Jumlah tiket</span>{{ $booking->ticket_quantity }}</td>
                        <td><span class="adm-compact-label">Total pembayaran</span><strong>Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong></td>
                        <td>
                            <span class="adm-badge adm-badge-{{ $statusTone }}">
                                {{ $booking->needs_reconciliation ? 'Perlu Rekonsiliasi' : \App\Models\Booking::statusLabel($status) }}
                            </span>
                            @if($booking->status === \App\Models\Booking::STATUS_CANCELLED && $booking->refund_issued)
                                <div style="font-size:11px;font-weight:600;color:#065f46;margin-top:4px;">Dana dikembalikan</div>
                            @endif
                        </td>
                        <td>{{ $booking->created_at->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y') }}</td>
                        <td class="bk-row-action">
                            <a href="{{ route('admin.bookings.show', $booking->id) }}" class="adm-btn adm-btn-sm adm-btn-outline" aria-label="{{ $booking->needs_reconciliation ? 'Tinjau pembayaran' : 'Lihat detail' }} {{ $booking->booking_code }}">{{ $booking->needs_reconciliation ? 'Tinjau pembayaran' : 'Lihat detail' }}</a>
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
