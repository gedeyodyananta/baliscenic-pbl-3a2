@extends('layouts.admin')
@section('title', $article->exists ? 'Ubah Artikel' : 'Artikel Baru')
@section('page_title', $article->exists ? 'Ubah Artikel' : 'Artikel Baru')

@section('top_actions')
    <x-back-link :href="route('admin.articles.index')" class="adm-btn adm-btn-outline adm-btn-sm">Kembali ke artikel</x-back-link>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Kelola isi artikel dalam bahasa Indonesia dan Inggris, gambar sampul, serta status penerbitan.</p>
    </div>
</div>

<form method="POST" data-confirm-unsaved @if($errors->any()) data-restored-draft @endif
      action="{{ $article->exists ? route('admin.articles.update', $article->id) : route('admin.articles.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if($article->exists) @method('PUT') @endif

    <div class="adm-grid-2" style="gap:20px;margin-bottom:20px;">
        <div class="adm-card">
            <div class="adm-card-head"><h3>Konten bahasa Inggris</h3></div>
            <div class="adm-card-body padded">

            <div class="adm-form-group">
                <label for="title_en">Judul (bahasa Inggris)</label>
                <input type="text" id="title_en" name="title_en" class="adm-form-control" value="{{ old('title_en', $article->title_en) }}"
                       aria-invalid="{{ $errors->has('title_en') ? 'true' : 'false' }}" @error('title_en') aria-describedby="title_en-error" @enderror>
                @error('title_en') <p id="title_en-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="category_en">Kategori (bahasa Inggris)</label>
                <input type="text" id="category_en" name="category_en" class="adm-form-control" value="{{ old('category_en', $article->category_en ?? 'Travel Tips') }}"
                       aria-invalid="{{ $errors->has('category_en') ? 'true' : 'false' }}" @error('category_en') aria-describedby="category_en-error" @enderror>
                @error('category_en') <p id="category_en-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="excerpt_en">Ringkasan (bahasa Inggris)</label>
                <textarea id="excerpt_en" name="excerpt_en" class="adm-form-control" rows="3" aria-invalid="{{ $errors->has('excerpt_en') ? 'true' : 'false' }}" @error('excerpt_en') aria-describedby="excerpt_en-error" @enderror>{{ old('excerpt_en', $article->excerpt_en) }}</textarea>
                @error('excerpt_en') <p id="excerpt_en-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="content_en">Isi HTML (bahasa Inggris)</label>
                <p id="article-html-guide" class="adm-text-muted">Awali artikel dengan paragraf pengantar, lalu gunakan &lt;h2&gt; untuk judul setiap bagian dan &lt;h3&gt; untuk judul di dalam bagian. Masukkan gambar situs dari /images/ atau /storage/ dengan &lt;figure&gt;, &lt;img&gt; dan &lt;figcaption&gt;. Isi teks alternatif dan ukuran asli gambar.</p>
                <textarea id="content_en" name="content_en" class="adm-form-control" rows="8" aria-invalid="{{ $errors->has('content_en') ? 'true' : 'false' }}" @error('content_en') aria-describedby="content_en-error" @enderror>{{ old('content_en', $article->content_en) }}</textarea>
                @error('content_en') <p id="content_en-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Konten bahasa Indonesia</h3></div>
            <div class="adm-card-body padded">

            <div class="adm-form-group">
                <label for="title_id">Judul (bahasa Indonesia)</label>
                <input type="text" id="title_id" name="title_id" class="adm-form-control" value="{{ old('title_id', $article->title_id) }}"
                       aria-invalid="{{ $errors->has('title_id') ? 'true' : 'false' }}" @error('title_id') aria-describedby="title_id-error" @enderror>
                @error('title_id') <p id="title_id-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="category_id">Kategori (bahasa Indonesia)</label>
                <input type="text" id="category_id" name="category_id" class="adm-form-control" value="{{ old('category_id', $article->category_id ?? 'Tips Perjalanan') }}"
                       aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}" @error('category_id') aria-describedby="category_id-error" @enderror>
                @error('category_id') <p id="category_id-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="excerpt_id">Ringkasan (bahasa Indonesia)</label>
                <textarea id="excerpt_id" name="excerpt_id" class="adm-form-control" rows="3" aria-invalid="{{ $errors->has('excerpt_id') ? 'true' : 'false' }}" @error('excerpt_id') aria-describedby="excerpt_id-error" @enderror>{{ old('excerpt_id', $article->excerpt_id) }}</textarea>
                @error('excerpt_id') <p id="excerpt_id-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="content_id">Isi HTML (bahasa Indonesia)</label>
                <textarea id="content_id" name="content_id" class="adm-form-control" rows="8" aria-invalid="{{ $errors->has('content_id') ? 'true' : 'false' }}" @error('content_id') aria-describedby="content_id-error" @enderror>{{ old('content_id', $article->content_id) }}</textarea>
                @error('content_id') <p id="content_id-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>
            </div>
        </div>
    </div>

    <div class="adm-card" style="margin-bottom:20px;">
        <div class="adm-card-head"><h3>Penerbitan dan media</h3></div>
        <div class="adm-card-body padded">

        <div class="adm-grid-2" style="gap:16px;">
            <div class="adm-form-group">
                <label for="slug">Slug (opsional)</label>
                <input type="text" id="slug" name="slug" class="adm-form-control" value="{{ old('slug', $article->slug) }}" placeholder="dibuat-otomatis-dari-judul"
                       aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}" @error('slug') aria-describedby="slug-error" @enderror>
                @error('slug') <p id="slug-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="adm-form-control" required aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}" @error('status') aria-describedby="status-error" @enderror>
                    <option value="{{ \App\Models\Article::STATUS_DRAFT }}" @selected(old('status', $article->status ?? 'draft') === \App\Models\Article::STATUS_DRAFT)>Draf</option>
                    <option value="{{ \App\Models\Article::STATUS_PUBLISHED }}" @selected(old('status', $article->status) === \App\Models\Article::STATUS_PUBLISHED)>Terbit</option>
                </select>
                @error('status') <p id="status-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="published_at">Tanggal terbit (UTC, opsional)</label>
                <input type="datetime-local" id="published_at" name="published_at" class="adm-form-control" lang="id"
                       value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}"
                       aria-invalid="{{ $errors->has('published_at') ? 'true' : 'false' }}" @error('published_at') aria-describedby="published_at-error" @enderror>
                @error('published_at') <p id="published_at-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="is_important" style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" id="is_important" name="is_important" value="1"
                           @checked((bool) old('is_important', $article->is_important))
                           aria-invalid="{{ $errors->has('is_important') ? 'true' : 'false' }}" @error('is_important') aria-describedby="is_important-error" @enderror>
                    <span>Tampilkan sebagai informasi penting bagi pengunjung</span>
                </label>
                @error('is_important') <p id="is_important-error" class="adm-field-error">{{ $message }}</p> @enderror
            </div>

            <div class="adm-form-group">
                <label for="cover_image">Gambar sampul (JPG, PNG, WEBP, maks. 4 MB)</label>
                <input type="file" id="cover_image" name="cover_image" class="adm-form-control" accept="image/jpeg,image/png,image/webp"
                       aria-invalid="{{ $errors->has('cover_image') ? 'true' : 'false' }}" @error('cover_image') aria-describedby="cover_image-error" @enderror>
                @error('cover_image') <p id="cover_image-error" class="adm-field-error">{{ $message }}</p> @enderror
                @if($article->cover_image)
                    <div style="margin-top:8px;">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($article->cover_image) }}"                         alt="Gambar sampul saat ini" style="max-height:80px;border-radius:8px;">
                    </div>
                @endif
            </div>
        </div>
        <div style="margin-top:16px;display:flex;gap:12px;">
            <button type="submit" class="adm-btn adm-btn-primary">Simpan artikel</button>
            <a href="{{ route('admin.articles.index') }}" class="adm-btn adm-btn-outline" data-form-back>Batal</a>
        </div>
        </div>
    </div>
</form>

@if($errors->any())
    @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelector('[aria-invalid="true"]')?.focus();
        });
        </script>
    @endpush
@endif
@endsection
