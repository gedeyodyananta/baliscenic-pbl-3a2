@extends('layouts.admin')
@section('title', 'Articles')
@section('page_title', 'Article Management')

@section('top_actions')
    <a href="{{ route('admin.articles.create') }}" class="adm-btn adm-btn-gold adm-btn-sm">
        <i class="fa-solid fa-plus"></i> New Article
    </a>
@endsection

@section('content')
<div class="bk-page-header">
    <div>
        <p class="bk-page-desc">Create, edit, and publish bilingual (EN / ID) editorial articles for /information.</p>
    </div>
</div>

<div class="bk-table-panel">
    <form method="GET" class="bk-filter-bar">
        <div class="bk-search-wrap">
            <i class="fa-solid fa-magnifying-glass bk-search-icon"></i>
            <input type="text" name="search" class="bk-search-input"
                   placeholder="Search title or slug..."
                   aria-label="Search articles"
                   value="{{ request('search') }}">
        </div>

        <div class="bk-filter-select-wrap">
            <i class="fa-solid fa-filter" style="color:var(--adm-muted);font-size:12px;"></i>
            <select name="status" class="bk-filter-select" aria-label="Filter articles by status" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="{{ \App\Models\Article::STATUS_PUBLISHED }}" @selected(request('status') === \App\Models\Article::STATUS_PUBLISHED)>Published</option>
                <option value="{{ \App\Models\Article::STATUS_DRAFT }}" @selected(request('status') === \App\Models\Article::STATUS_DRAFT)>Draft</option>
            </select>
        </div>

        <button type="submit" class="bk-filter-btn" title="Search" aria-label="Apply article filters">
            <i class="fa-solid fa-magnifying-glass"></i>
        </button>
        @if(request()->hasAny(['search', 'status', 'category']))
            <a href="{{ route('admin.articles.index') }}" class="bk-filter-btn bk-filter-btn--clear" title="Clear filters" aria-label="Clear article filters">
                <i class="fa-solid fa-xmark"></i>
            </a>
        @endif
    </form>

    <div class="bk-table-wrap">
        <table class="bk-table bk-table--articles">
            <thead>
                <tr>
                    <th>Title (EN / ID)</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Published At</th>
                    <th>Author</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($articles as $article)
                <tr class="bk-row">
                    <td>
                        <div class="bk-visitor-name">{{ $article->title_en ?: $article->title_id ?: '(Untitled)' }}</div>
                        <div class="bk-visitor-email">{{ $article->slug }}</div>
                    </td>
                    <td>{{ $article->category_en ?: $article->category_id ?: '-' }}</td>
                    <td>
                        @if($article->is_important)
                            <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;background:#fece57;color:#251a00;">
                                Important
                            </span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <span class="adm-status-badge" style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:12px;
                            background:{{ $article->status === \App\Models\Article::STATUS_PUBLISHED ? '#d1fae5' : '#fef3cd' }};
                            color:{{ $article->status === \App\Models\Article::STATUS_PUBLISHED ? '#065f46' : '#92400e' }};">
                            {{ ucfirst($article->status) }}
                        </span>
                    </td>
                    <td>{{ $article->published_at?->timezone(\App\Support\BaliTime::TIMEZONE)->format('d M Y H:i') ?? '-' }}</td>
                    <td>{{ $article->author?->name ?? '-' }}</td>
                    <td>
                        <div class="adm-actions">
                            <a href="{{ route('admin.articles.edit', $article->id) }}" class="adm-btn adm-btn-sm adm-btn-outline">Edit</a>
                            <form method="POST" action="{{ route('admin.articles.destroy', $article->id) }}" onsubmit="admConfirmSubmit(event, 'Delete this article?', 'Delete')" style="margin:0;">
                                @csrf @method('DELETE')
                                <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--adm-text-muted);">No articles yet.</td></tr>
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
