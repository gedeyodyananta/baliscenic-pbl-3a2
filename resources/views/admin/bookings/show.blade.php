@extends('layouts.admin')
@section('title', 'Booking ' . $booking->booking_code)
@section('page_title', 'Booking Detail')

@section('top_actions')
    <a href="{{ route('admin.bookings.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Bookings
    </a>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Booking <strong>{{ $booking->booking_code }}</strong> — Customer details, visit schedule, Midtrans payment attempts, and booking status.</p>
    </div>
</div>

<div class="adm-grid-2" style="gap:20px;">
    {{-- Left Column: Customer & Trip Info --}}
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="adm-card">
            <div class="adm-card-head"><h3>Customer Information</h3></div>
            <div class="adm-card-body padded">
                <p><strong>Booking Code:</strong> {{ $booking->booking_code }}</p>
                <p><strong>Name:</strong> {{ $booking->customer_name }}</p>
                <p><strong>Email:</strong> <a href="mailto:{{ $booking->email }}">{{ $booking->email }}</a></p>
                <p><strong>Phone:</strong> {{ $booking->phone ?? '-' }}</p>
                <p><strong>Address:</strong> {{ $booking->address ?? '-' }}</p>
                <p style="margin-bottom:0;"><strong>Account:</strong> {{ $booking->user?->name ?? '-' }}</p>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Trip Details</h3></div>
            <div class="adm-card-body padded">
                <p><strong>Destination:</strong> {{ $booking->destination?->name ?? '-' }}</p>
                <p><strong>Visit Date:</strong> {{ $booking->visit_date->format('d M Y') }}</p>
                <p><strong>Ticket Quantity:</strong> {{ $booking->ticket_quantity }}</p>
                <p><strong>Total Amount:</strong> <strong style="color:var(--adm-primary);font-size:16px;">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong></p>
                <p><strong>Payment Deadline:</strong> {{ $booking->payment_deadline?->format('d M Y H:i') ?? '-' }}</p>
                @if($booking->reason)
                    <p style="margin-bottom:0;"><strong>Reason / Notes:</strong> {{ $booking->reason }}</p>
                @endif
            </div>
        </div>

        {{-- Payment Attempts (Read-only) --}}
        @if($booking->paymentAttempts->count())
        <div class="adm-card">
            <div class="adm-card-head"><h3>Payment Attempts</h3></div>
            <div class="adm-card-body padded">
                @foreach($booking->paymentAttempts as $attempt)
                <div style="padding:14px;border:1px solid var(--adm-border);border-radius:8px;margin-bottom:12px;">
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Booking Code:</strong> {{ $booking->booking_code }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Order ID:</strong> {{ $attempt->order_id }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Transaction ID:</strong> {{ $attempt->transaction_id ?? '-' }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Method:</strong> {{ $attempt->payment_type ?? '-' }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Amount:</strong> Rp {{ number_format($attempt->gross_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Status:</strong> {{ $attempt->transaction_status ?? $attempt->status }}</p>
                    <p style="margin:0;font-size:13px;"><strong>Paid At:</strong> {{ $attempt->settlement_time?->format('d M Y H:i') ?? '-' }}</p>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Review --}}
        @if($booking->review)
        <div class="adm-card">
            <div class="adm-card-head"><h3>Review</h3></div>
            <div class="adm-card-body padded">
                <p><strong>Destination:</strong> {{ $booking->review->destination?->name ?? '-' }}</p>
                <div style="display:flex;gap:3px;margin:4px 0 10px;">
                    @for($i=1;$i<=5;$i++)
                        <i class="fa-solid fa-star" style="color:{{ $i <= $booking->review->rating ? '#f59e0b' : '#d1d5db' }};"></i>
                    @endfor
                </div>
                <p>{{ $booking->review->comment ?? '-' }}</p>
                <small>Status: <strong>{{ ucfirst($booking->review->status) }}</strong></small>
            </div>
        </div>
        @endif
    </div>

    {{-- Right Column: Manage Booking --}}
    <div>
        <div class="adm-card" style="padding:24px;position:sticky;top:90px;">
            <h3 style="margin-top:0;color:var(--adm-primary);font-family:var(--adm-font-serif);">Manage Booking</h3>
            <div style="margin-bottom:16px;padding:12px;background:var(--adm-bg);border-radius:8px;text-align:center;">
                <small style="color:var(--adm-text-muted);display:block;margin-bottom:4px;">Current Status</small>
                <strong style="font-size:14px;">{{ \App\Models\Booking::statusLabel($booking->status) }}</strong>
            </div>
            <form method="POST" action="{{ route('admin.bookings.status', $booking->id) }}">
                @csrf
                <div class="adm-form-group">
                    <label for="booking-status">New Status</label>
                    <select id="booking-status" name="status" class="adm-form-control">
                        @foreach(array_filter(\App\Models\Booking::allStatuses(), fn ($s) => $s !== \App\Models\Booking::STATUS_PAID) as $s)
                            <option value="{{ $s }}" @selected($booking->status === $s)>{{ \App\Models\Booking::statusLabel($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="adm-form-group">
                    <label for="booking-reason">Reason / Notes (optional)</label>
                    <textarea id="booking-reason" name="reason" class="adm-form-control" rows="3">{{ $booking->reason }}</textarea>
                </div>
                <button type="submit" class="adm-btn adm-btn-primary" style="width:100%;">Update Booking</button>
            </form>

            @if($booking->email)
                <a href="mailto:{{ $booking->email }}?subject=Bali Scenic Booking {{ $booking->booking_code }}"
                   class="adm-btn adm-btn-gold adm-btn-sm" style="margin-top:12px;width:100%;justify-content:center;">
                    <i class="fa-solid fa-reply"></i> Email Client
                </a>
            @endif

            <hr style="margin:20px 0;border-color:var(--adm-border);">
            <a href="{{ route('admin.bookings.index') }}" style="font-size:13px;color:var(--adm-primary);">← Back to Bookings</a>
        </div>
    </div>
</div>
@endsection
