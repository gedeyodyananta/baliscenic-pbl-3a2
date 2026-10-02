@extends('layouts.admin')
@section('title', 'Booking #' . $booking->id)
@section('page_title', 'Booking Details')

@section('content')
<div class="adm-grid-2">
    <div class="adm-card" style="padding:24px;">
        <h3 style="margin-top:0;color:var(--adm-primary);font-family:'Playfair Display',serif;">Client Information</h3>
        <p><strong>Name:</strong> {{ $booking->customer_name }}</p>
        <p><strong>Email:</strong> <a href="mailto:{{ $booking->customer_email }}">{{ $booking->customer_email }}</a></p>
        <p><strong>Phone:</strong> {{ $booking->customer_phone }}</p>
        @if($booking->country)<p><strong>Country:</strong> {{ $booking->country }}</p>@endif
        <p><strong>Type:</strong> {{ ucfirst(str_replace('_', ' ', $booking->booking_type)) }}</p>
        <p><strong>Tour:</strong> {{ $booking->tour?->title ?? $booking->dayTour?->title ?? 'Custom Itinerary' }}</p>
        <p><strong>Travel Date:</strong> {{ $booking->travel_date?->format('d M Y') ?? 'Flexible' }}</p>
        <p><strong>Guests:</strong> {{ $booking->guests_count }}</p>
        @if($booking->special_requirements)
            <p><strong>Requirements:</strong><br>{!! nl2br(e($booking->special_requirements)) !!}</p>
        @endif
    </div>

    <div class="adm-card" style="padding:24px;">
        <h3 style="margin-top:0;color:var(--adm-primary);font-family:'Playfair Display',serif;">Manage Booking</h3>
        <form action="{{ route('admin.bookings.status', $booking) }}" method="POST">
            @csrf
            <div class="adm-form-group">
                <label>Booking Status</label>
                <select name="status" class="adm-form-control">
                    @foreach(['pending','confirmed','cancelled','completed'] as $s)
                        <option value="{{ $s }}" @selected($booking->status===$s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-form-group">
                <label>Payment Status</label>
                <select name="payment_status" class="adm-form-control">
                    @foreach(['pending','paid','refunded'] as $p)
                        <option value="{{ $p }}" @selected(($booking->payment_status ?? 'pending')===$p)>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-form-group">
                <label>Admin Notes</label>
                <textarea name="admin_notes" class="adm-form-control" rows="4">{{ old('admin_notes', $booking->admin_notes) }}</textarea>
            </div>
            <button type="submit" class="adm-btn adm-btn-primary">Update Booking</button>
        </form>
        @if($booking->customer_email)
            <a href="mailto:{{ $booking->customer_email }}?subject=Avondora Travels Booking #{{ $booking->id }}" class="adm-btn adm-btn-gold adm-btn-sm" style="margin-top:12px;">
                <i class="fa-solid fa-reply"></i> Email Client
            </a>
        @endif
    </div>
</div>
<a href="{{ route('admin.bookings.index') }}" class="adm-btn adm-btn-outline">← Back to Bookings</a>
@endsection
