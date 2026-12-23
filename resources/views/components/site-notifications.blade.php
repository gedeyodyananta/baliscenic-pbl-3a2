@props(['showRoutineFeedback' => true])

@php
    $successDetail = session()->pull('notification_detail');
    $flashTypes = ['success' => 'success', 'status' => 'info', 'warning' => 'warning', 'info' => 'info', 'error' => 'error'];
@endphp

<section class="site-notices" data-site-notices aria-label="{{ __('app.nav_notifications') }}">
    <div class="site-notices__items" data-notice-items>
        @foreach($flashTypes as $key => $type)
            @php
                $message = session()->pull($key);
            @endphp
            @if(is_string($message) && filled($message) && ($showRoutineFeedback || in_array($type, ['warning', 'error'], true)))
                <x-site-notice :type="$type" :message="$message" :detail="$key === 'success' ? $successDetail : null" />
            @endif
        @endforeach
    </div>
    <div class="site-notices__live" role="status" aria-atomic="true" data-notice-live="polite"></div>
    <div class="site-notices__live" role="alert" aria-atomic="true" data-notice-live="assertive"></div>
    <template data-notice-template><x-site-notice /></template>
</section>

<script src="{{ asset('js/notifications.js') }}?v={{ hash_file('sha256', public_path('js/notifications.js')) }}" defer></script>
