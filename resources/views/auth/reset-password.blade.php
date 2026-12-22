@extends('layouts.auth')

@section('title', __('app.password_reset_new_title') . ' | Bali Scenic')
@section('meta_description', __('app.password_reset_new_subtitle'))

@section('content')
<x-auth-shell :back-href="route('login')"
              :back-label="__('app.password_reset_back_to_login')"
              :back-form="true"
              :title="__('app.password_reset_new_title')"
              :subtitle="__('app.password_reset_new_subtitle')">

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-[14px] max-[639px]:gap-3" novalidate data-confirm-unsaved>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-form.field variant="auth" for="email" :label="__('app.login_email')"
                          :error="$errors->first('email')" error-id="email-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-envelope"
                              type="email" id="email" name="email" :value="old('email', $email)"
                              placeholder="email@example.com" autocomplete="email"
                              aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('email') ? 'email-error' : null"
                              :autofocus="$errors->has('email')"
                              required />
            </x-form.field>

            <x-form.field variant="auth" for="password" :label="__('app.password_reset_new_password')"
                          :error="$errors->first('password')" error-id="password-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-lock" :password-toggle="true"
                              type="password" id="password" name="password" autocomplete="new-password"
                              aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('password') ? 'password-error' : null"
                              :autofocus="!$errors->has('email') && !$errors->has('password_confirmation')"
                              required />
            </x-form.field>

            <x-form.field variant="auth" for="password_confirmation" :label="__('app.password_reset_confirm_password')"
                          :error="$errors->first('password_confirmation')" error-id="password-confirmation-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-lock" :password-toggle="true"
                              type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                              aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('password_confirmation') ? 'password-confirmation-error' : null"
                              :autofocus="$errors->has('password_confirmation')"
                              required />
            </x-form.field>

            <x-button type="submit" variant="auth">
                {{ __('app.password_reset_save') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </x-button>
        </form>
</x-auth-shell>
@endsection
