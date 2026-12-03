@php
    $progressSteps = [
        1 => __('app.booking_progress_booking'),
        2 => __('app.booking_progress_payment'),
        3 => __('app.booking_progress_ticket'),
    ];
@endphp

<nav class="booking-progress" id="booking-progress" aria-label="{{ __('app.booking_progress_label') }}">
    <ol class="booking-progress__list" role="list">
        @foreach($progressSteps as $stepNumber => $stepLabel)
            @php
                $state = match (true) {
                    ($allStepsComplete ?? false), $currentStep !== null && $stepNumber < $currentStep => 'complete',
                    ($ended ?? false) && $stepNumber === 1 => 'complete',
                    $ended ?? false => 'ended',
                    $stepNumber === $currentStep => 'current',
                    default => 'upcoming',
                };
            @endphp
            <li class="booking-progress__item booking-progress__item--{{ $state }}" @if($state === 'current') aria-current="step" @endif>
                <span class="booking-progress__mark" aria-hidden="true">
                    @if($state === 'complete')
                        <i class="fa-solid fa-check"></i>
                    @elseif($state === 'ended')
                        <i class="fa-solid fa-minus"></i>
                    @else
                        {{ $stepNumber }}
                    @endif
                </span>
                <span class="booking-progress__label">{{ $stepLabel }}</span>
                <span class="sr-only">, {{ __('app.booking_progress_'.$state) }}</span>
            </li>
        @endforeach
    </ol>
</nav>
