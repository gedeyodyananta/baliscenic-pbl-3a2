@extends('layouts.admin')
@section('title', 'Day Tours')
@section('page_title', 'Day Tours')
@section('top_actions')
    <a href="{{ route('admin.day-tours.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Add Day Tour</a>
@endsection
@section('content')
<div class="adm-card"><div class="adm-card-body">
<table class="adm-table">
<thead><tr><th>Title</th><th>Destination</th><th>Price</th><th>Duration</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
@foreach($dayTours as $dt)
<tr>
    <td><strong>{{ $dt->title }}</strong></td>
    <td>{{ $dt->destination }}</td>
    <td>${{ number_format($dt->price, 2) }}</td>
    <td>{{ $dt->duration }}</td>
    <td><span class="adm-badge adm-badge-{{ $dt->status ?? 'published' }}">{{ ucfirst($dt->status ?? 'published') }}</span></td>
    <td><div class="adm-actions">
        <a href="{{ route('admin.day-tours.edit', $dt) }}" class="adm-btn adm-btn-outline adm-btn-sm">Edit</a>
        <form action="{{ route('admin.day-tours.toggle-status', $dt) }}" method="POST">@csrf<button class="adm-btn adm-btn-primary adm-btn-sm">Toggle</button></form>
        <form action="{{ route('admin.day-tours.destroy', $dt) }}" method="POST" onsubmit="admConfirmSubmit(event, 'Hapus tur harian ini? Data yang dihapus tidak dapat dikembalikan.', 'Hapus Tur')">@csrf @method('DELETE')<button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button></form>
    </div></td>
</tr>
@endforeach
</tbody></table>
</div></div>
@endsection
