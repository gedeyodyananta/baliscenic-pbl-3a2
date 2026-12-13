@extends('layouts.admin')
@section('title', 'Dasbor')
@section('page_title', 'Ringkasan Dasbor')

@section('content')

{{-- ── Attention strip: items needing action now ─────────────────────── --}}
@if($awaitingVerification->isNotEmpty() || $pendingReviewCount > 0)
<section class="dash-attention" aria-label="Hal yang perlu ditindaklanjuti">
    <h2 class="dash-attention__heading">Perlu ditindaklanjuti</h2>
    <div class="dash-attention__items">

        @if($awaitingVerification->isNotEmpty())
        <div class="dash-attn-block">
            <div class="dash-attn-block__header">
                <span class="dash-attn-block__label">
                    <i class="fa-solid fa-circle-dollar-to-slot" aria-hidden="true"></i>
                    Verifikasi pembayaran
                </span>
                <span class="dash-attn-block__count">{{ $awaitingVerification->count() }}</span>
            </div>
            <ul class="dash-attn-list" role="list">
                @foreach($awaitingVerification as $b)
                <li class="dash-attn-item">
                    <span class="dash-attn-item__ref">{{ $b->booking_code }}</span>
                    <span class="dash-attn-item__name">{{ $b->customer_name }}</span>
                    <span class="dash-attn-item__dest">{{ Str::limit($b->destination?->name ?? '—', 24) }}</span>
                    <a href="{{ route('admin.bookings.show', $b) }}" class="dash-attn-item__action">
                        Tinjau <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </li>
                @endforeach
            </ul>
        </div>
        @endif

        @if($pendingReviewCount > 0)
        <div class="dash-attn-block">
            <div class="dash-attn-block__header">
                <span class="dash-attn-block__label">
                    <i class="fa-regular fa-star" aria-hidden="true"></i>
                    Ulasan menunggu moderasi
                </span>
                <span class="dash-attn-block__count">{{ $pendingReviewCount }}</span>
            </div>
            <div class="dash-attn-block__body">
                <p class="dash-attn-block__desc">{{ $pendingReviewCount }} ulasan menunggu moderasi.</p>
                <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="dash-attn-cta">
                    Tinjau ulasan <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
        @endif

    </div>
</section>
@endif

{{-- ── Monthly metrics ─────────────────────────────────────────────────── --}}
<section class="dash-metrics-section" aria-label="Metrik bulanan">
    <div class="dash-metrics-header">
        <h2 class="dash-section-title">Ringkasan bulanan</h2>
        <form id="dashboardFilters" method="GET" action="{{ route('admin.dashboard') }}" class="dash-filter-form">
            <div class="dash-filter-month">
                <button id="dashboardMonthPicker" class="dash-month-trigger" type="button" aria-label="Buka pemilih bulan">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                </button>
                <span id="dashboardMonthLabel" class="dash-month-label" aria-hidden="true">{{ $selectedMonthLabel }}</span>
                <input id="dashboardMonth" class="dash-month-input" type="month" name="month" lang="id"
                       value="{{ $selectedMonth }}" aria-label="Bulan" required>
            </div>
            <label class="dash-filter-label-wrap" for="dashboardDestination">
                <span class="sr-only">Destinasi</span>
                <select id="dashboardDestination" class="dash-filter-select" name="destination_id" aria-label="Filter berdasarkan destinasi">
                    <option value="">Semua destinasi</option>
                    @foreach($destinations as $destination)
                        <option value="{{ $destination->id }}" @selected($selectedDestinationId === $destination->id)>
                            {{ $destination->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="dash-filter-label-wrap" for="dashboardStatus">
                <span class="sr-only">Status</span>
                <select id="dashboardStatus" class="dash-filter-select" name="status" aria-label="Filter berdasarkan status pemesanan">
                    <option value="">Semua status</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>
                            {{ \App\Models\Booking::statusLabel($status) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="dash-filter-apply">Terapkan</button>
            <button type="submit" formaction="{{ route('admin.dashboard.export') }}" class="dash-filter-export" aria-label="Ekspor ringkasan sebagai CSV">
                <i class="fa-solid fa-download" aria-hidden="true"></i>
                <span>Ekspor</span>
            </button>
        </form>
    </div>

    <div class="dash-kpis">
        <div class="dash-kpi">
            <span class="dash-kpi__label">Pemesanan</span>
            <span class="dash-kpi__value">{{ number_format($stats['total_bookings']) }}</span>
            <span class="dash-kpi__sub">{{ $selectedMonthLabel }}</span>
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Pendapatan tiket</span>
            <span class="dash-kpi__value dash-kpi__value--mono">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</span>
            @php
                $revenueChange = $revenuePrevMonth > 0
                    ? round((($revenueThisMonth - $revenuePrevMonth) / $revenuePrevMonth) * 100, 1)
                    : null;
            @endphp
            @if($revenueChange !== null)
                <span class="dash-kpi__sub {{ $revenueChange >= 0 ? 'dash-kpi__sub--up' : 'dash-kpi__sub--down' }}">
                    {{ $revenueChange >= 0 ? '▲' : '▼' }} {{ abs($revenueChange) }}% dibanding bulan lalu
                </span>
            @else
                <span class="dash-kpi__sub">Pemesanan dibayar dan selesai</span>
            @endif
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Komisi Bali Scenic</span>
            <span class="dash-kpi__value dash-kpi__value--mono">Rp {{ number_format($stats['website_net_income'], 0, ',', '.') }}</span>
            <span class="dash-kpi__sub">{{ number_format($stats['paid_ticket_count']) }} tiket · Setelah potongan voucher</span>
            <span class="sr-only">Komisi Bali Scenic</span>
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Destinasi aktif</span>
            <span class="dash-kpi__value">{{ $stats['active_destinations'] }}</span>
            <span class="dash-kpi__sub">{{ $stats['total_customers'] }} pelanggan</span>
        </div>
    </div>
</section>

{{-- ── Charts ──────────────────────────────────────────────────────────── --}}
<section class="dash-charts-section" aria-label="Grafik pendapatan">
    <div class="dash-charts-grid">
        <div class="dash-chart-panel">
            <h3 class="dash-chart-title">Pendapatan tiket per destinasi</h3>
            <div class="dash-chart-wrap">
                <canvas id="destinationChart" aria-label="Pendapatan tiket per destinasi" role="img"></canvas>
            </div>
        </div>
        <div class="dash-chart-panel">
            <h3 class="dash-chart-title">Pemesanan dan pendapatan harian (bulan berjalan)</h3>
            <div class="dash-chart-wrap">
                <canvas id="velocityChart" aria-label="Pemesanan dan pendapatan harian bulan berjalan" role="img"></canvas>
            </div>
        </div>
    </div>
</section>

{{-- ── Recent bookings + pending reviews ──────────────────────────────── --}}
<div class="dash-data-row">

    <section class="dash-data-panel" aria-labelledby="dash-recent-bookings-title">
        <div class="dash-data-panel__header">
            <h2 id="dash-recent-bookings-title" class="dash-data-panel__title">
                Pemesanan terbaru
                <span class="dash-data-panel__count" aria-label="{{ $recentBookings->count() }} pemesanan">{{ $recentBookings->count() }}</span>
            </h2>
            <a href="{{ route('admin.bookings.index') }}" class="dash-data-panel__link">Lihat semua</a>
        </div>
        @if($recentBookings->isEmpty())
            <p class="dash-empty-state">Belum ada pemesanan bulan ini.</p>
        @else
        <div class="dash-table-wrap" role="region" aria-labelledby="dash-recent-bookings-title" tabindex="0">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th scope="col">Pemesanan</th>
                        <th scope="col">Destinasi</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Tindakan</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentBookings as $b)
                    <tr>
                        <td>
                            <span class="dash-table__ref">{{ $b->booking_code }}</span>
                            <span class="dash-table__sub">{{ $b->customer_name }}</span>
                        </td>
                        <td>{{ Str::limit($b->destination?->name ?? '—', 26) }}</td>
                        <td>
                            <span class="dash-status-tag"
                                  style="color:{{ \App\Models\Booking::statusColor($b->status) }};background:{{ \App\Models\Booking::statusBg($b->status) }};">
                                {{ \App\Models\Booking::statusLabel($b->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.bookings.show', $b) }}" class="dash-table__action">
                                Lihat <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <section class="dash-data-panel" aria-labelledby="dash-latest-reviews-title">
        <div class="dash-data-panel__header">
            <h2 id="dash-latest-reviews-title" class="dash-data-panel__title">Ulasan terbaru</h2>
                <a href="{{ route('admin.reviews.index') }}" class="dash-data-panel__link">Lihat semua</a>
        </div>
        @if($latestReviews->isEmpty())
            <p class="dash-empty-state">Belum ada ulasan.</p>
        @else
        <div class="dash-reviews">
            @foreach($latestReviews as $review)
            @php $isPending = $review->status === \App\Models\Review::STATUS_PENDING; @endphp
            <div class="dash-review">
                <div class="dash-review__header">
                    <span class="dash-review__name">{{ $review->booking?->user?->name ?? 'Tamu' }}</span>
                    <span class="dash-review__rating" aria-label="{{ $review->rating ?? 0 }} bintang">
                        @for($s = 1; $s <= 5; $s++)
                            <span aria-hidden="true">{{ $s <= ($review->rating ?? 0) ? '★' : '☆' }}</span>
                        @endfor
                    </span>
                    <span class="dash-review__badge {{ $isPending ? 'dash-review__badge--pending' : 'dash-review__badge--approved' }}">
                        {{ $isPending ? 'Menunggu moderasi' : 'Disetujui' }}
                    </span>
                </div>
                <p class="dash-review__dest">{{ $review->destination?->name ?? '—' }}</p>
                <p class="dash-review__excerpt">{{ Str::limit($review->comment ?? '—', 110) }}</p>
                @if($isPending)
                <div class="dash-review__actions">
                    <form action="{{ route('admin.reviews.approve', $review) }}" method="POST">
                        @csrf
                        <button type="submit" class="dash-review__approve">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Setujui
                        </button>
                    </form>
                    <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="dash-review__see-all">
                        Lihat semua yang menunggu
                    </a>
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @endif
    </section>

</div>

@endsection

@section('scripts')
<script type="module" src="{{ asset('js/compact-rupiah.js') }}?v={{ filemtime(public_path('js/compact-rupiah.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var monthFilter = document.getElementById('dashboardMonth');
    var monthLabel = document.getElementById('dashboardMonthLabel');
    var monthPickerTrigger = document.getElementById('dashboardMonthPicker');
    if (monthFilter && monthLabel) {
        monthFilter.addEventListener('change', function () {
            var parts = monthFilter.value.split('-');
            var year = Number(parts[0]);
            var month = Number(parts[1]);
            if (!year || !month) return;
            monthLabel.textContent = new Intl.DateTimeFormat('id-ID', {
                month: 'long',
                year: 'numeric',
                timeZone: 'UTC',
            }).format(new Date(Date.UTC(year, month - 1, 1)));
        });
    }
    if (monthFilter && monthPickerTrigger) {
        monthPickerTrigger.addEventListener('click', function () {
            if (typeof monthFilter.showPicker === 'function') {
                monthFilter.showPicker();
            } else {
                monthFilter.focus();
            }
        });
    }

    function renderFallback(canvas, items, emptyMessage) {
        var wrap = canvas && canvas.parentElement;
        if (!wrap) return;
        canvas.hidden = true;
        var list = document.createElement('div');
        list.className = 'dash-chart-fallback';
        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'dash-chart-fallback-empty';
            empty.textContent = emptyMessage;
            list.appendChild(empty);
            wrap.appendChild(list);
            return;
        }
        var maxVal = Math.max.apply(null, items.map(function (i) { return i.value || 0; })) || 1;
        items.slice(0, 7).forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'dash-chart-fallback-row';
            var label = document.createElement('span');
            label.className = 'dash-chart-fallback-label';
            label.textContent = item.label;
            var val = document.createElement('span');
            val.className = 'dash-chart-fallback-val';
            val.textContent = item.display;
            var bar = document.createElement('div');
            bar.className = 'dash-chart-fallback-bar';
            var fill = document.createElement('div');
            fill.className = 'dash-chart-fallback-fill';
            fill.style.width = Math.max(item.value > 0 ? 4 : 0, Math.round((item.value / maxVal) * 100)) + '%';
            bar.appendChild(fill);
            row.appendChild(label);
            row.appendChild(val);
            row.appendChild(bar);
            list.appendChild(row);
        });
        wrap.appendChild(list);
    }

    var destCtx = document.getElementById('destinationChart');
    var velocityCtx = document.getElementById('velocityChart');

    if (typeof Chart === 'undefined') {
        var dLabels = @json($destLabels);
        var dRevenue = @json($destRevenue);
        if (destCtx) {
            renderFallback(destCtx, dLabels.map(function (label, idx) {
                var rev = Number(dRevenue[idx] || 0);
                return { label: label, value: rev, display: window.formatCompactRupiah(rev) };
            }), 'Belum ada pendapatan destinasi pada periode ini.');
        }
        var wLabels = @json($weeklyLabels);
        var wRevenue = @json($weeklyRevenue);
        var wVolume = @json($weeklyVolume);
        if (velocityCtx) {
            renderFallback(velocityCtx, wLabels.map(function (label, idx) {
                var rev = Number(wRevenue[idx] || 0);
                var vol = Number(wVolume[idx] || 0);
                return { label: label, value: rev > 0 ? rev : vol, display: vol + ' pemesanan' };
            }).filter(function (i) { return i.value > 0; }), 'Belum ada pemesanan pada periode ini.');
        }
        return;
    }

    var chartDefaults = {
        fontFamily: "'Plus Jakarta Sans', system-ui, sans-serif",
        color: '#536158',
    };
    Chart.defaults.font.family = chartDefaults.fontFamily;
    Chart.defaults.color = chartDefaults.color;
    var revenueSeriesColor = '#4F46E5';
    var bookingsSeriesColor = '#16A34A';
    var trackingGuidePlugin = {
        id: 'trackingGuide',
        beforeDatasetsDraw: function(chart) {
            var activeElements = chart.getActiveElements();
            if (!activeElements.length || !chart.chartArea) return;

            var x = activeElements[0].element.x;
            var ctx = chart.ctx;
            ctx.save();
            ctx.beginPath();
            ctx.strokeStyle = '#C1C9C1';
            ctx.lineWidth = 1;
            ctx.moveTo(x, chart.chartArea.top);
            ctx.lineTo(x, chart.chartArea.bottom);
            ctx.stroke();
            ctx.restore();
        }
    };

    if (destCtx) {
        new Chart(destCtx, {
            type: 'bar',
            data: {
                labels: @json($destLabels),
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: @json($destRevenue),
                    backgroundColor: 'rgba(5, 47, 32, 0.80)',
                    borderRadius: 4,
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
                        backgroundColor: '#052F20',
                        titleFont: { family: chartDefaults.fontFamily, weight: '600', size: 12 },
                        bodyFont: { family: chartDefaults.fontFamily, size: 12 },
                        padding: 12,
                        cornerRadius: 6,
                        callbacks: {
                            label: function(context) {
                                var fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
                                var revenue = context.parsed.x || 0;
                                var commission = @json($destWebsiteNetIncome)[context.dataIndex] || 0;
                                return ['Pendapatan: Rp' + fmt.format(revenue), 'Komisi: Rp' + fmt.format(commission)];
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#edf1ea' },
                        ticks: {
                            font: { size: 11 },
                            callback: function(v) { return window.formatCompactRupiah(Number(v)); }
                        }
                    },
                    y: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: {
                            font: { size: 11 },
                            autoSkip: true,
                            maxTicksLimit: 8,
                            callback: function(value) {
                                var label = this.getLabelForValue(value);
                                return label.length > 22 ? label.slice(0, 21) + '…' : label;
                            }
                        }
                    }
                }
            }
        });
    }

    if (velocityCtx) {
        new Chart(velocityCtx, {
            type: 'line',
            data: {
                labels: @json($weeklyLabels),
                datasets: [
                    {
                        label: 'Pendapatan',
                        data: @json($weeklyRevenue),
                        yAxisID: 'yRev',
                        borderColor: revenueSeriesColor,
                        backgroundColor: 'rgba(79, 70, 229, 0.08)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointHitRadius: 16,
                        pointHoverBackgroundColor: revenueSeriesColor,
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBorderWidth: 2
                    },
                    {
                        label: 'Pemesanan',
                        data: @json($weeklyVolume),
                        yAxisID: 'yVol',
                        borderColor: bookingsSeriesColor,
                        backgroundColor: 'transparent',
                        tension: 0.3,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointHitRadius: 16,
                        pointHoverBackgroundColor: bookingsSeriesColor,
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBorderWidth: 2
                    }
                ]
            },
            plugins: [trackingGuidePlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false, axis: 'x' },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 18,
                            boxHeight: 2,
                            font: { size: 11 },
                            padding: 16
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: '#052F20',
                        titleFont: { family: chartDefaults.fontFamily, weight: '600', size: 12 },
                        bodyFont: { family: chartDefaults.fontFamily, size: 12 },
                        padding: 12,
                        cornerRadius: 6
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
                            font: { size: 11 },
                            maxTicksLimit: 5,
                            callback: function(v) { return window.formatCompactRupiah(Number(v)); }
                        }
                    },
                    yVol: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        border: { display: false },
                        grid: { drawOnChartArea: false },
                        ticks: { font: { size: 11 }, stepSize: 1, maxTicksLimit: 5 }
                    },
                    x: {
                        border: { display: false },
                        grid: { color: '#edf1ea' },
                        ticks: { font: { size: 11 }, maxTicksLimit: 8, autoSkip: true, maxRotation: 0 }
                    }
                }
            }
        });
    }
});
</script>
@endsection
