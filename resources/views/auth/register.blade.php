@extends('layouts.auth')

@section('title', __('app.register_title') . ' | Bali Scenic')
@section('meta_description', 'Create your Bali Scenic account to book tickets for Bali\'s natural sanctuaries.')

@section('content')

<x-auth-shell :back-href="route('home')"
              :back-label="app()->getLocale() === 'id' ? 'Kembali ke Beranda' : 'Back to Home'"
              :back-form="true"
              :title="__('app.register_title')"
              :subtitle="app()->getLocale() === 'id' ? 'Buat akun untuk memesan tiket ke destinasi alam Bali.' : 'Create an account to book tickets to Bali’s natural attractions.'">

        @if($errors->any())
            <x-alert variant="auth-error" role="alert">
                <i class="fa-solid fa-circle-xmark shrink-0 mt-px" aria-hidden="true"></i>
                <ul>
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- ── Form (all name/action/csrf preserved) ── --}}
        <form method="POST" action="{{ route('register.submit') }}" class="flex flex-col gap-[14px] max-[639px]:gap-3" novalidate data-confirm-unsaved @if($errors->any() && (old('name') || old('email'))) data-restored-draft @endif>
            @csrf

            {{-- Full name --}}
            <x-form.field variant="auth" for="name" :label="__('app.register_name')"
                          :error="$errors->first('name')" error-id="name-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-user"
                              type="text" id="name" name="name" :value="old('name')"
                              :placeholder="app()->getLocale() === 'id' ? 'Nama lengkap Anda' : 'Your full name'"
                              autocomplete="name"
                              aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('name') ? 'name-error' : null"
                              required autofocus />
            </x-form.field>

            {{-- Email --}}
            <x-form.field variant="auth" for="email" :label="__('app.register_email')"
                          :error="$errors->first('email')" error-id="email-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-envelope"
                              type="email" id="email" name="email" :value="old('email')"
                              placeholder="email@example.com" autocomplete="email"
                              aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('email') ? 'email-error' : null"
                              required />
            </x-form.field>

            {{-- Password --}}
            <x-form.field variant="auth" for="password" :label="__('app.register_password')"
                          :hint="__('app.register_password_requirement')" hint-id="password-requirement"
                          :error="$errors->first('password')" error-id="password-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-lock" :password-toggle="true"
                              type="password" id="password" name="password" autocomplete="new-password"
                              aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                              aria-describedby="password-requirement{{ $errors->has('password') ? ' password-error' : '' }}"
                              required />
            </x-form.field>

            {{-- Confirm password --}}
            <x-form.field variant="auth" for="password_confirmation" :label="__('app.register_confirm')"
                          :error="$errors->first('password_confirmation')" error-id="password_confirmation-error" error-role="alert">
                <x-form.input variant="auth" icon="fa-solid fa-lock" :password-toggle="true"
                              type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                              aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                              :aria-describedby="$errors->has('password_confirmation') ? 'password_confirmation-error' : null"
                              required />
            </x-form.field>

            {{-- Submit --}}
            <x-button type="submit" variant="auth">
                {{ __('app.register_btn') }}
                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </x-button>
        </form>

        {{-- Switch --}}
        <p class="text-center font-sans text-[13px] text-charcoal-muted mt-[18px] max-[639px]:mt-[14px] mb-0">
            {{ __('app.register_has_account') }}
            <a href="{{ route('login') }}" class="inline-flex items-center min-h-[24px] text-primary font-bold no-underline hover:underline">{{ __('app.register_login') }}</a>
        </p>
</x-auth-shell>
@endsection
