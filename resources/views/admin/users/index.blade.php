@extends('layouts.admin')
@section('document_lang', app()->getLocale())
@section('title', __('customer_management.list'))
@section('page_title', __('customer_management.list'))

@section('content')
<div class="bk-table-panel customer-directory">
    <form method="GET" action="{{ route('admin.users.index') }}" class="bk-filter-bar">
        <div class="bk-search-wrap">
            <i class="fa-solid fa-magnifying-glass bk-search-icon" aria-hidden="true"></i>
            <input type="search" name="search" class="bk-search-input"
                   placeholder="{{ __('customer_management.search') }}"
                   aria-label="{{ __('customer_management.search') }}"
                   value="{{ request('search') }}">
        </div>
        <button type="submit" class="bk-filter-btn" aria-label="{{ __('customer_management.submit_search') }}">
            {{ __('customer_management.submit_search') }}
        </button>
        @if(request()->filled('search'))
            <a href="{{ route('admin.users.index') }}" class="bk-filter-btn bk-filter-btn--clear" aria-label="{{ __('customer_management.clear') }}">
                {{ __('customer_management.clear') }}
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
                                <a href="{{ route('admin.users.details', $u) }}" class="adm-btn adm-btn-outline adm-btn-sm">{{ __('customer_management.view_details') }}</a>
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
