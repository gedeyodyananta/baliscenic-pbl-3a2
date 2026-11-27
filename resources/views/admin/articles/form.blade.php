@extends('layouts.admin')
@section('title', $article->exists ? 'Edit Article' : 'New Article')
@section('page_title', $article->exists ? 'Edit Article' : 'New Article')

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Manage bilingual (EN / ID) article content, cover image, and publication status.</p>
    </div>
</div>

@include('admin.partials.flash')

<form method="POST"
      action="{{ $article->exists ? route('admin.articles.update', $article->id) : route('admin.articles.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($article->exists) @method('PUT') @endif

    <div class="adm-grid-2" style="gap:20px;margin-bottom:20px;">
        <div class="adm-card">
            <div class="adm-card-head"><h3>English Content</h3></div>
            <div class="adm-card-body padded">

            <div class="adm-form-group">
                <label for="title_en">Title (EN)</label>
                <input type="text" id="title_en" name="title_en" class="adm-form-control" value="{{ old('title_en', $article->title_en) }}">
            </div>

            <div class="adm-form-group">
                <label for="category_en">Category (EN)</label>
                <input type="text" id="category_en" name="category_en" class="adm-form-control" value="{{ old('category_en', $article->category_en ?? 'Travel Tips') }}">
            </div>

            <div class="adm-form-group">
                <label for="excerpt_en">Excerpt (EN)</label>
                <textarea id="excerpt_en" name="excerpt_en" class="adm-form-control" rows="3">{{ old('excerpt_en', $article->excerpt_en) }}</textarea>
            </div>

            <div class="adm-form-group">
                <label for="content_en">Content HTML (EN)</label>
                <textarea id="content_en" name="content_en" class="adm-form-control" rows="8">{{ old('content_en', $article->content_en) }}</textarea>
            </div>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Indonesian Content</h3></div>
            <div class="adm-card-body padded">

            <div class="adm-form-group">
                <label for="title_id">Title (ID)</label>
                <input type="text" id="title_id" name="title_id" class="adm-form-control" value="{{ old('title_id', $article->title_id) }}">
            </div>

            <div class="adm-form-group">
                <label for="category_id">Category (ID)</label>
                <input type="text" id="category_id" name="category_id" class="adm-form-control" value="{{ old('category_id', $article->category_id ?? 'Tips Perjalanan') }}">
            </div>

            <div class="adm-form-group">
                <label for="excerpt_id">Excerpt (ID)</label>
                <textarea id="excerpt_id" name="excerpt_id" class="adm-form-control" rows="3">{{ old('excerpt_id', $article->excerpt_id) }}</textarea>
            </div>

            <div class="adm-form-group">
                <label for="content_id">Content HTML (ID)</label>
                <textarea id="content_id" name="content_id" class="adm-form-control" rows="8">{{ old('content_id', $article->content_id) }}</textarea>
            </div>
            </div>
        </div>
    </div>

    <div class="adm-card" style="margin-bottom:20px;">
        <div class="adm-card-head"><h3>Publishing &amp; Media</h3></div>
        <div class="adm-card-body padded">

        <div class="adm-grid-2" style="gap:16px;">
            <div class="adm-form-group">
                <label for="slug">Slug (optional)</label>
                <input type="text" id="slug" name="slug" class="adm-form-control" value="{{ old('slug', $article->slug) }}" placeholder="auto-generated-from-title">
            </div>

            <div class="adm-form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="adm-form-control" required>
                    <option value="{{ \App\Models\Article::STATUS_DRAFT }}" @selected(old('status', $article->status ?? 'draft') === \App\Models\Article::STATUS_DRAFT)>Draft</option>
                    <option value="{{ \App\Models\Article::STATUS_PUBLISHED }}" @selected(old('status', $article->status) === \App\Models\Article::STATUS_PUBLISHED)>Published</option>
                </select>
            </div>

            <div class="adm-form-group">
                <label for="published_at">Published At (optional)</label>
                <input type="datetime-local" id="published_at" name="published_at" class="adm-form-control"
                       value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}">
            </div>

            <div class="adm-form-group">
                <label for="is_important" style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" id="is_important" name="is_important" value="1"
                           @checked((bool) old('is_important', $article->is_important))>
                    <span>Show under important visitor information</span>
                </label>
            </div>

            <div class="adm-form-group">
                <label for="cover_image">Cover Image (JPG, PNG, WEBP, max 4MB)</label>
                <input type="file" id="cover_image" name="cover_image" class="adm-form-control" accept="image/jpeg,image/png,image/webp">
                @if($article->cover_image)
                    <div style="margin-top:8px;">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($article->cover_image) }}" alt="Current cover" style="max-height:80px;border-radius:8px;">
                    </div>
                @endif
            </div>
        </div>
        <div style="margin-top:16px;display:flex;gap:12px;">
            <button type="submit" class="adm-btn adm-btn-primary">Save Article</button>
            <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-outline">Cancel</a>
        </div>
        </div>
    </div>
</form>
@endsection
