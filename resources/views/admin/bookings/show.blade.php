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
                <p><strong>Subtotal:</strong> Rp {{ number_format($booking->subtotal_amount, 0, ',', '.') }}</p>
                <p><strong>Voucher Discount:</strong> Rp {{ number_format($booking->discount_amount, 0, ',', '.') }}@if($booking->voucher) ({{ $booking->voucher->code }})@endif</p>
                <p><strong>Destination Revenue (90% of subtotal):</strong> Rp {{ number_format($booking->destination_revenue_amount, 0, ',', '.') }}</p>
                <p><strong>Bali Scenic Commission:</strong> Rp {{ number_format($booking->commission_amount, 0, ',', '.') }}</p>
                <p><strong>Total Amount:</strong> <strong style="color:var(--adm-primary);font-size:16px;">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong></p>
                <p><strong>Payment Deadline:</strong> {{ $booking->payment_deadline?->timezone(\App\Support\BaliTime::TIMEZONE)->format('d M Y H:i') ?? '-' }}</p>
                @if($booking->refund_issued)
                    <p><strong>Refund Status:</strong> <span style="color:#065f46;font-weight:600;">Issued</span>@if($booking->refunded_at) ({{ $booking->refunded_at->timezone(\App\Support\BaliTime::TIMEZONE)->format('d M Y H:i') }})@endif</p>
                @endif
                @if($booking->reason)
                    <p style="margin-bottom:0;"><strong>Reason / Notes:</strong> {{ $booking->reason }}</p>
                @endif
            </div>
        </div>

        {{-- Payment Attempts --}}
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
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Discount:</strong> Rp {{ number_format($attempt->discount_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Destination Revenue:</strong> Rp {{ number_format($attempt->destination_revenue_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Commission:</strong> Rp {{ number_format($attempt->commission_amount, 0, ',', '.') }}</p>
                    <p style="margin:0 0 4px;font-size:13px;"><strong>Status:</strong> {{ $attempt->transaction_status ?? $attempt->status }}</p>
                    @if($attempt->reconciliation_issue)
                        <p><strong>{{ __('app.booking_payment_reconciliation.label') }}</strong> {{ __('app.booking_payment_reconciliation.'.$attempt->reconciliation_issue) }}</p>
                    @endif
                    <p style="margin:0;font-size:13px;"><strong>Paid At:</strong> {{ $attempt->settlement_time?->format('d M Y H:i') ?? '-' }}</p>
                    @if($attempt->status === 'pending' || $attempt->reconciliation_issue !== null)
                        @php
                            $canManuallyResolve = $attempt->status === 'pending'
                                && $attempt->snap_token === null
                                && $attempt->transaction_id === null
                                && ($attempt->reconciliation_issue !== null
                                    || $booking->status !== \App\Models\Booking::STATUS_AWAITING_PAYMENT
                                    || $attempt->created_at->lt(now()->subHours(24)));
                        @endphp
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;">
                            <form method="POST" action="{{ route('admin.bookings.attempts.verify', [$booking->id, $attempt->id]) }}">
                                @csrf
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-primary">Verify with Midtrans</button>
                            </form>
                            @if($canManuallyResolve)
                                <form method="POST" action="{{ route('admin.bookings.attempts.resolve', [$booking->id, $attempt->id]) }}">
                                    @csrf
                                    <button type="submit" class="adm-btn adm-btn-sm adm-btn-outline" onclick="admConfirmSubmit(event, 'Mark this unresolved attempt as failed? Only do this after confirming in Midtrans that no payment exists.', 'Mark Failed')">Mark Attempt Failed</button>
                                </form>
                            @endif
                        </div>
                    @endif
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
                @if($booking->refund_issued)
                    <small style="display:block;margin-top:4px;color:#065f46;font-weight:600;">
                        Refund issued{{ $booking->refunded_at ? ' (' . $booking->refunded_at->timezone(\App\Support\BaliTime::TIMEZONE)->format('d M Y H:i') . ')' : '' }}
                    </small>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.bookings.status', $booking->id) }}">
                @csrf
                <div class="adm-form-group">
                    <label for="booking-status">New Status</label>
                    @php
                        $statusOptions = $booking->allowedAdminStatuses();
                        $selectedStatus = old('status', $booking->status);
                        $canRecordRefund = $booking->isRefundEligible();
                    @endphp
                    <select id="booking-status" name="status" class="adm-form-control">
                        @foreach($statusOptions as $s)
                            <option value="{{ $s }}" @selected($selectedStatus === $s)>{{ \App\Models\Booking::statusLabel($s) }}</option>
                        @endforeach
                    </select>
                    <small class="adm-field-help">A booking can be marked completed only after payment is verified.</small>
                </div>
                @if($canRecordRefund)
                <div id="booking-refund-group" class="adm-form-group" @if($selectedStatus !== \App\Models\Booking::STATUS_CANCELLED) hidden @endif>
                    <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;font-weight:500;">
                        @if($booking->refund_issued)
                            <input type="hidden" name="refund_issued" value="1">
                            <input type="checkbox" checked disabled style="margin-top:3px;">
                        @else
                            <input type="checkbox" id="booking-refund-issued" name="refund_issued" value="1" @checked(old('refund_issued')) style="margin-top:3px;">
                        @endif
                        <span>Refund issued manually via Midtrans</span>
                    </label>
                    <small class="adm-field-help">
                        @if($booking->refund_issued)
                            Refund recorded{{ $booking->refunded_at ? ' on ' . $booking->refunded_at->timezone(\App\Support\BaliTime::TIMEZONE)->format('d M Y H:i') : '' }}.
                        @else
                            Check this only after issuing the refund in Midtrans Dashboard.
                        @endif
                    </small>
                </div>
                @endif
                <div class="adm-form-group">
                    <label for="booking-reason">Reason / Notes (optional)</label>
                    <textarea id="booking-reason" name="reason" class="adm-form-control" rows="3">{{ old('reason', $booking->reason) }}</textarea>
                </div>
                <button type="submit" class="adm-btn adm-btn-primary" style="width:100%;">Update Booking</button>
            </form>
            @if($canRecordRefund)
            <script>
                (function () {
                    const statusSelect = document.getElementById('booking-status');
                    const refundGroup = document.getElementById('booking-refund-group');
                    if (!statusSelect || !refundGroup) return;
                    const syncRefundVisibility = function () {
                        refundGroup.hidden = statusSelect.value !== '{{ \App\Models\Booking::STATUS_CANCELLED }}';
                    };
                    statusSelect.addEventListener('change', syncRefundVisibility);
                    syncRefundVisibility();
                })();
            </script>
            @endif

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
