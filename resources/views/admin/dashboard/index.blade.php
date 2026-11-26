@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard & Rekap')

@section('content')

{{-- ── Header ─────────────────────────────────────────────────────────── --}}
<div class="dash-header-section">
    <p class="dash-eyebrow">Ringkasan Eksekutif &amp; Metrik Operasional</p>
    <p class="dash-subtitle">Pantau booking, pembayaran, ulasan, dan prioritas operasional dalam satu tampilan.</p>
    <div class="dash-filter-row">
        <span class="dash-filter-badge">
            <i class="fa-regular fa-calendar"></i>
            {{ $currentMonth }}
        </span>
        <span class="dash-filter-badge">Semua Destinasi</span>
        <span class="dash-filter-badge">Semua Status</span>
        <button class="dash-btn-export" disabled>
            <i class="fa-solid fa-download"></i> Ekspor Rekap
        </button>
    </div>
</div>

{{-- ── Status Pills ────────────────────────────────────────────────────── --}}
<div class="dash-pills-row">
    <span class="dash-pill dash-pill--yellow">
        <span class="dash-dot-yellow"></span>
        Menunggu Konfirmasi
        <span class="dash-pill-count">{{ $statusCounts['pending'] ?? 0 }}</span>
    </span>
    <span class="dash-pill dash-pill--yellow">
        <span class="dash-dot-yellow"></span>
        Menunggu Pembayaran
        <span class="dash-pill-count">{{ $paymentStatusCounts['unpaid'] ?? 0 }}</span>
        <small style="font-size:10px;opacity:.7;">24j SLA</small>
    </span>
    <span class="dash-pill dash-pill--orange">
        <span class="dash-dot-orange"></span>
        Verifikasi Pembayaran
        <span class="dash-pill-count">{{ $paymentStatusCounts['pending_verification'] ?? 0 }}</span>
        <small style="font-size:10px;opacity:.7;">Tinjau</small>
    </span>
    <span class="dash-pill dash-pill--blue">
        <span class="dash-dot-blue"></span>
        Dikonfirmasi
        <span class="dash-pill-count">{{ $statusCounts['confirmed'] ?? 0 }}</span>
        <small style="font-size:10px;opacity:.7;">Aktif</small>
    </span>
    <span class="dash-pill dash-pill--blue">
        <span class="dash-dot-blue"></span>
        Dibayar
        <span class="dash-pill-count">{{ $paymentStatusCounts['paid'] ?? 0 }}</span>
        <small style="font-size:10px;opacity:.7;">Lunas</small>
    </span>
    <span class="dash-pill dash-pill--green">
        <span class="dash-dot-green"></span>
        Selesai
        <span class="dash-pill-count">{{ $statusCounts['completed'] ?? 0 }}</span>
        <small style="font-size:10px;opacity:.7;">Tercatat</small>
    </span>
    <span class="dash-pill dash-pill--red">
        <span class="dash-dot-red"></span>
        Ditolak
        <span class="dash-pill-count">{{ $statusCounts['declined'] ?? 0 }}</span>
        <small style="font-size:10px;opacity:.7;">Ditolak</small>
    </span>
    <span class="dash-pill dash-pill--red">
        <span class="dash-dot-red"></span>
        Dibatalkan
        <span class="dash-pill-count">{{ $statusCounts['cancelled'] ?? 0 }}</span>
        <small style="font-size:10px;opacity:.7;">Cabut</small>
    </span>
</div>

{{-- ── Metrics Row ─────────────────────────────────────────────────────── --}}
@php
    $revenueChange = $revenuePrevMonth > 0
        ? round((($revenueThisMonth - $revenuePrevMonth) / $revenuePrevMonth) * 100, 1)
        : null;
    $actionTotal = ($actionBacklog['confirm'] ?? 0)
                 + ($actionBacklog['verify'] ?? 0)
                 + ($actionBacklog['moderate'] ?? 0);
@endphp
<div class="dash-metrics-row">
    {{-- Card 1: Tickets --}}
    <div class="dash-metric">
        <i class="fa-solid fa-ticket dash-metric-icon"></i>
        <div class="dash-metric-label">Tiket Terjual Bulan Ini</div>
        <div class="dash-metric-value">{{ number_format($ticketsThisMonth) }}</div>
        <div class="dash-metric-sub">Tiket terkonfirmasi &amp; selesai</div>
    </div>

    {{-- Card 2: Revenue --}}
    <div class="dash-metric">
        <i class="fa-solid fa-coins dash-metric-icon"></i>
        <div class="dash-metric-label">Pendapatan Konservasi</div>
        <div class="dash-metric-value" style="font-size:20px;">
            IDR {{ number_format($revenueThisMonth) }}
        </div>
        @if($revenueChange !== null)
            <div class="dash-metric-sub">
                @if($revenueChange >= 0)
                    <span style="color:#16a34a;">▲ {{ $revenueChange }}%</span>
                @else
                    <span style="color:#dc2626;">▼ {{ abs($revenueChange) }}%</span>
                @endif
                vs bulan lalu
            </div>
        @else
            <div class="dash-metric-sub">Pembayaran lunas bulan ini</div>
        @endif
    </div>

    {{-- Card 3: Action backlog --}}
    <div class="dash-metric">
        <i class="fa-solid fa-triangle-exclamation dash-metric-icon" style="color:#ea580c;"></i>
        <div class="dash-metric-label">Antrian Tindakan</div>
        <div class="dash-metric-value" style="color:#ea580c;">{{ $actionTotal }}</div>
        <div class="dash-metric-sub">Item perlu perhatian</div>
        <ul class="dash-metric-backlog-list">
            <li><span class="dash-backlog-dot dash-backlog-dot--yellow"></span>{{ $actionBacklog['confirm'] ?? 0 }} konfirmasi tertunda</li>
            <li><span class="dash-backlog-dot dash-backlog-dot--orange"></span>{{ $actionBacklog['verify'] ?? 0 }} pembayaran perlu diverifikasi</li>
            <li><span class="dash-backlog-dot dash-backlog-dot--gold"></span>{{ $actionBacklog['moderate'] ?? 0 }} ulasan menunggu moderasi</li>
        </ul>
    </div>
</div>

{{-- ── Charts Row ──────────────────────────────────────────────────────── --}}
<div class="dash-charts-row">
    {{-- Left: Destination Revenue --}}
    <div class="dash-chart-card">
        <p class="dash-chart-title"><i class="fa-solid fa-chart-bar" style="color:var(--adm-accent);margin-right:6px;"></i>Pendapatan per Destinasi</p>
        <div class="dash-chart-wrap">
            <canvas id="destinationChart"></canvas>
        </div>
    </div>

    {{-- Right: Weekly Revenue Trend --}}
    <div class="dash-chart-card">
        <p class="dash-chart-title"><i class="fa-solid fa-chart-line" style="color:var(--adm-accent);margin-right:6px;"></i>Tren Pendapatan &amp; Volume</p>
        <div class="dash-chart-wrap">
            <canvas id="velocityChart"></canvas>
        </div>
    </div>
</div>

{{-- ── Bottom Row: Attention + Reviews ─────────────────────────────────── --}}
<div class="dash-bottom-row">

    {{-- Needs Attention --}}
    <div class="dash-section-card">
        <div class="dash-section-head">
            <h3><i class="fa-solid fa-bell" style="color:#ea580c;margin-right:6px;"></i>Perlu Perhatian
                <span style="margin-left:8px;background:#fee2e2;color:#991b1b;border-radius:12px;padding:2px 8px;font-size:11px;font-weight:700;">
                    {{ $urgentBookings->count() }}
                </span>
            </h3>
            <a href="{{ route('admin.bookings.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">Lihat Semua</a>
        </div>
        @if($urgentBookings->isEmpty())
            <div class="dash-empty">
                <i class="fa-solid fa-check-circle" style="font-size:24px;color:#16a34a;margin-bottom:8px;display:block;"></i>
                Tidak ada item mendesak saat ini.
            </div>
        @else
        <div style="overflow-x:auto;">
            <table class="dash-attn-table">
                <thead>
                    <tr>
                        <th>Referensi &amp; Tamu</th>
                        <th>Kategori</th>
                        <th>Destinasi</th>
                        <th>Batas Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($urgentBookings as $b)
                    @php
                        $isUrgent = $b->travel_date && \Carbon\Carbon::parse($b->travel_date)->diffInHours(now(), false) >= -48 && \Carbon\Carbon::parse($b->travel_date)->isFuture();
                        $isVerify = $b->payment_status === 'verifying';
                        $tagClass = $isUrgent ? 'dash-alert-tag--48h' : ($isVerify ? 'dash-alert-tag--verify' : 'dash-alert-tag--pend');
                        $tagLabel = $isUrgent ? '48j' : ($isVerify ? 'Verifikasi' : 'Konfirmasi');
                        $tourName = $b->tour?->title ?? $b->dayTour?->title ?? 'Custom';
                    @endphp
                    <tr>
                        <td>
                            <span class="dash-attn-ref">#{{ str_pad($b->id, 4, '0', STR_PAD_LEFT) }}</span>
                            <span class="dash-attn-email">{{ $b->customer_name }}</span>
                        </td>
                        <td>
                            <span class="dash-alert-tag {{ $tagClass }}">{{ $tagLabel }}</span>
                        </td>
                        <td>{{ Str::limit($tourName, 28) }}</td>
                        <td>
                            @if($b->travel_date)
                                {{ \Carbon\Carbon::parse($b->travel_date)->format('d M Y') }}
                            @else
                                <span style="color:var(--adm-muted);">—</span>
                            @endif
                        </td>
                        <td>
                            @if($b->status === 'pending' && !$isVerify)
                                <a href="{{ route('admin.bookings.show', $b) }}" class="dash-btn-confirm">
                                    <i class="fa-solid fa-check"></i> Konfirmasi
                                </a>
                            @elseif($isVerify)
                                <a href="{{ route('admin.bookings.show', $b) }}" class="dash-btn-verify">
                                    <i class="fa-solid fa-eye"></i> Verifikasi
                                </a>
                            @else
                                <a href="{{ route('admin.bookings.show', $b) }}" class="dash-btn-secondary">
                                    <i class="fa-solid fa-arrow-right"></i> Tinjau
                                </a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    {{-- Latest Reviews --}}
    <div class="dash-section-card" style="display:flex;flex-direction:column;">
        <div class="dash-section-head">
            <h3><i class="fa-solid fa-star" style="color:var(--adm-accent);margin-right:6px;"></i>Ulasan Terbaru</h3>
            <a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">Moderasi Semua</a>
        </div>

        @if($pendingReviews->isEmpty())
            <div class="dash-empty">
                <i class="fa-solid fa-star-half-stroke" style="font-size:24px;color:var(--adm-accent);margin-bottom:8px;display:block;"></i>
                Tidak ada ulasan menunggu moderasi.
            </div>
        @else
        <div class="dash-reviews-list" style="flex:1;overflow-y:auto;">
            @foreach($pendingReviews as $review)
            <div class="dash-review-item">
                <div class="dash-review-meta">
                    <span class="dash-review-name">{{ $review->customer_name ?? ($review->user?->name ?? 'Tamu') }}</span>
                    <span class="dash-review-stars">
                        @for($s = 1; $s <= 5; $s++)
                            {{ $s <= ($review->rating ?? 0) ? '★' : '☆' }}
                        @endfor
                    </span>
                </div>
                <p class="dash-review-excerpt">{{ Str::limit($review->content ?? '', 120) }}</p>
                <div class="dash-review-actions">
                    <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit" class="dash-btn-confirm">
                            <i class="fa-solid fa-check"></i> Setujui
                        </button>
                    </form>
                    <a href="{{ route('admin.reviews.edit', $review) }}" class="dash-btn-secondary">
                        <i class="fa-solid fa-pen"></i> Edit
                    </a>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <div class="dash-avg-rating">
            <i class="fa-solid fa-star" style="color:var(--adm-accent);"></i>
            Rata-rata: <strong>{{ $avgRating }}</strong> / 5.0
            <span style="font-size:11px;">(semua ulasan disetujui)</span>
        </div>
    </div>

</div>

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    // Destination Revenue — horizontal bar
    var destCtx = document.getElementById('destinationChart');
    if (destCtx) {
        new Chart(destCtx, {
            type: 'bar',
            data: {
                labels: @json($destLabels),
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: @json($destRevenue),
                    backgroundColor: 'rgba(18,60,36,0.72)',
                    borderRadius: 6,
                    borderSkipped: false
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#123C24',
                        titleFont: { family: 'Inter', weight: '600' },
                        bodyFont: { family: 'Inter' },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#edf1ea' },
                        ticks: {
                            color: '#7a887f',
                            font: { family: 'Inter', size: 11 },
                            callback: function(v) {
                                return 'Rp ' + (v / 1000000).toFixed(0) + 'jt';
                            }
                        }
                    },
                    y: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: { color: '#7a887f', font: { family: 'Inter', size: 11 } }
                    }
                }
            }
        });
    }

    // Weekly Revenue + Volume — dual-axis line
    var velocityCtx = document.getElementById('velocityChart');
    if (velocityCtx) {
        new Chart(velocityCtx, {
            type: 'line',
            data: {
                labels: @json($weeklyLabels),
                datasets: [
                    {
                        label: 'Pendapatan (Rp)',
                        data: @json($weeklyRevenue),
                        yAxisID: 'yRev',
                        borderColor: '#123C24',
                        backgroundColor: 'rgba(18,60,36,0.1)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#123C24'
                    },
                    {
                        label: 'Pemesanan',
                        data: @json($weeklyVolume),
                        yAxisID: 'yVol',
                        borderColor: '#C5A85A',
                        backgroundColor: 'transparent',
                        tension: 0.3,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#C5A85A'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            boxHeight: 8,
                            color: '#68766d',
                            font: { family: 'Inter', size: 11 }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#123C24',
                        titleFont: { family: 'Inter', weight: '600' },
                        bodyFont: { family: 'Inter' },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    yRev: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#edf1ea' },
                        ticks: {
                            color: '#7a887f',
                            font: { family: 'Inter', size: 11 },
                            callback: function(v) {
                                return 'Rp ' + (v / 1000000).toFixed(0) + 'jt';
                            }
                        }
                    },
                    yVol: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        border: { display: false },
                        grid: { drawOnChartArea: false },
                        ticks: { color: '#7a887f', font: { family: 'Inter', size: 11 } }
                    }
                }
            }
        });
    }
})();
</script>
@endsection
