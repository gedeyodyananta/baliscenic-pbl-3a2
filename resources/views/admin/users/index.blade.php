@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('customer_management.'.($administrators ? 'administrators' : 'list')))
@section('page_title', __('customer_management.'.($administrators ? 'administrators' : 'list')))
@section('top_actions')
    @if($administrators)
        <a href="{{ route('admin.users.index') }}" class="adm-btn adm-btn-outline adm-btn-sm">{{ __('customer_management.back') }}</a>
        <a href="{{ route('admin.users.create') }}" class="adm-btn adm-btn-gold adm-btn-sm">{{ __('customer_management.add_admin') }}</a>
    @else
        <a href="{{ route('admin.users.administrators') }}" class="adm-btn adm-btn-outline adm-btn-sm">{{ __('customer_management.administrators') }}</a>
    @endif
@endsection

@section('content')
<div class="bk-table-panel customer-directory">
    <form method="GET" class="bk-filter-bar">
        <div class="bk-search-wrap">
            <i class="fa-solid fa-magnifying-glass bk-search-icon" aria-hidden="true"></i>
            <input type="search" name="search" class="bk-search-input"
                   placeholder="{{ __('customer_management.search') }}"
                   aria-label="{{ __('customer_management.search') }}"
                   value="{{ request('search') }}">
        </div>
        <button type="submit" class="bk-filter-btn" aria-label="{{ __('customer_management.submit_search') }}">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        </button>
        @if(request()->filled('search'))
            <a href="{{ route($administrators ? 'admin.users.administrators' : 'admin.users.index') }}" class="bk-filter-btn bk-filter-btn--clear" aria-label="{{ __('customer_management.clear') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </a>
        @endif
    </form>

    <div class="bk-table-wrap adm-priority-list">
        <table class="bk-table" role="table">
            <thead>
                <tr>
                    @foreach(['name', 'email', 'status', 'actions'] as $column)
                        <th scope="col" @class(['customer-email-column' => $column === 'email'])>{{ __('customer_management.'.$column) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr class="bk-row">
                        <td>
                            <div class="bk-visitor-name">{{ $u->name }}</div>
                            @if($u->username)
                                <div class="bk-visitor-email">{{ '@'.$u->username }}</div>
                            @endif
                            <div class="bk-visitor-email customer-email-inline">{{ $u->email }}</div>
                        </td>
                        <td class="customer-email-column">{{ $u->email ?? '—' }}</td>
                        <td>{{ __('customer_management.'.($u->is_active ? 'active' : 'inactive')) }}</td>
                        <td>
                            <div class="adm-actions">
                                @if($administrators)
                                    <a href="{{ route('admin.users.edit', $u) }}" class="adm-btn adm-btn-outline adm-btn-sm">{{ __('customer_management.edit_admin') }}</a>
                                    @if($u->id !== auth()->id())
                                        <form action="{{ route('admin.users.destroy', $u) }}" method="POST"
                                              data-confirm="{{ __('customer_management.delete_confirm') }}" data-delete="{{ __('customer_management.delete') }}"
                                              onsubmit="admConfirmSubmit(event, this.dataset.confirm, this.dataset.delete)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">{{ __('customer_management.delete') }}</button>
                                        </form>
                                    @endif
                                @else
                                    <a href="{{ route('admin.users.details', $u) }}" class="adm-btn adm-btn-outline adm-btn-sm">{{ __('customer_management.view_details') }}</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">{{ __('customer_management.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('admin.partials.pagination', ['paginator' => $users])
</div>
@endsection
