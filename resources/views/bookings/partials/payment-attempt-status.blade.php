@php
    [$label, $tone] = match (true) {
        $attempt->status === 'paid' => ['paid', 'success'],
        $attempt->status === 'pending' => ['pending', 'pending'],
        $attempt->status === 'failed',
        $attempt->status === 'cancelled' && in_array($attempt->transaction_status, ['deny', 'failure'], true) => ['failed', 'error'],
        $attempt->status === 'cancelled' => ['cancelled', 'error'],
        $attempt->status === 'expired' => ['expired', 'neutral'],
        default => ['unknown', 'neutral'],
    };
@endphp
<x-badge :variant="$tone" class="bk-payment-status--{{ $tone }}">{{ __('app.payment_attempt_'.$label) }}</x-badge>
