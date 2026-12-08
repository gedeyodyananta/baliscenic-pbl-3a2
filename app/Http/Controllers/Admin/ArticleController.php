<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\HtmlSanitizer;
use App\Support\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ArticleController extends Controller
{
    public function __construct(private PhotoUpload $photos) {}

    public function index(Request $request)
    {
        $query = Article::with('author')->latest();

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('title_en', 'like', "%{$search}%")
                    ->orWhere('title_id', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('category')) {
            $category = $request->string('category')->toString();
            $query->where(function ($q) use ($category): void {
                $q->where('category_en', $category)
                    ->orWhere('category_id', $category);
            });
        }

        $articles = $query->paginate(15)->withQueryString();

        return view('admin.articles.index', compact('articles'));
    }

    public function create()
    {
        return view('admin.articles.form', ['article' => new Article()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $data['is_important'] = $request->boolean('is_important');
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['title_en'] ?? $data['title_id'] ?? 'article');
        $data['title_en'] = $data['title_en'] ?? '';
        $data['title_id'] = $data['title_id'] ?? '';
        $data['content_en'] = HtmlSanitizer::clean($data['content_en'] ?? null);
        $data['content_id'] = HtmlSanitizer::clean($data['content_id'] ?? null);
        $data['user_id'] = auth()->id();

        if ($file = $request->file('cover_image')) {
            $data['cover_image'] = $this->photos->store($file, 'articles');
        }

        if ($data['status'] === Article::STATUS_PUBLISHED && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        try {
            Article::create($data);
        } catch (Throwable $exception) {
            if (! empty($data['cover_image'])) {
                Storage::disk('public')->delete($data['cover_image']);
            }

            throw $exception;
        }

        return redirect()->route('admin.articles.index')->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(Article $article)
    {
        return view('admin.articles.form', compact('article'));
    }

    public function update(Request $request, Article $article)
    {
        $data = $this->validated($request, $article->id);

        $data['is_important'] = $request->boolean('is_important');
        $data['slug'] = $this->uniqueSlug(
            $data['slug'] ?? $data['title_en'] ?? $data['title_id'] ?? $article->slug,
            $article->id
        );
        $data['title_en'] = $data['title_en'] ?? '';
        $data['title_id'] = $data['title_id'] ?? '';
        $data['content_en'] = HtmlSanitizer::clean($data['content_en'] ?? null);
        $data['content_id'] = HtmlSanitizer::clean($data['content_id'] ?? null);

        $previousCover = $article->cover_image;
        if ($file = $request->file('cover_image')) {
            $data['cover_image'] = $this->photos->store($file, 'articles');
        } else {
            unset($data['cover_image']);
        }

        if ($data['status'] === Article::STATUS_PUBLISHED && empty($data['published_at']) && ! $article->published_at) {
            $data['published_at'] = now();
        }

        try {
            $article->update($data);
        } catch (Throwable $exception) {
            if (! empty($data['cover_image'])) {
                Storage::disk('public')->delete($data['cover_image']);
            }

            throw $exception;
        }

        if ($previousCover && $previousCover !== $article->cover_image) {
            Storage::disk('public')->delete($previousCover);
        }

        return redirect()->route('admin.articles.index')->with('success', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Article $article)
    {
        if ($article->cover_image) {
            Storage::disk('public')->delete($article->cover_image);
        }

        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', 'Artikel berhasil dihapus.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $isPublished = $request->input('status') === Article::STATUS_PUBLISHED;

        return $request->validate([
            'slug' => [
                'nullable',
                'string',
                'max:200',
                Rule::unique('articles', 'slug')->ignore($ignoreId),
            ],
            'title_en' => [$isPublished ? 'required' : 'nullable', 'string', 'max:255'],
            'title_id' => [$isPublished ? 'required' : 'nullable', 'string', 'max:255'],
            'excerpt_en' => ['nullable', 'string', 'max:1000'],
            'excerpt_id' => ['nullable', 'string', 'max:1000'],
            'content_en' => [$isPublished ? 'required' : 'nullable', 'string'],
            'content_id' => [$isPublished ? 'required' : 'nullable', 'string'],
            'category_en' => ['nullable', 'string', 'max:60'],
            'category_id' => ['nullable', 'string', 'max:60'],
            'is_important' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in([Article::STATUS_DRAFT, Article::STATUS_PUBLISHED])],
            'published_at' => ['nullable', 'date'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }

    private function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'article';
        $slug = $base;
        $suffix = 1;

        while (
            Article::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
