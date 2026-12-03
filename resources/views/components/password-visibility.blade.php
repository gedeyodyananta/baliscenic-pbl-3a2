@props(['target'])

<button type="button" class="auth-pw-toggle" data-password-visibility
        aria-controls="{{ $target }}" aria-pressed="false"
        aria-label="{{ __($target === 'password_confirmation' ? 'app.password_toggle_confirmation_label' : 'app.password_toggle_label') }}">
    <i class="fa-regular fa-eye" aria-hidden="true"></i>
</button>
