@extends('layouts.auth')

@section('title', __('app.password_reset_request_title') . ' | Bali Scenic')
@section('meta_description', __('app.password_reset_request_subtitle'))

@section('content')
<x-auth-shell :back-href="route('login')"
              :back-label="__('app.password_reset_back_to_login')"
              :title="__('app.password_reset_request_title')"
              :subtitle="__('app.password_reset_request_subtitle')">

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-[14px] max-[639px]:gap-3" novalidate>
            @csrf

            <x-form.field variant="auth" for="email" :label="__('app.login_email')"
                          :error="$errors->first('email')" error-id="email-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-envelope"
                              type="email" id="email" name="email" :value="old('email')"
                              placeholder="email@example.com" autocomplete="email"
                              aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('email') ? 'email-error' : null"
                              required autofocus />
            </x-form.field>

            <x-button type="submit" variant="auth">
                {{ __('app.password_reset_send_link') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </x-button>
        </form>
</x-auth-shell>
@endsection
