@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')

{{-- ── Header ─────────────────────────────────────────────────────────── --}}
<div class="dash-header-section">
    <p class="dash-eyebrow">Executive Summary &amp; Operational Metrics</p>
    <p class="dash-subtitle">Monitor bookings, destination tickets, customer reviews, and revenue in one view. Cohort basis: grouped by booking creation date (WITA) across paid &amp; completed bookings.</p>
    <div class="dash-filter-row">
        <form id="dashboardFilters" method="GET" action="{{ route('admin.dashboard') }}" class="dash-filter-form">
            <div class="dash-month-filter">
                <button id="dashboardMonthPicker" class="dash-month-picker-trigger" type="button" aria-label="Open month picker">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                </button>
                <input id="dashboardMonth" class="dash-month-input" type="month" name="month" value="{{ $selectedMonth }}" aria-label="Month" required>
            </div>
            <label class="dash-filter-control" for="dashboardDestination">
                <span class="dash-filter-label">Destination</span>
                <select id="dashboardDestination" class="dash-filter-select" name="destination_id">
                    <option value="">All Destinations</option>
                    @foreach($destinations as $destination)
                        <option value="{{ $destination->id }}" @selected($selectedDestinationId === $destination->id)>
                            {{ $destination->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="dash-filter-control" for="dashboardStatus">
                <span class="dash-filter-label">Status</span>
                <select id="dashboardStatus" class="dash-filter-select" name="status">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>
                            {{ \App\Models\Booking::statusLabel($status) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="adm-btn adm-btn-outline adm-btn-sm dash-filter-apply">Apply filters</button>
            <button type="submit" formaction="{{ route('admin.dashboard.export') }}" class="dash-btn-export">
                <i class="fa-solid fa-download" aria-hidden="true"></i> Export Summary
            </button>
        </form>
    </div>
</div>

{{-- ── Status Pills ────────────────────────────────────────────────────── --}}
<div class="dash-pills-row">
    <span class="dash-pill dash-pill--green">
        <span class="dash-dot-green"></span>
        Active Destinations
        <span class="dash-pill-count">{{ $stats['active_destinations'] }}</span>
    </span>
    <span class="dash-pill dash-pill--blue">
        <span class="dash-dot-blue"></span>
        Customers
        <span class="dash-pill-count">{{ $stats['total_customers'] }}</span>
    </span>
</div>

{{-- ── Metrics Row ─────────────────────────────────────────────────────── --}}
<div class="dash-metrics-row">
    {{-- Card 1: Total Bookings --}}
    <div class="dash-metric">
        <i class="fa-solid fa-ticket dash-metric-icon"></i>
        <div class="dash-metric-label">Bookings in Selected Month</div>
        <div class="dash-metric-value">{{ number_format($stats['total_bookings']) }}</div>
        <div class="dash-metric-sub">Created in {{ $selectedMonthLabel }}</div>
    </div>

    {{-- Card 2: Gross Revenue --}}
    @php
        $revenueChange = $revenuePrevMonth > 0
            ? round((($revenueThisMonth - $revenuePrevMonth) / $revenuePrevMonth) * 100, 1)
            : null;
    @endphp
    <div class="dash-metric">
        <i class="fa-solid fa-coins dash-metric-icon"></i>
        <div class="dash-metric-label">Collected Ticket Revenue</div>
        <div class="dash-metric-value" style="font-size:20px;">
            Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}
        </div>
        @if($revenueChange !== null)
            <div class="dash-metric-sub">
                @if($revenueChange >= 0)
                    <span style="color:#166534;">▲ {{ $revenueChange }}%</span>
                @else
                    <span style="color:#b91c1c;">▼ {{ abs($revenueChange) }}%</span>
                @endif
                vs last month
            </div>
        @else
            <div class="dash-metric-sub">Paid &amp; completed bookings</div>
        @endif
        <div class="dash-metric-sub">Destination revenue: Rp {{ number_format($stats['destination_revenue'], 0, ',', '.') }} · Voucher discounts: Rp {{ number_format($stats['total_discounts'], 0, ',', '.') }}</div>
    </div>

    <div class="dash-metric">
        <i class="fa-solid fa-wallet dash-metric-icon"></i>
        <div class="dash-metric-label">Website Commission</div>
        <div class="dash-metric-value" style="font-size:20px;">
            Rp {{ number_format($stats['website_net_income'], 0, ',', '.') }}
        </div>
        <div class="dash-metric-sub">
            After voucher discounts · {{ number_format($stats['paid_ticket_count']) }} tickets
        </div>
    </div>

    {{-- Action backlog --}}
    <div class="dash-metric">
        <i class="fa-solid fa-triangle-exclamation dash-metric-icon" style="color:#ea580c;"></i>
        <div class="dash-metric-label">Pending Reviews</div>
        <div class="dash-metric-value" style="color:#ea580c;">{{ $stats['pending_reviews'] }}</div>
        <div class="dash-metric-sub">Reviews awaiting moderation</div>
    </div>
</div>

{{-- ── Charts Row ──────────────────────────────────────────────────────── --}}
<div class="dash-charts-row">
    {{-- Left: Destination Revenue --}}
    <div class="dash-chart-card">
        <p class="dash-chart-title"><i class="fa-solid fa-chart-bar" style="color:var(--adm-accent);margin-right:6px;"></i>Collected Ticket Revenue by Destination</p>
        <div class="dash-chart-wrap">
            <canvas id="destinationChart"></canvas>
        </div>
    </div>

    {{-- Right: Weekly Revenue & Volume Trend --}}
    <div class="dash-chart-card">
        <p class="dash-chart-title"><i class="fa-solid fa-chart-line" style="color:var(--adm-accent);margin-right:6px;"></i>Daily Bookings &amp; Revenue (MTD)</p>
        <div class="dash-chart-wrap">
            <canvas id="velocityChart"></canvas>
        </div>
    </div>
</div>

{{-- ── Bottom Row: Recent Bookings + Latest Reviews ────────────────────── --}}
<div class="dash-bottom-row">

    {{-- Recent Bookings --}}
    <div class="dash-section-card">
        <div class="dash-section-head">
            <h3><i class="fa-solid fa-calendar-check" style="color:var(--adm-accent);margin-right:6px;"></i>Bookings in Selected Month
                <span style="margin-left:8px;background:#e0f2fe;color:#0369a1;border-radius:12px;padding:2px 8px;font-size:11px;font-weight:700;">
                    {{ $recentBookings->count() }}
                </span>
            </h3>
            <a href="{{ route('admin.bookings.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">View All</a>
        </div>
        @if($recentBookings->isEmpty())
            <div class="dash-empty">
                <i class="fa-solid fa-check-circle" style="font-size:24px;color:#16a34a;margin-bottom:8px;display:block;"></i>
                No bookings yet.
            </div>
        @else
        <div style="overflow-x:auto;">
            <table class="dash-attn-table">
                <thead>
                    <tr>
                        <th>Booking &amp; Guest</th>
                        <th>Destination</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentBookings as $b)
                    <tr>
                        <td>
                            <span class="dash-attn-ref">{{ $b->booking_code }}</span>
                            <span class="dash-attn-email">{{ $b->customer_name }}</span>
                        </td>
                        <td>{{ Str::limit($b->destination?->name ?? '-', 28) }}</td>
                        <td>
                            <span class="dash-alert-tag dash-alert-tag--pend">{{ \App\Models\Booking::statusLabel($b->status) }}</span>
                        </td>
                        <td>
                            <a href="{{ route('admin.bookings.show', $b) }}" class="dash-btn-secondary">
                                <i class="fa-solid fa-arrow-right"></i> View
                            </a>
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
            <h3><i class="fa-solid fa-star" style="color:var(--adm-accent);margin-right:6px;"></i>Latest Reviews</h3>
            <a href="{{ route('admin.reviews.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">View All</a>
        </div>

        @if($latestReviews->isEmpty())
            <div class="dash-empty">
                <i class="fa-solid fa-star-half-stroke" style="font-size:24px;color:var(--adm-accent);margin-bottom:8px;display:block;"></i>
                No reviews yet.
            </div>
        @else
        <div class="dash-reviews-list" style="flex:1;overflow-y:auto;">
            @foreach($latestReviews as $review)
            @php $isPending = $review->status === \App\Models\Review::STATUS_PENDING; @endphp
            <div class="dash-review-item">
                <div class="dash-review-meta">
                    <span class="dash-review-name">{{ $review->booking?->user?->name ?? 'Guest' }}</span>
                    <span class="dash-review-stars">
                        @for($s = 1; $s <= 5; $s++)
                            {{ $s <= ($review->rating ?? 0) ? '★' : '☆' }}
                        @endfor
                    </span>
                </div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                    <span style="font-size:11px;color:var(--adm-muted);">{{ $review->destination?->name ?? '—' }}</span>
                    <span style="font-size:10px;font-weight:700;padding:2px 7px;border-radius:10px;
                        background:{{ $isPending ? '#fef9c3' : '#dcfce7' }};
                        color:{{ $isPending ? '#854d0e' : '#15803d' }};">
                        {{ $isPending ? 'Pending' : 'Approved' }}
                    </span>
                </div>
                <p class="dash-review-excerpt">{{ Str::limit($review->comment ?? '—', 100) }}</p>
                @if($isPending)
                <div class="dash-review-actions">
                    <form action="{{ route('admin.reviews.approve', $review) }}" method="POST" style="margin:0;">
                        @csrf
                        <button type="submit" class="dash-btn-confirm">
                            <i class="fa-solid fa-check"></i> Approve
                        </button>
                    </form>
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @endif
    </div>

</div>

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var monthFilter = document.getElementById('dashboardMonth');
    if (monthFilter) {
        var monthPickerTrigger = document.getElementById('dashboardMonthPicker');
        if (monthPickerTrigger) {
            monthPickerTrigger.addEventListener('click', function () {
                if (typeof monthFilter.showPicker === 'function') {
                    monthFilter.showPicker();
                } else {
                    monthFilter.focus();
                    monthFilter.click();
                }
            });
        }
    }

    function renderChartFallback(canvas, items, emptyMessage) {
        var wrap = canvas && canvas.parentElement;
        if (!wrap) return;
        wrap.classList.add('is-fallback');
        canvas.hidden = true;

        var list = document.createElement('div');
        list.className = 'dash-chart-fallback';

        if (!items.length) {
            var empty = document.createElement('p');
            empty.className = 'dash-chart-fallback-label';
            empty.textContent = emptyMessage;
            list.appendChild(empty);
            wrap.appendChild(list);
            return;
        }

        var maxVal = Math.max.apply(null, items.map(function (item) { return item.value || 0; })) || 1;
        items.slice(0, 6).forEach(function (item) {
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
            fill.style.width = Math.max(item.value > 0 ? 4 : 0, Math.round(((item.value || 0) / maxVal) * 100)) + '%';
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
        var formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
        var dLabels = @json($destLabels);
        var dRevenue = @json($destRevenue);
        if (destCtx) {
            renderChartFallback(destCtx, dLabels.map(function (label, idx) {
                var rev = Number(dRevenue[idx] || 0);
                return { label: label, value: rev, display: 'Rp ' + formatter.format(rev) };
            }), 'No collected destination revenue for this period.');
        }
        var wLabels = @json($weeklyLabels);
        var wRevenue = @json($weeklyRevenue);
        var wVolume = @json($weeklyVolume);
        if (velocityCtx) {
            var nonZeroDays = wLabels.map(function (label, idx) {
                var rev = Number(wRevenue[idx] || 0);
                var vol = Number(wVolume[idx] || 0);
                return {
                    label: label,
                    value: rev > 0 ? rev : vol,
                    display: vol + ' bookings · Rp ' + formatter.format(rev)
                };
            }).filter(function (item) { return item.value > 0; });
            renderChartFallback(velocityCtx, nonZeroDays, 'No bookings recorded in this period.');
        }
        return;
    }

    if (destCtx) {
        new Chart(destCtx, {
            type: 'bar',
            data: {
                labels: @json($destLabels),
                datasets: [{
                    label: 'Revenue (IDR)',
                    data: @json($destRevenue),
                    backgroundColor: 'rgba(20,42,30,0.78)',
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
                        backgroundColor: '#142A1E',
                        titleFont: { family: 'Inter', weight: '600' },
                        bodyFont: { family: 'Inter' },
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                var formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
                                var revenue = context.parsed.x || 0;
                                var websiteNetIncome = @json($destWebsiteNetIncome)[context.dataIndex] || 0;

                                return [
                                    'Collected revenue: Rp ' + formatter.format(revenue),
                                    'Website commission: Rp ' + formatter.format(websiteNetIncome)
                                ];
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
                            color: '#7a887f',
                            font: { family: 'Inter', size: 11 },
                            callback: function(v) {
                                return 'Rp ' + (v / 1000000).toFixed(1) + 'M';
                            }
                        }
                    },
                    y: {
                        border: { display: false },
                        grid: { display: false },
                        ticks: {
                            color: '#536158',
                            font: { family: 'Inter', size: 11 },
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
                        label: 'Revenue (IDR)',
                        data: @json($weeklyRevenue),
                        yAxisID: 'yRev',
                        borderColor: '#142A1E',
                        backgroundColor: 'rgba(20,42,30,0.12)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#142A1E'
                    },
                    {
                        label: 'Bookings',
                        data: @json($weeklyVolume),
                        yAxisID: 'yVol',
                        borderColor: '#79551F',
                        backgroundColor: 'transparent',
                        tension: 0.3,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#79551F'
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
                        backgroundColor: '#142A1E',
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
                            maxTicksLimit: 6,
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
                        ticks: {
                            color: '#7a887f',
                            font: { family: 'Inter', size: 11 },
                            stepSize: 1,
                            maxTicksLimit: 6
                        }
                    },
                    x: {
                        border: { display: false },
                        grid: { color: '#edf1ea' },
                        ticks: {
                            color: '#7a887f',
                            font: { family: 'Inter', size: 11 },
                            maxTicksLimit: 8,
                            autoSkip: true,
                            maxRotation: 0
                        }
                    }
                }
            }
        });
    }
});
</script>
@endsection
