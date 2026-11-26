<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $blogs = Blog::with('author')->latest()->paginate(15);

        return view('admin.blogs.index', compact('blogs'));
    }

    public function create()
    {
        return view('admin.blogs.form', ['blog' => new Blog()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['title'], Blog::class);
        $data['user_id'] = auth()->id();
        unset($data['cover_image_path']);
        $data['cover_image'] = $this->storeUpload($request->file('cover_image_upload'), 'blog')
            ?? $request->input('cover_image_path')
            ?? null;

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        Blog::create($data);

        return redirect()->route('admin.blogs.index')->with('success', 'Informasi berhasil dipublikasikan atau disimpan sebagai draft.');
    }

    public function edit(Blog $blog)
    {
        return view('admin.blogs.form', compact('blog'));
    }

    public function update(Request $request, Blog $blog)
    {
        $data = $this->validated($request);
        unset($data['cover_image_path']);
        if ($path = $this->storeUpload($request->file('cover_image_upload'), 'blog')) {
            $data['cover_image'] = $path;
        } elseif ($request->filled('cover_image_path')) {
            $data['cover_image'] = $request->input('cover_image_path');
        } else {
            unset($data['cover_image']);
        }

        if ($data['status'] === 'published' && !$blog->published_at) {
            $data['published_at'] = now();
        }

        $blog->update($data);

        return redirect()->route('admin.blogs.index')->with('success', 'Informasi berhasil diperbarui.');
    }

    public function destroy(Blog $blog)
    {
        $blog->delete();

        return redirect()->route('admin.blogs.index')->with('success', 'Informasi berhasil dihapus.');
    }

    public function toggleStatus(Blog $blog)
    {
        $blog->status = $blog->status === 'published' ? 'draft' : 'published';
        if ($blog->status === 'published' && !$blog->published_at) {
            $blog->published_at = now();
        }
        $blog->save();

        return back()->with('success', 'Status informasi berhasil diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:200',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'nullable|string',
            'category' => 'nullable|string|max:60',
            'status' => 'required|in:draft,published',
            'cover_image_path' => 'nullable|string|max:255',
        ]);
    }
}
