@extends('layouts.app')
@section('title', __('app.account_password') . ' | Bali Scenic')
@section('styles')
<link rel="stylesheet" href="{{ asset('css/customer-area.css') }}">
@endsection

@section('content')
<section class="usr-section usr-account-page usr-profile-password-page">
    <div class="container usr-wrap">

        @include('user.profile._sidebar', ['active' => 'password'])

        <div class="usr-main">
            @include('user.profile._page-heading', [
                'title' => __('app.account_password'),
                'description' => __('app.account_password_description'),
            ])

            <div class="usr-card" aria-labelledby="usr-account-page-title">

                @if(session('success'))
                    <div class="usr-alert usr-alert-success">
                        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
                    </div>
                @endif
                @if(session('error'))
                    <div class="usr-alert usr-alert-error" id="current-password-feedback" role="alert">
                        <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i> {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="usr-alert usr-alert-error" role="alert">
                        <ul>
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.password.update') }}" class="usr-form">
                    @csrf

                    <div class="usr-form-group">
                        <label for="current_password">{{ __('app.account_current_password') }}</label>
                        <input type="password" id="current_password" name="current_password"
                               autocomplete="current-password" required
                               aria-invalid="{{ $errors->has('current_password') || session()->has('error') ? 'true' : 'false' }}"
                               @if(session()->has('error')) aria-describedby="current-password-feedback"
                               @elseif($errors->has('current_password')) aria-describedby="current-password-error" @endif
                               @if(session()->has('error') || $errors->has('current_password')) autofocus @endif>
                        @error('current_password')<span class="usr-error" id="current-password-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="password">{{ __('app.account_new_password') }}</label>
                        <input type="password" id="password" name="password"
                               placeholder="{{ __('app.account_password_minimum') }}"
                               autocomplete="new-password" required
                               aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                               @if($errors->has('password')) aria-describedby="new-password-error" @endif>
                        @error('password')<span class="usr-error" id="new-password-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="usr-form-group">
                        <label for="password_confirmation">{{ __('app.account_confirm_password') }}</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               autocomplete="new-password" required>
                    </div>

                    <div class="usr-form-actions">
                        <button type="submit" class="btn btn-gold">{{ __('app.account_update_password') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
