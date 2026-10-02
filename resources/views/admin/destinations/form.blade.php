@extends('layouts.admin')
@section('title', $destination->exists ? 'Edit Destination' : 'Add Destination')
@section('page_title', $destination->exists ? 'Edit Destination' : 'Add Destination')
@section('content')
<form action="{{ $destination->exists ? route('admin.destinations.update', $destination) : route('admin.destinations.store') }}" method="POST" enctype="multipart/form-data">
@csrf @if($destination->exists) @method('PUT') @endif
<div class="adm-card" style="padding:24px;">
<div class="adm-form-grid">
    <div class="adm-form-group"><label>Name *</label><input name="name" class="adm-form-control" required value="{{ old('name', $destination->name) }}"></div>
    <div class="adm-form-group"><label>Region</label><input name="region" class="adm-form-control" value="{{ old('region', $destination->region) }}"></div>
    <div class="adm-form-group full"><label>Description</label><textarea name="description" class="adm-form-control" rows="4">{{ old('description', $destination->description) }}</textarea></div>
    <div class="adm-form-group full"><label>Highlights (one per line)</label><textarea name="highlights_text" class="adm-form-control" rows="3">{{ old('highlights_text', implode("\n", $destination->highlights ?? [])) }}</textarea></div>
    <div class="adm-form-group full"><label>Map Embed URL</label><input name="map_embed" class="adm-form-control" value="{{ old('map_embed', $destination->map_embed) }}"></div>
    <div class="adm-form-group"><label>Cover Upload</label><input type="file" name="cover_image" class="adm-form-control" accept="image/*"></div>
    <div class="adm-form-group"><label>Image Path</label><input name="image_path" class="adm-form-control" value="{{ old('image_path', $destination->image_path) }}"></div>
    <div class="adm-form-group"><label>Status</label><select name="status" class="adm-form-control"><option value="published" @selected(old('status', $destination->status ?? 'published')==='published')>Published</option><option value="draft" @selected(old('status', $destination->status)==='draft')>Draft</option></select></div>
</div>
<div style="margin-top:20px;display:flex;gap:10px;"><button class="adm-btn adm-btn-primary">Save</button><a href="{{ route('admin.destinations.index') }}" class="adm-btn adm-btn-outline">Cancel</a></div>
</div></form>
@endsection
