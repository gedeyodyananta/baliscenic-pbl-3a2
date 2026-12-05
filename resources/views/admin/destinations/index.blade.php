@extends('layouts.admin')
@section('title', 'Destinations')
@section('page_title', 'Destinations')
@section('top_actions')
    <a href="{{ route('admin.destinations.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Add Destination</a>
@endsection
@section('content')
<div class="adm-card"><div class="adm-card-body">
@if($destinations->isEmpty())
    <div class="adm-empty">No destinations in database yet. Public site still uses config destinations. <a href="{{ route('admin.destinations.create') }}">Add one</a>.</div>
@else
<div class="adm-table-wrap">
<table class="adm-table">
<thead><tr><th>Name</th><th>Region</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
@foreach($destinations as $d)
<tr>
    <td><strong>{{ $d->name }}</strong></td>
    <td>{{ $d->region ?? '—' }}</td>
    <td><span class="adm-badge adm-badge-{{ $d->status }}">{{ ucfirst($d->status) }}</span></td>
    <td><div class="adm-actions">
        <a href="{{ route('admin.destinations.edit', $d) }}" class="adm-btn adm-btn-outline adm-btn-sm">Edit</a>
        <form action="{{ route('admin.destinations.destroy', $d) }}" method="POST" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button></form>
    </div></td>
</tr>
@endforeach
</tbody></table>
</div>
@endif
</div></div>
@endsection
