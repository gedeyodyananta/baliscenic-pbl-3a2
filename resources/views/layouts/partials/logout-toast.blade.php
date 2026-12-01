@if(session('logout_notice') && session('success'))
    <div class="logout-toast" data-logout-toast role="status" aria-live="polite" aria-atomic="true">
        <p class="logout-toast__message">{{ session('success') }}</p>
        <button class="logout-toast__close" type="button" data-dismiss-logout-toast
                aria-label="{{ __('app.logout_toast_close') }}">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif
