@php
    $progressSteps = [
        1 => app()->getLocale() === 'id' ? 'Pemesanan' : 'Booking',
        2 => app()->getLocale() === 'id' ? 'Pembayaran' : 'Payment',
        3 => 'E-ticket',
    ];
@endphp

<nav class="booking-progress" id="booking-progress" aria-label="{{ app()->getLocale() === 'id' ? 'Tahapan pemesanan' : 'Booking steps' }}">
    <ol class="booking-progress__list">
        @foreach($progressSteps as $stepNumber => $stepLabel)
            @php
                $stepClass = $stepNumber < $currentStep
                    ? 'booking-progress__item--complete'
                    : ($stepNumber === $currentStep ? 'booking-progress__item--current' : '');
            @endphp
            <li class="booking-progress__item {{ $stepClass }}" @if($stepNumber === $currentStep) aria-current="step" @endif>
                <span class="booking-progress__mark" aria-hidden="true">
                    @if($stepNumber < $currentStep)
                        <i class="fa-solid fa-check"></i>
                    @else
                        {{ $stepNumber }}
                    @endif
                </span>
                <span class="booking-progress__label">{{ $stepLabel }}</span>
            </li>
        @endforeach
    </ol>
</nav>
