@extends('layouts.admin')
@section('title', 'Dasbor')
@section('page_title', 'Ringkasan Dasbor')

@section('content')

{{-- ── Monthly metrics ─────────────────────────────────────────────────── --}}
<section class="dash-metrics-section" aria-label="Metrik bulanan">
    <div class="dash-metrics-header">
        <h2 class="dash-section-title">Ringkasan bulanan</h2>
        <form id="dashboardFilters" method="GET" action="{{ route('admin.dashboard') }}" class="dash-filter-form">
            <div class="dash-filter-month">
                <button id="dashboardMonthPicker" class="dash-month-trigger" type="button" aria-label="Buka pemilih bulan">
                    <i data-lucide="calendar" aria-hidden="true"></i>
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
                <i data-lucide="download" aria-hidden="true"></i>
                <span>Ekspor</span>
            </button>
        </form>
    </div>

    <p class="adm-field-help">Periode berdasarkan tanggal pemesanan dibuat (WITA). Pembayaran dihitung untuk pemesanan dengan bukti pembayaran terverifikasi.</p>
    <div class="dash-kpis">
        <div class="dash-kpi">
            <span class="dash-kpi__label">Pemesanan</span>
            <span class="dash-kpi__value">{{ number_format($stats['total_bookings'], 0, ',', '.') }}</span>
            <span class="dash-kpi__sub">{{ $selectedMonthLabel }}</span>
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Penjualan tiket kotor</span>
            <span class="dash-kpi__value">{{ \App\Support\Rupiah::format($stats['gross_sales']) }}</span>
            <span class="dash-kpi__sub">Sebelum potongan voucher</span>
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Pembayaran tiket</span>
            <span class="dash-kpi__value">{{ \App\Support\Rupiah::format($stats['total_revenue']) }}</span>
            @php
                $revenueChange = $revenuePrevMonth > 0
                    ? round((($revenueThisMonth - $revenuePrevMonth) / $revenuePrevMonth) * 100, 1)
                    : null;
            @endphp
            @if($revenueChange !== null)
                <span class="dash-kpi__sub {{ $revenueChange >= 0 ? 'dash-kpi__sub--up' : 'dash-kpi__sub--down' }}">
                    {{ $revenueChange >= 0 ? '▲' : '▼' }} {{ str_replace('.', ',', (string) abs($revenueChange)) }}% dibanding bulan lalu
                </span>
            @else
                <span class="dash-kpi__sub">Pembayaran terverifikasi</span>
            @endif
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Komisi Bali Scenic</span>
            <span class="dash-kpi__value">{{ \App\Support\Rupiah::format($stats['website_net_income']) }}</span>
            <span class="dash-kpi__sub">{{ number_format($stats['paid_ticket_count'], 0, ',', '.') }} tiket · Setelah potongan voucher</span>
        </div>
    </div>
</section>

{{-- ── Charts ──────────────────────────────────────────────────────────── --}}
<section class="dash-charts-section" aria-label="Penjualan tiket dan aktivitas pemesanan">
    <div class="dash-charts-grid">
        <section class="dash-chart-panel" aria-labelledby="dash-destination-title">
            <h2 class="dash-chart-title" id="dash-destination-title">Destinasi dengan penjualan tertinggi</h2>
            @if($destinationRevenueRows->isEmpty())
                <p class="dash-empty-state">Belum ada penjualan tiket terverifikasi pada periode ini.</p>
            @else
                <table class="dash-revenue-ranking" aria-labelledby="dash-destination-title">
                    <thead>
                        <tr>
                            <th scope="col">Destinasi</th>
                            <th scope="col">Penjualan kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($destinationRevenueRows->take(5) as $row)
                            <tr>
                                <th scope="row">{{ $row->dest_name }}</th>
                                <td>{{ \App\Support\Rupiah::format($row->sales_gross) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
        <div class="dash-chart-panel">
            <h2 class="dash-chart-title">Pemesanan dan pembayaran tiket harian</h2>
            <ul class="dash-chart-legend" aria-label="Legenda grafik">
                <li>Pembayaran tiket (Rp)</li>
                <li>Pemesanan (jumlah)</li>
            </ul>
            <div class="dash-chart-wrap">
                <canvas id="velocityChart" aria-label="Pemesanan dan pembayaran tiket harian pada bulan yang dipilih" role="img"></canvas>
            </div>
        </div>
    </div>
    @if($destinationSalesBreakdown->isNotEmpty())
        @php
            $salesColumns = [
                'ticket_count' => 'Tiket',
                'sales_gross' => 'Penjualan kotor',
                'discounts' => 'Potongan voucher',
                'sales_paid' => 'Pembayaran terverifikasi',
                'destination_share' => 'Bagian pengelola',
                'commission' => 'Komisi Bali Scenic',
            ];
        @endphp
        <details class="dash-chart-panel dash-revenue-breakdown">
            <summary id="dash-revenue-breakdown-title">
                Rincian penjualan semua destinasi
                <span>{{ $destinationSalesBreakdown->count() }} destinasi</span>
            </summary>
            <div role="region" aria-labelledby="dash-revenue-breakdown-title">
                <table class="dash-table" role="table" aria-labelledby="dash-revenue-breakdown-title">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th scope="col" role="columnheader">Destinasi</th>
                            @foreach($salesColumns as $label)
                                <th scope="col" role="columnheader">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach($destinationSalesBreakdown as $row)
                            <tr role="row">
                                <th scope="row" role="rowheader">{{ $row->dest_name }}</th>
                                @foreach($salesColumns as $key => $label)
                                    <td role="cell">
                                        <span class="dash-revenue-mobile-label" aria-hidden="true">{{ $label }}</span>
                                        {{ $key === 'ticket_count' ? number_format((int) $row->{$key}, 0, ',', '.') : \App\Support\Rupiah::format($row->{$key}) }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot role="rowgroup">
                        <tr role="row">
                            <th scope="row" role="rowheader">Total</th>
                            @foreach($salesColumns as $key => $label)
                                <td role="cell">
                                    <span class="dash-revenue-mobile-label" aria-hidden="true">{{ $label }}</span>
                                    {{ $key === 'ticket_count' ? number_format($destinationSalesTotals->ticket_count, 0, ',', '.') : \App\Support\Rupiah::format($destinationSalesTotals->{$key}) }}
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </details>
    @endif
</section>

{{-- ── Recent bookings + pending reviews ──────────────────────────────── --}}
<div class="dash-data-row">

    <section class="dash-data-panel" aria-labelledby="dash-recent-bookings-title">
        <div class="dash-data-panel__header">
            <h2 id="dash-recent-bookings-title" class="dash-data-panel__title">
                Pemesanan terbaru
                <span class="dash-data-panel__count" aria-label="{{ $recentBookingCount }} pemesanan">{{ $recentBookingCount }}</span>
            </h2>
            <a href="{{ route('admin.bookings.index', ['recent' => 1]) }}" class="dash-data-panel__link">Lihat 7 hari terakhir</a>
        </div>
        @if($recentBookings->isEmpty())
            <p class="dash-empty-state">Belum ada pemesanan dalam 7 hari terakhir.</p>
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
                                Lihat <i data-lucide="arrow-right" aria-hidden="true"></i>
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
            <h2 id="dash-latest-reviews-title" class="dash-data-panel__title">
                Ulasan menunggu moderasi
                <span class="dash-data-panel__count">{{ $pendingReviewCount }}</span>
            </h2>
            <a href="{{ route('admin.reviews.index', ['status' => \App\Models\Review::STATUS_PENDING]) }}" class="dash-data-panel__link">Lihat antrean</a>
        </div>
        @if($latestReviews->isEmpty())
            <p class="dash-empty-state">Tidak ada ulasan yang menunggu moderasi.</p>
        @else
        <div class="dash-reviews">
            @foreach($latestReviews as $review)
            <div class="dash-review">
                <div class="dash-review__header">
                    <span class="dash-review__name">{{ $review->booking?->user?->name ?? 'Tamu' }}</span>
                    <span class="dash-review__rating" aria-label="{{ $review->rating ?? 0 }} bintang">
                        @for($s = 1; $s <= 5; $s++)
                            <span class="{{ $s <= ($review->rating ?? 0) ? 'rv-star--filled' : 'rv-star--empty' }}" aria-hidden="true">{{ $s <= ($review->rating ?? 0) ? '★' : '☆' }}</span>
                        @endfor
                    </span>
                </div>
                <p class="dash-review__dest">{{ $review->destination?->name ?? '—' }}</p>
                <p class="dash-review__excerpt">{{ Str::limit($review->comment ?? '—', 110) }}</p>
                <div class="dash-review__actions">
                    <form action="{{ route('admin.reviews.approve', $review) }}" method="POST">
                        @csrf
                        <button type="submit" class="dash-review__approve">
                            <i data-lucide="check" aria-hidden="true"></i> Setujui
                        </button>
                    </form>
                </div>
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
        list.tabIndex = 0;
        list.setAttribute('role', 'region');
        list.setAttribute('aria-label', 'Pembayaran dan pemesanan per hari');
        items.forEach(function (item) {
            var row = document.createElement('div');
            row.className = 'dash-chart-fallback-row';
            var label = document.createElement('span');
            label.className = 'dash-chart-fallback-label';
            label.textContent = item.label;
            var val = document.createElement('span');
            val.className = 'dash-chart-fallback-val';
            val.textContent = 'Rp ' + chartNumber.format(item.revenue) + ' · ' + chartNumber.format(item.bookings) + ' pemesanan';
            row.appendChild(label);
            row.appendChild(val);
            list.appendChild(row);
        });
        wrap.appendChild(list);
    }

    var velocityCtx = document.getElementById('velocityChart');
    var chartNumber = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    if (typeof Chart === 'undefined') {
        var wLabels = @json($weeklyLabels);
        var wRevenue = @json($weeklyRevenue);
        var wVolume = @json($weeklyVolume);
        if (velocityCtx) {
            renderFallback(velocityCtx, wLabels.map(function (label, idx) {
                return { label: label, revenue: wRevenue[idx], bookings: wVolume[idx] };
            }).filter(function (item) { return item.revenue !== 0 || item.bookings !== 0; }), 'Belum ada pemesanan pada periode ini.');
        }
        return;
    }

    var chartDefaults = {
        fontFamily: "'Plus Jakarta Sans', system-ui, sans-serif",
        color: '#536158',
    };
    Chart.defaults.font.family = chartDefaults.fontFamily;
    Chart.defaults.color = chartDefaults.color;
    var tokens = getComputedStyle(document.documentElement);
    var revenueSeriesColor = tokens.getPropertyValue('--adm-primary').trim();
    var bookingsSeriesColor = tokens.getPropertyValue('--adm-chart-sage').trim();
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

    if (velocityCtx) {
        new Chart(velocityCtx, {
            type: 'line',
            data: {
                labels: @json($weeklyLabels),
                datasets: [
                    {
                        label: 'Pembayaran tiket',
                        data: @json($weeklyRevenue),
                        yAxisID: 'yRev',
                        borderColor: revenueSeriesColor,
                        backgroundColor: 'rgba(23, 69, 47, 0.08)',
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
                        borderDash: [6, 4],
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
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: '#052F20',
                        titleFont: { family: chartDefaults.fontFamily, weight: '600', size: 12 },
                        bodyFont: { family: chartDefaults.fontFamily, size: 12 },
                        padding: 12,
                        cornerRadius: 6,
                        callbacks: {
                            label: function(item) {
                                var value = chartNumber.format(item.parsed.y);
                                return item.dataset.yAxisID === 'yRev' ? 'Pembayaran tiket: Rp ' + value : 'Pemesanan: ' + value;
                            }
                        }
                    }
                },
                scales: {
                    yRev: {
                        type: 'linear',
                        position: 'left',
                        title: { display: true, text: 'Rupiah (Rp)', color: revenueSeriesColor },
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
                        title: { display: true, text: 'Jumlah pemesanan', color: bookingsSeriesColor },
                        beginAtZero: true,
                        border: { display: false },
                        grid: { drawOnChartArea: false },
                        ticks: { font: { size: 11 }, stepSize: 1, maxTicksLimit: 5 }
                    },
                    x: {
                        title: { display: true, text: 'Tanggal (WITA)' },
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
