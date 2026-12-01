@extends('layouts.auth')

@section('title', __('app.password_reset_new_title') . ' | Bali Scenic')
@section('meta_description', __('app.password_reset_new_subtitle'))

@section('content')
<div class="auth-page"
     style="background-image: url('{{ asset('images/destinations/jatiluwih.webp') }}');">
    <div class="auth-card">
        <a href="{{ route('login') }}" class="auth-back">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            {{ __('app.password_reset_back_to_login') }}
        </a>

        <div class="auth-brand auth-brand-prominent">
            <x-brand-logo class="auth-brand-logo" width="128" height="60" />
        </div>

        <div class="auth-divider"></div>

        <div class="auth-heading">
            <h1 class="auth-title">{{ __('app.password_reset_new_title') }}</h1>
            <p class="auth-subtitle">{{ __('app.password_reset_new_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="auth-form" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="auth-field">
                <label for="email">{{ __('app.login_email') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-envelope auth-input-icon" aria-hidden="true"></i>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', $email) }}"
                           placeholder="email@example.com"
                           autocomplete="email"
                           aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                           @if ($errors->has('email')) aria-describedby="email-error" @endif
                           @if ($errors->has('email')) autofocus @endif
                           required>
                </div>
                @error('email')
                    <span id="email-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div class="auth-field">
                <label for="password">{{ __('app.password_reset_new_password') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
                    <input type="password"
                           id="password"
                           name="password"
                           autocomplete="new-password"
                           aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                           @if ($errors->has('password')) aria-describedby="password-error" @endif
                           @unless ($errors->has('email') || $errors->has('password_confirmation')) autofocus @endunless
                           required>
                    <button type="button"
                            class="auth-pw-toggle"
                            data-target="password"
                            aria-label="{{ __('app.password_toggle_label') }}">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password')
                    <span id="password-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <div class="auth-field">
                <label for="password_confirmation">{{ __('app.password_reset_confirm_password') }}</label>
                <div class="auth-input-wrap">
                    <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
                    <input type="password"
                           id="password_confirmation"
                           name="password_confirmation"
                           autocomplete="new-password"
                           aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                           @if ($errors->has('password_confirmation')) aria-describedby="password-confirmation-error" autofocus @endif
                           required>
                    <button type="button"
                            class="auth-pw-toggle"
                            data-target="password_confirmation"
                            aria-label="{{ __('app.password_toggle_label') }}">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password_confirmation')
                    <span id="password-confirmation-error" class="auth-error" role="alert">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="auth-btn">
                {{ __('app.password_reset_save') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <p class="auth-switch">
            <a href="{{ route('login') }}">{{ __('app.password_reset_back_to_login') }}</a>
        </p>
    </div>

    <div class="auth-quote">
        <p>"Bali always holds a story for you. Begin with one mindful step."</p>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.auth-pw-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(this.dataset.target);
            var icon = this.querySelector('i');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    });
})();
</script>
@endsection
