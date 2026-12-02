@if((session('logout_notice') && session('success')) || $isBookingCreatedToast)
    <div class="logout-toast{{ $isBookingCreatedToast ? ' logout-toast--booking' : '' }}" data-logout-toast role="status" aria-live="polite" aria-atomic="true">
        @if($isBookingCreatedToast)
            <p class="logout-toast__message logout-toast__message--stacked">
                <strong>{{ session('success') }}</strong>
                <span>{{ __('app.booking_created_success_body') }}</span>
            </p>
        @else
            <p class="logout-toast__message">{{ session('success') }}</p>
        @endif
        <button class="logout-toast__close" type="button" data-dismiss-logout-toast
                aria-label="{{ $isBookingCreatedToast ? __('app.booking_created_toast_close') : __('app.logout_toast_close') }}">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
