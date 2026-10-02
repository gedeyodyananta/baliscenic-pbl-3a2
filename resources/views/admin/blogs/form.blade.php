@extends('layouts.admin')
@section('title', $blog->exists ? 'Edit Article' : 'Add Article')
@section('page_title', $blog->exists ? 'Edit Article' : 'Add Article')
@section('content')
<form action="{{ $blog->exists ? route('admin.blogs.update', $blog) : route('admin.blogs.store') }}" method="POST" enctype="multipart/form-data">
@csrf @if($blog->exists) @method('PUT') @endif
<div class="adm-card" style="padding:24px;">
<div class="adm-form-grid">
    <div class="adm-form-group full"><label>Title *</label><input name="title" class="adm-form-control" required value="{{ old('title', $blog->title) }}"></div>
    <div class="adm-form-group"><label>Category</label><input name="category" class="adm-form-control" value="{{ old('category', $blog->category ?? 'Travel Tips') }}"></div>
    <div class="adm-form-group"><label>Status</label><select name="status" class="adm-form-control"><option value="draft" @selected(old('status', $blog->status ?? 'draft')==='draft')>Draft</option><option value="published" @selected(old('status', $blog->status)==='published')>Published</option></select></div>
    <div class="adm-form-group full"><label>Excerpt</label><textarea name="excerpt" class="adm-form-control" rows="2">{{ old('excerpt', $blog->excerpt) }}</textarea></div>
    <div class="adm-form-group full"><label>Content</label><textarea name="content" class="adm-form-control" rows="10">{{ old('content', $blog->content) }}</textarea></div>
    <div class="adm-form-group"><label>Cover Upload</label><input type="file" name="cover_image_upload" class="adm-form-control" accept="image/*"></div>
    <div class="adm-form-group"><label>Cover Path</label><input name="cover_image_path" class="adm-form-control" value="{{ old('cover_image_path', $blog->cover_image) }}" placeholder="images/..."></div>
</div>
<div style="margin-top:20px;display:flex;gap:10px;"><button class="adm-btn adm-btn-primary">Save Article</button><a href="{{ route('admin.blogs.index') }}" class="adm-btn adm-btn-outline">Cancel</a></div>
</div></form>
@endsection
