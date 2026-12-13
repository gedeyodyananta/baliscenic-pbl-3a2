@props(['type' => 'info', 'message' => '', 'detail' => null])

<div class="site-notice" data-site-notice data-type="{{ $type }}">
    <span class="site-notice__icon" aria-hidden="true">
        <i class="fa-solid fa-circle-check" data-icon="success"></i>
        <i class="fa-solid fa-circle-xmark" data-icon="error"></i>
        <i class="fa-solid fa-triangle-exclamation" data-icon="warning"></i>
        <i class="fa-solid fa-circle-info" data-icon="info"></i>
    </span>
    <div class="site-notice__copy">
        <p data-notice-message>{{ $message }}</p>
        <span class="site-notice__detail" data-notice-detail @if(blank($detail)) hidden @endif>{{ $detail }}</span>
    </div>
    <button class="site-notice__close" type="button" data-dismiss-notice aria-label="{{ __('app.toast_close') }}" hidden>
        <span aria-hidden="true">&times;</span>
    </button>
</div>
