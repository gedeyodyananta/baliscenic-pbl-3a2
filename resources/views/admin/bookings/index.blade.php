@extends('layouts.admin')
@section('title', 'Bookings')
@section('page_title', 'Booking Management')
@section('top_actions')
    <a href="{{ route('admin.bookings.export') }}" class="adm-btn adm-btn-outline adm-btn-sm"><i class="fa-solid fa-download"></i> Export CSV</a>
@endsection
@section('content')
<form class="adm-filters" method="GET">
    <select name="status" class="adm-form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">All Status</option>
        @foreach(['pending','confirmed','cancelled','completed'] as $s)
            <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
    <select name="payment_status" class="adm-form-control" style="width:auto;" onchange="this.form.submit()">
        <option value="">All Payments</option>
        @foreach(['pending','paid','refunded'] as $p)
            <option value="{{ $p }}" @selected(request('payment_status')===$p)>{{ ucfirst($p) }}</option>
        @endforeach
    </select>
</form>
<div class="adm-card"><div class="adm-card-body">
<table class="adm-table">
<thead><tr><th>Client</th><th>Tour</th><th>Date</th><th>Guests</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
<tbody>
@forelse($bookings as $b)
<tr>
    <td><strong>{{ $b->customer_name }}</strong><br><small>{{ $b->customer_email }}</small></td>
    <td>{{ $b->tour?->title ?? $b->dayTour?->title ?? 'Custom' }}</td>
    <td>{{ $b->travel_date?->format('d M Y') ?? 'Flexible' }}</td>
    <td>{{ $b->guests_count }}</td>
    <td><span class="adm-badge adm-badge-{{ $b->status }}">{{ ucfirst($b->status) }}</span></td>
    <td><span class="adm-badge adm-badge-{{ $b->payment_status ?? 'pending' }}">{{ ucfirst($b->payment_status ?? 'pending') }}</span></td>
    <td><a href="{{ route('admin.bookings.show', $b) }}" class="adm-btn adm-btn-outline adm-btn-sm">View</a></td>
</tr>
@empty
<tr><td colspan="7" class="adm-empty">No bookings found.</td></tr>
@endforelse
</tbody></table>
<div class="adm-pagination">{{ $bookings->links() }}</div>
</div></div>
@endsection
