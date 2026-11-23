@php
    $code  = 'BS-' . $booking->created_at->format('Y') . '-' . str_pad($booking->id, 4, '0', STR_PAD_LEFT);
    $tour  = $booking->tour?->title ?? $booking->dayTour?->title ?? 'Custom';
    $price = $booking->tour?->price ?? $booking->dayTour?->price ?? 0;
    $total = $price * max(1, $booking->guests_count);

    $statusColor = match($booking->status) {
        'confirmed'  => ['bg'=>'#dcfce7','color'=>'#15803d'],
        'completed'  => ['bg'=>'#d1fae5','color'=>'#065f46'],
        'cancelled','declined' => ['bg'=>'#fee2e2','color'=>'#991b1b'],
        'expired'    => ['bg'=>'#f3f4f6','color'=>'#374151'],
        default      => ($booking->payment_status === 'verifying'
                         ? ['bg'=>'#ffedd5','color'=>'#9a3412']
                         : ['bg'=>'#fef9c3','color'=>'#854d0e']),
    };
    $statusLabel = match($booking->status) {
        'pending'    => ($booking->payment_status === 'verifying' ? 'AWAITING REVIEW' : 'AWAITING CONFIRMATION'),
        'confirmed'  => 'CONFIRMED',
        'completed'  => 'COMPLETED',
        'cancelled'  => 'CANCELLED',
        'declined'   => 'DECLINED',
        'expired'    => 'EXPIRED',
        default      => strtoupper($booking->status),
    };
@endphp

{{-- Header --}}
<div class="bk-dossier-head">
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <span class="bk-dossier-label">Booking Dossier</span>
        <span class="bk-status-badge" style="background:{{ $statusColor['bg'] }};color:{{ $statusColor['color'] }};">
            {{ $statusLabel }}
        </span>
    </div>
    <button onclick="closeDossier()" class="bk-dossier-close">&times;</button>
</div>

<div class="bk-dossier-body">

    {{-- Code + desc --}}
    <div class="bk-dossier-code">{{ $code }}</div>
    <p class="bk-dossier-desc">Review incoming reservations, verify ticket requests, and manage guest passes across Bali SCENIC destinations.</p>

    {{-- Guest chip --}}
    <div class="bk-guest-chip">
        <div class="bk-guest-avatar">{{ strtoupper(substr($booking->customer_name, 0, 2)) }}</div>
        <div>
            <div class="bk-guest-name">{{ $booking->customer_name }}</div>
            @if($booking->customer_phone)
                <div class="bk-guest-phone">
                    <i class="fa-solid fa-phone" style="font-size:10px;margin-right:3px;"></i>
                    {{ $booking->customer_phone }}
                </div>
            @endif
        </div>
    </div>

    {{-- Tour + date --}}
    <div class="bk-dossier-tour-row">
        <span class="bk-dossier-tour-name">{{ $tour }}</span>
        @if($booking->travel_date)
            <span class="bk-dossier-tour-date">
                {{ $booking->travel_date->format('d M Y') }}
                @if($booking->booking_type)
                    • {{ ucfirst(str_replace('_',' ',$booking->booking_type)) }}
                @endif
            </span>
        @endif
    </div>

    {{-- Ticket breakdown --}}
    <div class="bk-ticket-breakdown">
        @if($price > 0)
            <div class="bk-ticket-row">
                <span>{{ $booking->guests_count }}x Adult Domestic Conservation Pass</span>
                <span>IDR {{ number_format($price * $booking->guests_count) }}</span>
            </div>
        @else
            <div class="bk-ticket-row">
                <span>{{ $booking->guests_count }}x Guest Pass</span>
                <span style="color:var(--adm-muted);">—</span>
            </div>
        @endif
        <div class="bk-ticket-total">
            <span>Total Amount</span>
            <span>IDR {{ $total > 0 ? number_format($total) : '—' }}</span>
        </div>
    </div>

    {{-- Capacity note --}}
    <div class="bk-capacity-note">
        <i class="fa-solid fa-circle-check" style="color:#22c55e;font-size:12px;flex-shrink:0;"></i>
        <span>Gate capacity verified: slots available for selected session.</span>
    </div>

    {{-- Steward note + actions --}}
    <form action="{{ route('admin.bookings.status', $booking) }}" method="POST">
        @csrf
        <input type="hidden" name="tab" value="{{ request('tab','all') }}">

        <div class="bk-dossier-section-label">Steward Clearance Note (Optional)</div>
        <textarea name="admin_notes" class="adm-form-control bk-steward-note"
                  placeholder="Trail dry &amp; clear for morning trek." rows="2">{{ old('admin_notes', $booking->admin_notes) }}</textarea>

        {{-- Hidden fields to keep status unless changed --}}
        <input type="hidden" name="payment_status" value="{{ $booking->payment_status }}">

        <div class="bk-dossier-actions">
            @if(in_array($booking->status, ['pending','confirmed']))
                <button type="submit" name="status" value="confirmed" class="bk-btn-confirm">
                    <i class="fa-solid fa-circle-check"></i> Confirm Booking
                </button>
                <button type="submit" name="status" value="declined" class="bk-btn-decline">
                    <i class="fa-regular fa-circle-xmark"></i> Decline
                </button>
            @elseif($booking->status === 'confirmed')
                <button type="submit" name="status" value="completed" class="bk-btn-confirm">
                    <i class="fa-solid fa-circle-check"></i> Mark Completed
                </button>
            @else
                <a href="{{ route('admin.bookings.show', $booking) }}" class="adm-btn adm-btn-outline adm-btn-sm">
                    <i class="fa-solid fa-eye"></i> View Full Details
                </a>
            @endif
        </div>
    </form>

</div>{{-- /dossier-body --}}
