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
    <div class="adm-form-group"><label>Name *</label><input name="name" class="adm-form-control" required value="{{ old('name', $user->name) }}"></div>
    <div class="adm-form-group"><label>Email *</label><input type="email" name="email" class="adm-form-control" required value="{{ old('email', $user->email) }}"></div>
    <div class="adm-form-group"><label>Role *</label>
        <select name="role" class="adm-form-control">
            @foreach(['super_admin'=>'Super Admin','admin'=>'Admin','editor'=>'Editor'] as $val=>$label)
                @if(auth()->user()->role === 'super_admin' || $val !== 'super_admin')
                    <option value="{{ $val }}" @selected(old('role', $user->role ?? 'editor')===$val)>{{ $label }}</option>
                @endif
            @endforeach
        </select>
    </div>
    <div class="adm-form-group"><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))> Active</label></div>
    <div class="adm-form-group"><label>Password {{ $user->exists ? '(leave blank to keep)' : '*' }}</label><input type="password" name="password" class="adm-form-control adm-password-input" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" {{ $user->exists ? '' : 'required' }}></div>
    <div class="adm-form-group"><label>Confirm Password</label><input type="password" name="password_confirmation" class="adm-form-control adm-password-input" autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false"></div>
</div>
<div style="margin-top:20px;display:flex;gap:10px;"><button class="adm-btn adm-btn-primary">Save User</button><a href="{{ route('admin.users.index') }}" class="adm-btn adm-btn-outline">Cancel</a></div>
</div></div></form>
@endsection
