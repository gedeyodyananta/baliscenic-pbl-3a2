@extends('layouts.admin')
@section('title', $user->exists ? 'Edit User' : 'Add User')
@section('page_title', $user->exists ? 'Edit User' : 'Add User')
@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Configure user account details, role assignment, and access status.</p>
    </div>
</div>

<form action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" method="POST">
@csrf @if($user->exists) @method('PUT') @endif
<div class="adm-card">
<div class="adm-card-head"><h3>User Account Details</h3></div>
<div class="adm-card-body padded">
<div class="adm-form-grid">
    <div class="adm-form-group">
        <label for="name">Name *</label>
        <input id="name" name="name" class="adm-form-control" required value="{{ old('name', $user->name) }}">
    </div>
    <div class="adm-form-group">
        <label for="email">Email *</label>
        <input id="email" type="email" name="email" class="adm-form-control" required value="{{ old('email', $user->email) }}">
    </div>
    <div class="adm-form-group">
        <label for="role">Role *</label>
        <select id="role" name="role" class="adm-form-control" required>
            @foreach(\App\Models\User::ROLES as $roleOption)
                <option value="{{ $roleOption }}" @selected(old('role', $user->role ?? \App\Models\User::ROLE_CUSTOMER) === $roleOption)>{{ ucfirst($roleOption) }}</option>
            @endforeach
        </select>
        @error('role')
            <p class="adm-field-error">{{ $message }}</p>
        @enderror
    </div>
    <div class="adm-form-group">
        <label><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> Active</label>
    </div>
    <div class="adm-form-group">
        <label for="password">Password {{ $user->exists ? '(leave blank to keep)' : '*' }}</label>
        <input id="password" type="password" name="password" class="adm-form-control adm-password-input" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" {{ $user->exists ? '' : 'required' }}>
    </div>
    <div class="adm-form-group">
        <label for="password_confirmation">Confirm Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="adm-form-control adm-password-input" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false">
    </div>
</div>
<div style="margin-top:20px;display:flex;gap:10px;"><button type="submit" class="adm-btn adm-btn-primary">Save User</button><a href="{{ route('admin.users.index') }}" class="adm-btn adm-btn-outline">Cancel</a></div>
</div></div></form>
@endsection
