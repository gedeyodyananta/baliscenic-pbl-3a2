@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard Overview')

@section('content')
<div class="adm-stats">
    <div class="adm-stat">
        <div class="adm-stat-label">Bookings</div>
        <div class="adm-stat-value">{{ $stats['bookings'] }}</div>
        <i class="fa-solid fa-calendar-check adm-stat-icon"></i>
    </div>
    <div class="adm-stat">
        <div class="adm-stat-label">Tours</div>
        <div class="adm-stat-value">{{ $stats['tours'] }}</div>
        <i class="fa-solid fa-route adm-stat-icon"></i>
    </div>
    <div class="adm-stat">
        <div class="adm-stat-label">Gallery Images</div>
        <div class="adm-stat-value">{{ $stats['gallery'] }}</div>
        <i class="fa-solid fa-images adm-stat-icon"></i>
    </div>
    <div class="adm-stat">
        <div class="adm-stat-label">Open Inquiries</div>
        <div class="adm-stat-value">{{ $stats['messages'] }}</div>
        <i class="fa-solid fa-envelope adm-stat-icon"></i>
    </div>
    <div class="adm-stat">
        <div class="adm-stat-label">Est. Revenue</div>
        <div class="adm-stat-value">${{ number_format($stats['revenue']) }}</div>
        <i class="fa-solid fa-dollar-sign adm-stat-icon"></i>
    </div>
</div>

<div class="adm-card" style="margin-bottom:24px;">
    <div class="adm-card-head"><h3>Monthly Booking Analytics</h3></div>
    <div class="adm-chart-wrap"><canvas id="bookingsChart"></canvas></div>
</div>

<div class="adm-grid-2">
    <div class="adm-card">
        <div class="adm-card-head"><h3>Recent Bookings</h3><a href="{{ route('admin.bookings.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">View All</a></div>
        <div class="adm-card-body">
            @if($recentBookings->isEmpty())
                <div class="adm-empty">No bookings yet.</div>
            @else
                <table class="adm-table">
                    <thead><tr><th>Client</th><th>Tour</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($recentBookings as $b)
                            <tr>
                                <td><strong>{{ $b->customer_name }}</strong></td>
                                <td>{{ $b->tour?->title ?? $b->dayTour?->title ?? 'Custom' }}</td>
                                <td><span class="adm-badge adm-badge-{{ $b->status }}">{{ ucfirst($b->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head"><h3>Latest Inquiries</h3><a href="{{ route('admin.inquiries.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">View All</a></div>
        <div class="adm-card-body">
            @if($latestInquiries->isEmpty())
                <div class="adm-empty">No inquiries yet.</div>
            @else
                <table class="adm-table">
                    <thead><tr><th>Client</th><th>Country</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($latestInquiries as $inq)
                            <tr>
                                <td><strong>{{ $inq->customer_name }}</strong></td>
                                <td>{{ $inq->country ?? '—' }}</td>
                                <td><span class="adm-badge adm-badge-{{ $inq->inquiry_status ?? 'new' }}">{{ ucfirst($inq->inquiry_status ?? 'new') }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head"><h3>Upcoming Tours</h3></div>
    <div class="adm-card-body">
        @if($upcomingTours->isEmpty())
            <div class="adm-empty">No upcoming travel dates scheduled.</div>
        @else
            <table class="adm-table">
                <thead><tr><th>Client</th><th>Tour</th><th>Travel Date</th><th>Guests</th><th>Payment</th></tr></thead>
                <tbody>
                    @foreach($upcomingTours as $b)
                        <tr>
                            <td>{{ $b->customer_name }}</td>
                            <td>{{ $b->tour?->title ?? $b->dayTour?->title ?? 'Custom' }}</td>
                            <td>{{ $b->travel_date?->format('d M Y') }}</td>
                            <td>{{ $b->guests_count }}</td>
                            <td><span class="adm-badge adm-badge-{{ $b->payment_status ?? 'pending' }}">{{ ucfirst($b->payment_status ?? 'pending') }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
new Chart(document.getElementById('bookingsChart'), {
    type: 'bar',
    data: {
        labels: @json($chartLabels),
        datasets: [{
            label: 'Bookings',
            data: @json($chartData),
            backgroundColor: 'rgba(18, 60, 36, 0.7)',
            borderColor: '#123C24',
            borderWidth: 1,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
});
</script>
@endsection
