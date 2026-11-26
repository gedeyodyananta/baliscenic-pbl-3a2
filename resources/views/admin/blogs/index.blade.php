@extends('layouts.admin')
@section('title', 'Informations')
@section('page_title', 'Informations — Berita & Artikel Wisata')
@section('top_actions')
    <a href="{{ route('admin.blogs.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Tambah Informasi</a>
@endsection
@section('content')
@if(session('success'))
<div class="adm-alert adm-alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
@endif

<div class="adm-card"><div class="adm-card-body">
<table class="adm-table">
<thead><tr><th>Judul Informasi</th><th>Kategori</th><th>Status</th><th>Tanggal Publikasi</th><th>Aksi</th></tr></thead>
<tbody>
@forelse($blogs as $blog)
<tr>
    <td><strong>{{ $blog->title }}</strong><br><small style="color:var(--adm-muted);">{{ \Illuminate\Support\Str::limit($blog->excerpt, 70) }}</small></td>
    <td>{{ $blog->category ?: 'Umum' }}</td>
    <td><span class="adm-badge adm-badge-{{ $blog->status }}">{{ ucfirst($blog->status) }}</span></td>
    <td>{{ $blog->published_at?->format('d M Y') ?? '—' }}</td>
    <td><div class="adm-actions">
        <a href="{{ route('admin.blogs.edit', $blog) }}" class="adm-btn adm-btn-outline adm-btn-sm"><i class="fa-solid fa-pencil"></i> Edit</a>
        <form action="{{ route('admin.blogs.toggle-status', $blog) }}" method="POST">@csrf<button class="adm-btn adm-btn-primary adm-btn-sm">{{ $blog->status === 'published' ? 'Unpublish' : 'Publish' }}</button></form>
        <form action="{{ route('admin.blogs.destroy', $blog) }}" method="POST" onsubmit="admConfirmSubmit(event, 'Hapus informasi ini? Informasi yang dihapus tidak dapat dikembalikan.', 'Hapus Informasi')">@csrf @method('DELETE')<button class="adm-btn adm-btn-danger adm-btn-sm"><i class="fa-solid fa-trash"></i></button></form>
    </div></td>
</tr>
@empty
<tr><td colspan="5" class="adm-empty">No blog articles yet.</td></tr>
@endforelse
</tbody></table>
<div class="adm-pagination">{{ $blogs->links() }}</div>
</div></div>
@endsection
