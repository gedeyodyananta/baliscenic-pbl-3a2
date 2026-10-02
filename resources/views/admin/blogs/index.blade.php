@extends('layouts.admin')
@section('title', 'Blog')
@section('page_title', 'Blog Articles')
@section('top_actions')
    <a href="{{ route('admin.blogs.create') }}" class="adm-btn adm-btn-gold adm-btn-sm"><i class="fa-solid fa-plus"></i> Add Article</a>
@endsection
@section('content')
<div class="adm-card"><div class="adm-card-body">
<table class="adm-table">
<thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Published</th><th>Actions</th></tr></thead>
<tbody>
@forelse($blogs as $blog)
<tr>
    <td><strong>{{ $blog->title }}</strong></td>
    <td>{{ $blog->category }}</td>
    <td><span class="adm-badge adm-badge-{{ $blog->status }}">{{ ucfirst($blog->status) }}</span></td>
    <td>{{ $blog->published_at?->format('d M Y') ?? '—' }}</td>
    <td><div class="adm-actions">
        <a href="{{ route('admin.blogs.edit', $blog) }}" class="adm-btn adm-btn-outline adm-btn-sm">Edit</a>
        <form action="{{ route('admin.blogs.toggle-status', $blog) }}" method="POST">@csrf<button class="adm-btn adm-btn-primary adm-btn-sm">Publish/Unpublish</button></form>
        <form action="{{ route('admin.blogs.destroy', $blog) }}" method="POST" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button></form>
    </div></td>
</tr>
@empty
<tr><td colspan="5" class="adm-empty">No blog articles yet.</td></tr>
@endforelse
</tbody></table>
<div class="adm-pagination">{{ $blogs->links() }}</div>
</div></div>
@endsection
