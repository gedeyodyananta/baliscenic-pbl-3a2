@props(['type' => 'info', 'message' => '', 'detail' => null])

<div class="site-notice" data-site-notice data-type="{{ $type }}">
    <span class="site-notice__icon" aria-hidden="true">
        <svg data-icon="success" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="m9 12 2 2 4-4" /></svg>
        <svg data-icon="error" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="m15 9-6 6" /><path d="m9 9 6 6" /></svg>
        <svg data-icon="warning" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" /><path d="M12 9v4" /><path d="M12 17h.01" /></svg>
        <svg data-icon="info" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="M12 16v-4" /><path d="M12 8h.01" /></svg>
    </span>
    <div class="site-notice__copy">
        <p data-notice-message>{{ $message }}</p>
        <span class="site-notice__detail" data-notice-detail @if(blank($detail)) hidden @endif>{{ $detail }}</span>
    </div>
    <button class="site-notice__close" type="button" data-dismiss-notice aria-label="{{ __('app.toast_close') }}" hidden>
        <span aria-hidden="true">&times;</span>
    </button>
    <div class="site-notice__progress" data-notice-progress hidden aria-hidden="true">
        <div class="site-notice__progress-fill"></div>
    </div>
</div>
