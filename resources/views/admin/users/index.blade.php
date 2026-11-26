@extends('layouts.admin')
@section('title', 'Users')
@section('page_title', 'User Management')
@section('top_actions')
    <a href="{{ route('admin.users.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Add User</a>
@endsection
@section('content')
<div class="adm-card"><div class="adm-card-body">
<table class="adm-table">
<thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Active</th><th>Actions</th></tr></thead>
<tbody>
@foreach($users as $u)
<tr>
    <td><strong>{{ $u->name }}</strong></td>
    <td>{{ $u->email }}</td>
    <td>{{ ucfirst(str_replace('_', ' ', $u->role)) }}</td>
    <td>{{ $u->is_active ? 'Yes' : 'No' }}</td>
    <td><div class="adm-actions">
        <a href="{{ route('admin.users.edit', $u) }}" class="adm-btn adm-btn-outline adm-btn-sm">Edit</a>
        @if($u->id !== auth()->id())
        <form action="{{ route('admin.users.destroy', $u) }}" method="POST" onsubmit="admConfirmSubmit(event, 'Hapus akun admin ini? Tindakan ini tidak dapat dibatalkan.', 'Hapus Akun')">@csrf @method('DELETE')<button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button></form>
        @endif
    </div></td>
</tr>
@endforeach
</tbody></table>
</div></div>
@endsection
