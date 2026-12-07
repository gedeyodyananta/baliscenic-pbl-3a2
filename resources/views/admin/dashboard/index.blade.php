@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')

{{-- ── Attention strip: items needing action now ─────────────────────── --}}
@if($awaitingVerification->isNotEmpty() || $pendingReviewCount > 0)
<section class="dash-attention" aria-label="Items needing your attention">
    <h2 class="dash-attention__heading">Needs attention</h2>
    <div class="dash-attention__items">

        @if($awaitingVerification->isNotEmpty())
        <div class="dash-attn-block">
            <div class="dash-attn-block__header">
                <span class="dash-attn-block__label">
                    <i class="fa-solid fa-circle-dollar-to-slot" aria-hidden="true"></i>
                    Payment verification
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
                        Review <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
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
                    Pending reviews
                </span>
                <span class="dash-attn-block__count">{{ $pendingReviewCount }}</span>
            </div>
            <div class="dash-attn-block__body">
                <p class="dash-attn-block__desc">{{ $pendingReviewCount }} {{ Str::plural('review', $pendingReviewCount) }} waiting for moderation.</p>
                <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="dash-attn-cta">
                    Moderate reviews <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        </div>
        @endif

    </div>
</section>
@endif

{{-- ── Monthly metrics ─────────────────────────────────────────────────── --}}
<section class="dash-metrics-section" aria-label="Monthly metrics">
    <div class="dash-metrics-header">
        <h2 class="dash-section-title">Monthly overview</h2>
        <form id="dashboardFilters" method="GET" action="{{ route('admin.dashboard') }}" class="dash-filter-form">
            <div class="dash-filter-month">
                <button id="dashboardMonthPicker" class="dash-month-trigger" type="button" aria-label="Open month picker">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                </button>
                <input id="dashboardMonth" class="dash-month-input" type="month" name="month"
                       value="{{ $selectedMonth }}" aria-label="Month" required>
            </div>
            <label class="dash-filter-label-wrap" for="dashboardDestination">
                <span class="sr-only">Destination</span>
                <select id="dashboardDestination" class="dash-filter-select" name="destination_id" aria-label="Filter by destination">
                    <option value="">All destinations</option>
                    @foreach($destinations as $destination)
                        <option value="{{ $destination->id }}" @selected($selectedDestinationId === $destination->id)>
                            {{ $destination->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="dash-filter-label-wrap" for="dashboardStatus">
                <span class="sr-only">Status</span>
                <select id="dashboardStatus" class="dash-filter-select" name="status" aria-label="Filter by booking status">
                    <option value="">All statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>
                            {{ \App\Models\Booking::statusLabel($status) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="dash-filter-apply">Apply</button>
            <button type="submit" formaction="{{ route('admin.dashboard.export') }}" class="dash-filter-export" aria-label="Export summary as CSV">
                <i class="fa-solid fa-download" aria-hidden="true"></i>
                <span>Export</span>
            </button>
        </form>
    </div>

    <div class="dash-kpis">
        <div class="dash-kpi">
            <span class="dash-kpi__label">Bookings</span>
            <span class="dash-kpi__value">{{ number_format($stats['total_bookings']) }}</span>
            <span class="dash-kpi__sub">{{ $selectedMonthLabel }}</span>
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Ticket revenue</span>
            <span class="dash-kpi__value dash-kpi__value--mono">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</span>
            @php
                $revenueChange = $revenuePrevMonth > 0
                    ? round((($revenueThisMonth - $revenuePrevMonth) / $revenuePrevMonth) * 100, 1)
                    : null;
            @endphp
            @if($revenueChange !== null)
                <span class="dash-kpi__sub {{ $revenueChange >= 0 ? 'dash-kpi__sub--up' : 'dash-kpi__sub--down' }}">
                    {{ $revenueChange >= 0 ? '▲' : '▼' }} {{ abs($revenueChange) }}% vs last month
                </span>
            @else
                <span class="dash-kpi__sub">Paid &amp; completed bookings</span>
            @endif
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Website Commission</span>
            <span class="dash-kpi__value dash-kpi__value--mono">Rp {{ number_format($stats['website_net_income'], 0, ',', '.') }}</span>
            <span class="dash-kpi__sub">{{ number_format($stats['paid_ticket_count']) }} {{ Str::plural('ticket', $stats['paid_ticket_count']) }} · After voucher discounts</span>
            <span class="sr-only">Website commission</span>
        </div>
        <div class="dash-kpi">
            <span class="dash-kpi__label">Active destinations</span>
            <span class="dash-kpi__value">{{ $stats['active_destinations'] }}</span>
            <span class="dash-kpi__sub">{{ $stats['total_customers'] }} customers total</span>
        </div>
    </div>
</section>

{{-- ── Charts ──────────────────────────────────────────────────────────── --}}
<section class="dash-charts-section" aria-label="Revenue charts">
    <div class="dash-charts-grid">
        <div class="dash-chart-panel">
            <h3 class="dash-chart-title">Collected Ticket Revenue by Destination</h3>
            <div class="dash-chart-wrap">
                <canvas id="destinationChart" aria-label="Collected ticket revenue by destination" role="img"></canvas>
            </div>
        </div>
        <div class="dash-chart-panel">
            <h3 class="dash-chart-title">Daily bookings &amp; revenue (MTD)</h3>
            <div class="dash-chart-wrap">
                <canvas id="velocityChart" aria-label="Daily bookings and revenue month to date" role="img"></canvas>
            </div>
        </div>
    </div>
</section>

{{-- ── Recent bookings + pending reviews ──────────────────────────────── --}}
<div class="dash-data-row">

    <section class="dash-data-panel" aria-labelledby="dash-recent-bookings-title">
        <div class="dash-data-panel__header">
            <h2 id="dash-recent-bookings-title" class="dash-data-panel__title">
                Recent bookings
                <span class="dash-data-panel__count" aria-label="{{ $recentBookings->count() }} bookings">{{ $recentBookings->count() }}</span>
            </h2>
            <a href="{{ route('admin.bookings.index') }}" class="dash-data-panel__link">View all</a>
        </div>
        @if($recentBookings->isEmpty())
            <p class="dash-empty-state">No bookings yet this month.</p>
        @else
        <div class="dash-table-wrap">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th scope="col">Booking</th>
                        <th scope="col">Destination</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Action</span></th>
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
                                View <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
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
            <h2 id="dash-latest-reviews-title" class="dash-data-panel__title">Latest reviews</h2>
            <a href="{{ route('admin.reviews.index') }}" class="dash-data-panel__link">View all</a>
        </div>
        @if($latestReviews->isEmpty())
            <p class="dash-empty-state">No reviews yet.</p>
        @else
        <div class="dash-reviews">
            @foreach($latestReviews as $review)
            @php $isPending = $review->status === \App\Models\Review::STATUS_PENDING; @endphp
            <div class="dash-review">
                <div class="dash-review__header">
                    <span class="dash-review__name">{{ $review->booking?->user?->name ?? 'Guest' }}</span>
                    <span class="dash-review__rating" aria-label="{{ $review->rating ?? 0 }} stars">
                        @for($s = 1; $s <= 5; $s++)
                            <span aria-hidden="true">{{ $s <= ($review->rating ?? 0) ? '★' : '☆' }}</span>
                        @endfor
                    </span>
                    <span class="dash-review__badge {{ $isPending ? 'dash-review__badge--pending' : 'dash-review__badge--approved' }}">
                        {{ $isPending ? 'Pending' : 'Approved' }}
                    </span>
                </div>
                <p class="dash-review__dest">{{ $review->destination?->name ?? '—' }}</p>
                <p class="dash-review__excerpt">{{ Str::limit($review->comment ?? '—', 110) }}</p>
                @if($isPending)
                <div class="dash-review__actions">
                    <form action="{{ route('admin.reviews.approve', $review) }}" method="POST">
                        @csrf
                        <button type="submit" class="dash-review__approve">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Approve
                        </button>
                    </form>
                    <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="dash-review__see-all">
                        See all pending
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
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var monthFilter = document.getElementById('dashboardMonth');
    var monthPickerTrigger = document.getElementById('dashboardMonthPicker');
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
        var fmt = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
        var dLabels = @json($destLabels);
        var dRevenue = @json($destRevenue);
        if (destCtx) {
            renderFallback(destCtx, dLabels.map(function (label, idx) {
                var rev = Number(dRevenue[idx] || 0);
                return { label: label, value: rev, display: 'Rp ' + fmt.format(rev) };
            }), 'No destination revenue for this period.');
        }
        var wLabels = @json($weeklyLabels);
        var wRevenue = @json($weeklyRevenue);
        var wVolume = @json($weeklyVolume);
        if (velocityCtx) {
            renderFallback(velocityCtx, wLabels.map(function (label, idx) {
                var rev = Number(wRevenue[idx] || 0);
                var vol = Number(wVolume[idx] || 0);
                return { label: label, value: rev > 0 ? rev : vol, display: vol + ' bookings' };
            }).filter(function (i) { return i.value > 0; }), 'No bookings in this period.');
        }
        return;
    }

    var chartDefaults = {
        fontFamily: "'Plus Jakarta Sans', system-ui, sans-serif",
        color: '#536158',
    };
    Chart.defaults.font.family = chartDefaults.fontFamily;
    Chart.defaults.color = chartDefaults.color;

    if (destCtx) {
        new Chart(destCtx, {
            type: 'bar',
            data: {
                labels: @json($destLabels),
                datasets: [{
                    label: 'Revenue (IDR)',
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
                                return ['Revenue: Rp ' + fmt.format(revenue), 'Commission: Rp ' + fmt.format(commission)];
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
                            callback: function(v) { return 'Rp ' + (v / 1000000).toFixed(1) + 'M'; }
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
                        label: 'Revenue',
                        data: @json($weeklyRevenue),
                        yAxisID: 'yRev',
                        borderColor: '#052F20',
                        backgroundColor: 'rgba(5, 47, 32, 0.08)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 2,
                        pointHoverRadius: 4,
                        pointBackgroundColor: '#052F20'
                    },
                    {
                        label: 'Bookings',
                        data: @json($weeklyVolume),
                        yAxisID: 'yVol',
                        borderColor: '#17452F',
                        backgroundColor: 'transparent',
                        tension: 0.3,
                        pointRadius: 2,
                        pointHoverRadius: 4,
                        pointBackgroundColor: '#17452F',
                        borderDash: [4, 3]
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
                            boxWidth: 7,
                            boxHeight: 7,
                            font: { size: 11 },
                            padding: 16
                        }
                    },
                    tooltip: {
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
                            callback: function(v) {
                                if (v === 0) return 'Rp 0';
                                if (v >= 1000000) return 'Rp ' + (v / 1000000).toFixed(1) + 'M';
                                if (v >= 1000) return 'Rp ' + (v / 1000).toFixed(0) + 'K';
                                return 'Rp ' + v;
                            }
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
