@props(['status', 'pendingConfirmation' => false])

@php
    use App\Models\Booking;

    $tone = $pendingConfirmation ? Booking::STATUS_AWAITING_VERIFICATION : $status;
    $icon = match ($tone) {
        Booking::STATUS_AWAITING_PAYMENT => 'fa-clock',
        Booking::STATUS_AWAITING_VERIFICATION => 'fa-hourglass-half',
        Booking::STATUS_PAID, Booking::STATUS_COMPLETED => 'fa-circle-check',
        Booking::STATUS_CANCELLED => 'fa-circle-xmark',
        Booking::STATUS_EXPIRED => 'fa-hourglass-end',
        default => 'fa-circle-info',
    };
    $label = match (true) {
        $pendingConfirmation => __('app.booking_badge_pending_confirmation'),
        $status === Booking::STATUS_AWAITING_PAYMENT => __('app.booking_badge_awaiting_payment'),
        $status === Booking::STATUS_EXPIRED => __('app.booking_badge_expired'),
        default => Booking::statusLabel($status),
    };
    $color = $tone === Booking::STATUS_EXPIRED ? '#414943' : Booking::statusColor($tone);
@endphp

<span {{ $attributes->class('booking-status-badge') }}
      style="--status-color: {{ $color }}; --status-bg: {{ Booking::statusBg($tone) }};">
    <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
    <span>{{ $label }}</span>
</span>
