@extends('layouts.admin')
@section('title', $blog->exists ? 'Edit Informasi' : 'Tambah Informasi')
@section('page_title', $blog->exists ? 'Edit Informasi' : 'Tambah Informasi')
@section('content')
<form action="{{ $blog->exists ? route('admin.blogs.update', $blog) : route('admin.blogs.store') }}" method="POST" enctype="multipart/form-data">
@csrf @if($blog->exists) @method('PUT') @endif
<div class="adm-card" style="padding:24px;">
<div class="adm-form-grid">
    <div class="adm-form-group full"><label>Judul *</label><input name="title" class="adm-form-control" required value="{{ old('title', $blog->title) }}"></div>
    @php
        $selectedCategory = old('category', $blog->category ?? 'Berita Wisata');
        $categories = ['Berita Wisata', 'Panduan Perjalanan', 'Destinasi', 'Tips Wisata', 'Event & Festival'];
    @endphp
    <div class="adm-form-group"><label>Kategori</label>
        <select name="category" class="adm-form-control" required>
            @if($selectedCategory && !in_array($selectedCategory, $categories, true))
                <option value="{{ $selectedCategory }}" selected>{{ $selectedCategory }}</option>
            @endif
            @foreach($categories as $category)
                <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
            @endforeach
        </select>
    </div>
    <div class="adm-form-group"><label>Status</label><select name="status" class="adm-form-control"><option value="draft" @selected(old('status', $blog->status ?? 'draft')==='draft')>Draft</option><option value="published" @selected(old('status', $blog->status)==='published')>Published</option></select></div>
    <div class="adm-form-group full"><label>Ringkasan</label><textarea name="excerpt" class="adm-form-control" rows="2" maxlength="500">{{ old('excerpt', $blog->excerpt) }}</textarea></div>
    <div class="adm-form-group full"><label>Isi Informasi</label><textarea name="content" class="adm-form-control" rows="12">{{ old('content', $blog->content) }}</textarea></div>
    <div class="adm-form-group"><label>Gambar Sampul</label><input type="file" name="cover_image_upload" class="adm-form-control" accept="image/*"></div>
    <div class="adm-form-group"><label>Path Gambar Sampul</label><input name="cover_image_path" class="adm-form-control" value="{{ old('cover_image_path', $blog->cover_image) }}" placeholder="images/..."></div>
</div>
<div style="margin-top:20px;display:flex;gap:10px;"><button class="adm-btn adm-btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Informasi</button><a href="{{ route('admin.blogs.index') }}" class="adm-btn adm-btn-outline">Batal</a></div>
</div></form>
@endsection
