@extends('layouts.admin')
@section('title', $dayTour->exists ? 'Edit Day Tour' : 'Add Day Tour')
@section('page_title', $dayTour->exists ? 'Edit Day Tour' : 'Add Day Tour')
@section('content')
<form action="{{ $dayTour->exists ? route('admin.day-tours.update', $dayTour) : route('admin.day-tours.store') }}" method="POST" enctype="multipart/form-data">
@csrf @if($dayTour->exists) @method('PUT') @endif
<div class="adm-card" style="padding:24px;">
<div class="adm-form-grid">
    <div class="adm-form-group full"><label>Title *</label><input name="title" class="adm-form-control" required value="{{ old('title', $dayTour->title) }}"></div>
    <div class="adm-form-group"><label>Price *</label><input type="number" step="0.01" name="price" class="adm-form-control" required value="{{ old('price', $dayTour->price) }}"></div>
    <div class="adm-form-group"><label>Duration *</label><input name="duration" class="adm-form-control" required value="{{ old('duration', $dayTour->duration ?? '1 Day') }}"></div>
    <div class="adm-form-group"><label>Category *</label><input name="category" class="adm-form-control" required value="{{ old('category', $dayTour->category) }}"></div>
    <div class="adm-form-group"><label>Destination</label><input name="destination" class="adm-form-control" value="{{ old('destination', $dayTour->destination) }}"></div>
    <div class="adm-form-group"><label>Status</label><select name="status" class="adm-form-control"><option value="published" @selected(old('status', $dayTour->status ?? 'published')==='published')>Published</option><option value="draft" @selected(old('status', $dayTour->status)==='draft')>Draft</option></select></div>
    <div class="adm-form-group full"><label>Description *</label><textarea name="description" class="adm-form-control" rows="5" required>{{ old('description', $dayTour->description) }}</textarea></div>
    <div class="adm-form-group full"><label>Highlights (one per line)</label><textarea name="highlights_text" class="adm-form-control" rows="3">{{ old('highlights_text', implode("\n", $dayTour->highlights ?? [])) }}</textarea></div>
    <div class="adm-form-group full"><label>Gallery (one path per line)</label><textarea name="gallery_text" class="adm-form-control" rows="3">{{ old('gallery_text', implode("\n", $dayTour->gallery ?? [])) }}</textarea></div>
    <div class="adm-form-group full"><label>Schedule (time|title|description per line)</label><textarea name="schedule_text" class="adm-form-control" rows="4">@php
echo old('schedule_text', collect($dayTour->schedule ?? [])->map(fn ($r) => implode('|', [$r['time'] ?? '', $r['title'] ?? '', $r['text'] ?? '']))->implode("\n"));
@endphp</textarea></div>
    <div class="adm-form-group full"><label>Inclusions (one per line)</label><textarea name="inclusions_list_text" class="adm-form-control" rows="3">{{ old('inclusions_list_text', implode("\n", $dayTour->inclusions_list ?? [])) }}</textarea></div>
    <div class="adm-form-group full"><label>Exclusions (one per line)</label><textarea name="exclusions_list_text" class="adm-form-control" rows="3">{{ old('exclusions_list_text', implode("\n", $dayTour->exclusions_list ?? [])) }}</textarea></div>
    <div class="adm-form-group full"><label>Reviews (name|rating|text per line)</label><textarea name="reviews_text" class="adm-form-control" rows="3">@php
echo old('reviews_text', collect($dayTour->reviews_data ?? [])->map(fn ($r) => implode('|', [$r['name'] ?? '', $r['rating'] ?? 5, $r['text'] ?? '']))->implode("\n"));
@endphp</textarea></div>
    <div class="adm-form-group"><label>Cover Upload</label><input type="file" name="cover_image" class="adm-form-control" accept="image/*"></div>
    <div class="adm-form-group"><label>Image Path</label><input name="image_path" class="adm-form-control" value="{{ old('image_path', $dayTour->image_path) }}"></div>
</div>
<div style="margin-top:20px;display:flex;gap:10px;"><button class="adm-btn adm-btn-primary">Save</button><a href="{{ route('admin.day-tours.index') }}" class="adm-btn adm-btn-outline">Cancel</a></div>
</div></form>
@endsection
