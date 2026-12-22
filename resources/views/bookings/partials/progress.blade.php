@php
    $progressSteps = [
        1 => __('app.booking_progress_booking'),
        2 => __('app.booking_progress_payment'),
        3 => __('app.booking_progress_ticket'),
    ];
@endphp

<nav class="max-w-[620px] mx-auto mb-9 max-[760px]:mb-7" id="booking-progress" aria-label="{{ __('app.booking_progress_label') }}">
    <ol class="grid grid-cols-3 list-none m-0 p-0" role="list">
        @foreach($progressSteps as $stepNumber => $stepLabel)
            @php
                $state = match (true) {
                    ($allStepsComplete ?? false), $currentStep !== null && $stepNumber < $currentStep => 'complete',
                    ($ended ?? false) && $stepNumber === 1 => 'complete',
                    $ended ?? false => 'ended',
                    $stepNumber === $currentStep => 'current',
                    default => 'upcoming',
                };
                $markCls = match ($state) {
                    'current', 'complete' => 'border-[var(--flow-forest)] bg-[var(--flow-forest)] text-white',
                    'ended' => 'border-[var(--flow-muted)] bg-[var(--flow-beige)] text-[var(--flow-muted)]',
                    default => 'border-[var(--flow-border)] bg-[var(--flow-ivory)] text-[var(--flow-muted)]',
                };
            @endphp
            <li class="booking-progress__item booking-progress__item--{{ $state }} relative flex min-w-0 flex-col items-center gap-2 text-center" @if($state === 'current') aria-current="step" @endif>
                <span class="relative z-[1] grid w-9 h-9 place-items-center border rounded-full text-[13px] font-bold {{ $markCls }}" aria-hidden="true">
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
