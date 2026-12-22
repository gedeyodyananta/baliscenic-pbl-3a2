@extends('layouts.app')
@section('title', __('app.account_password') . ' | Bali Scenic')

@section('content')
<x-account-shell active="password" class="usr-profile-password-page">
            @include('user.profile._page-heading', [
                'title' => __('app.account_password'),
                'description' => __('app.account_password_description'),
                'backUrl' => route('profile.index'),
                'backLabel' => __('app.back'),
            ])

            <x-card aria-labelledby="usr-account-page-title">

                <form method="POST" action="{{ route('profile.password.update') }}" class="flex flex-col gap-[18px]" data-confirm-unsaved>
                    @csrf

                    <x-form.field variant="account" for="current_password" :label="__('app.account_current_password')"
                                  :error="$errors->first('current_password')" error-id="current-password-feedback" error-role="alert">
                        <x-form.input variant="account" type="password" id="current_password" name="current_password"
                                      autocomplete="current-password" required
                                      aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}"
                                      :aria-describedby="$errors->has('current_password') ? 'current-password-feedback' : null"
                                      :autofocus="$errors->has('current_password')" />
                    </x-form.field>

                    <x-form.field variant="account" for="password" :label="__('app.account_new_password')"
                                  :error="$errors->first('password')" error-id="new-password-error">
                        <x-form.input variant="account" type="password" id="password" name="password"
                                      :placeholder="__('app.account_password_minimum')"
                                      autocomplete="new-password" required
                                      aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                      :aria-describedby="$errors->has('password') ? 'new-password-error' : null" />
                    </x-form.field>

                    <x-form.field variant="account" for="password_confirmation" :label="__('app.account_confirm_password')">
                        <x-form.input variant="account" type="password" id="password_confirmation" name="password_confirmation"
                                      autocomplete="new-password" required />
                    </x-form.field>

                    <div class="flex gap-3 pt-2 max-[760px]:flex-col max-[760px]:[&>*]:w-full">
                        <x-button type="submit" variant="primary">{{ __('app.account_update_password') }}</x-button>
                    </div>
                </form>
            </x-card>
</x-account-shell>
@endsection
