@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('customer_management.'.($user->exists ? 'edit_admin' : 'add_admin')))
@section('page_title', __('customer_management.'.($user->exists ? 'edit_admin' : 'add_admin')))
@section('content')
<form action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST">
@csrf @if($user->exists) @method('PUT') @endif
<input type="hidden" name="role" value="{{ \App\Models\User::ROLE_ADMIN }}">
<div class="adm-card">
<div class="adm-card-body padded">
<div class="adm-form-grid">
    <div class="adm-form-group">
        <label for="name">{{ __('customer_management.name') }} *</label>
        <input id="name" name="name" class="adm-form-control" required value="{{ old('name', $user->name) }}">
    </div>
    <div class="adm-form-group">
        <label for="email">{{ __('customer_management.email') }} *</label>
        <input id="email" type="email" name="email" class="adm-form-control" required value="{{ old('email', $user->email) }}">
    </div>
    <div class="adm-form-group">
        <label for="username">{{ __('customer_management.username') }}</label>
        <input id="username" name="username" class="adm-form-control" value="{{ old('username', $user->username) }}">
    </div>
    <div class="adm-form-group">
        <label><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> {{ __('customer_management.active') }}</label>
    </div>
    <div class="adm-form-group">
        <label for="password">{{ __('customer_management.password') }} {{ $user->exists ? '' : '*' }}</label>
        @if($user->exists)<p>{{ __('customer_management.keep_password') }}</p>@endif
        <input id="password" type="password" name="password" class="adm-form-control adm-password-input" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" {{ $user->exists ? '' : 'required' }}>
    </div>
    <div class="adm-form-group">
        <label for="password_confirmation">{{ __('customer_management.password_confirmation') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="adm-form-control adm-password-input" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false">
    </div>
</div>
<div class="sf-status"><button type="submit" class="adm-btn adm-btn-primary">{{ __('customer_management.save') }}</button><a href="{{ route('admin.users.administrators') }}" class="adm-btn adm-btn-outline">{{ __('customer_management.cancel') }}</a></div>
</div></div></form>
@endsection
