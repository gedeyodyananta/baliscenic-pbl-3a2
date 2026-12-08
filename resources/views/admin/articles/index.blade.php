@extends('layouts.admin')
@section('title', 'Artikel')
@section('page_title', 'Kelola Artikel')

@section('top_actions')
    <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-gold adm-btn-sm">
        <i class="fa-solid fa-plus" aria-hidden="true"></i> Artikel baru
    </a>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Buat, ubah, dan terbitkan artikel informasi dalam bahasa Indonesia dan Inggris.</p>
    </div>
</div>

<div class="bk-table-panel">
    <form method="GET" class="bk-filter-bar">
        <div class="bk-search-wrap">
            <i class="fa-solid fa-magnifying-glass bk-search-icon"></i>
            <input type="text" name="search" class="bk-search-input"
                   placeholder="Cari judul atau slug..."
                   aria-label="Cari artikel"
                   value="{{ request('search') }}">
        </div>

        <div class="bk-filter-select-wrap">
            <i class="fa-solid fa-filter" style="color:var(--adm-muted);font-size:12px;"></i>
            <select name="status" class="bk-filter-select" aria-label="Filter artikel berdasarkan status" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <option value="{{ \App\Models\Article::STATUS_PUBLISHED }}" @selected(request('status') === \App\Models\Article::STATUS_PUBLISHED)>Terbit</option>
                <option value="{{ \App\Models\Article::STATUS_DRAFT }}" @selected(request('status') === \App\Models\Article::STATUS_DRAFT)>Draf</option>
            </select>
        </div>

        <button type="submit" class="bk-filter-btn" title="Cari" aria-label="Terapkan filter artikel">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
        @if(request()->hasAny(['search', 'status', 'category']))
            <a href="{{ route('admin.articles.index') }}" class="bk-filter-btn bk-filter-btn--clear" title="Hapus filter" aria-label="Hapus filter artikel">
                <i class="fa-solid fa-xmark"></i>
            </a>
        @endif
    </form>

    <div class="bk-table-wrap">
        <table class="bk-table bk-table--articles">
            <thead>
                <tr>
                    <th>Judul (Inggris / Indonesia)</th>
                    <th>Kategori</th>
                    <th>Prioritas</th>
                    <th>Status</th>
                    <th>Tanggal terbit</th>
                    <th>Penulis</th>
                    <th>Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($articles as $article)
                <tr class="bk-row">
                    <td>
                        <div class="bk-visitor-name">{{ $article->localizedTitle('id') ?: '(Tanpa judul)' }}</div>
                        <div class="bk-visitor-email">{{ $article->slug }}</div>
                    </td>
                    <td>{{ $article->localizedCategory('id') ?: '-' }}</td>
                    <td>
                        @if($article->is_important)
                            <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;background:#fece57;color:#251a00;">
                                Penting
                            </span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <span class="adm-status-badge" style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                            background:{{ $article->status === \App\Models\Article::STATUS_PUBLISHED ? '#d1fae5' : '#fef3cd' }};
                            color:{{ $article->status === \App\Models\Article::STATUS_PUBLISHED ? '#065f46' : '#92400e' }};">
                            {{ $article->status === \App\Models\Article::STATUS_PUBLISHED ? 'Terbit' : 'Draf' }}
                        </span>
                    </td>
                    <td>{{ $article->published_at?->timezone(\App\Support\BaliTime::TIMEZONE)->locale('id')->translatedFormat('d M Y H:i') ?? '-' }}</td>
                    <td>{{ $article->author?->name ?? '-' }}</td>
                    <td>
                        <div class="adm-actions">
                            <a href="{{ route('admin.articles.edit', $article->id) }}" class="adm-btn adm-btn-sm adm-btn-outline">Ubah</a>
                            <form method="POST" action="{{ route('admin.articles.destroy', $article->id) }}" onsubmit="admConfirmSubmit(event, 'Hapus artikel ini?', 'Hapus')" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--adm-text-muted);">Belum ada artikel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($articles->hasPages())
        <div style="padding:16px 20px;border-top:1px solid var(--adm-border);">
            @include('admin.partials.pagination', ['paginator' => $articles])
        </div>
    @endif
</div>
@endsection
