@extends('layouts.admin')
@section('title', 'Users')
@section('page_title', 'User Management')
@section('top_actions')
    <a href="{{ route('admin.users.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Add User</a>
@endsection
@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Manage administrator and customer accounts, roles, and active status.</p>
    </div>
</div>

<div class="bk-table-panel">
    <form method="GET" class="bk-filter-bar">
        <div class="bk-search-wrap">
            <i class="fa-solid fa-magnifying-glass bk-search-icon"></i>
            <input type="text" name="search" class="bk-search-input"
                   placeholder="Search name, username, or email..."
                   aria-label="Search users"
                   value="{{ request('search') }}">
        </div>

        <div class="bk-filter-select-wrap">
            <i class="fa-solid fa-user-shield" style="color:var(--adm-muted);font-size:12px;"></i>
            <select name="role" class="bk-filter-select" aria-label="Filter users by role" onchange="this.form.submit()">
                <option value="">All Roles</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="customer" @selected(request('role') === 'customer')>Customer</option>
            </select>
        </div>

        <button type="submit" class="bk-filter-btn" title="Search" aria-label="Apply user filters">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
        @if(request()->hasAny(['search', 'role']))
            <a href="{{ route('admin.users.index') }}" class="bk-filter-btn bk-filter-btn--clear" title="Clear filters" aria-label="Clear user filters">
                <i class="fa-solid fa-xmark"></i>
            </a>
        @endif
    </form>

    <div class="bk-table-wrap">
        <table class="bk-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr class="bk-row">
                    <td>
                        <div class="bk-visitor-name">{{ $u->name }}</div>
                        @if($u->username)
                            <div class="bk-visitor-email">{{ '@' . $u->username }}</div>
                        @endif
                    </td>
                    <td>{{ $u->email ?? '-' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $u->role)) }}</td>
                    <td>
                        <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                            background:{{ $u->is_active ? '#dcfce7' : '#fee2e2' }};
                            color:{{ $u->is_active ? '#15803d' : '#991b1b' }};">
                            {{ $u->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <div class="adm-actions">
                            <a href="{{ route('admin.users.edit', $u) }}" class="adm-btn adm-btn-outline adm-btn-sm">Edit</a>
                            @if($u->id !== auth()->id())
                                <form action="{{ route('admin.users.destroy', $u) }}" method="POST" onsubmit="admConfirmSubmit(event, 'Delete this user?', 'Delete')" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Delete</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align:center;padding:40px;color:var(--adm-text-muted);">No users found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div style="padding:16px 20px;border-top:1px solid var(--adm-border);">
            @include('admin.partials.pagination', ['paginator' => $users])
        </div>
    @endif
</div>
@endsection
