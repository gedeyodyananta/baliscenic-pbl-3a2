<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $query = GalleryImage::query()->orderBy('sort_order')->orderByDesc('created_at');

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $images = $query->paginate(24)->withQueryString();
        $categories = GalleryImage::query()->distinct()->orderBy('category')->pluck('category');

        return view('admin.gallery.index', compact('images', 'categories'));
    }

    public function show(GalleryImage $gallery)
    {
        return response()->json([
            'id' => $gallery->id,
            'title' => $gallery->title,
            'category' => $gallery->category,
            'path' => $gallery->path,
            'url' => $gallery->url(),
            'is_featured' => $gallery->is_featured,
            'sort_order' => $gallery->sort_order,
            'created_at' => $gallery->created_at?->format('M j, Y g:i A'),
            'update_url' => route('admin.gallery.update', $gallery),
            'delete_url' => route('admin.gallery.destroy', $gallery),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'images' => 'required|array|min:1',
            'images.*' => 'image|max:8192',
            'category' => 'nullable|string|max:60',
            'title' => 'nullable|string|max:120',
        ]);

        $category = $request->input('category', 'general');
        $count = 0;

        foreach ($request->file('images', []) as $file) {
            if ($path = $this->storeUpload($file, 'gallery')) {
                GalleryImage::create([
                    'title' => $request->input('title') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'path' => $path,
                    'category' => $category,
                    'is_featured' => false,
                ]);
                $count++;
            }
        }

        if ($count === 0) {
            return back()->with('error', 'No images were uploaded. Please check file type and size (max 8MB each).');
        }

        return back()->with('success', $count . ' image(s) uploaded successfully.');
    }

    public function update(Request $request, GalleryImage $gallery)
    {
        $request->validate([
            'title' => 'nullable|string|max:120',
            'category' => 'nullable|string|max:60',
            'is_featured' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $gallery->update([
            'title' => $request->input('title', $gallery->title),
            'category' => $request->input('category', $gallery->category),
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => $request->input('sort_order', $gallery->sort_order),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Image updated.']);
        }

        return back()->with('success', 'Image updated.');
    }

    public function destroy(GalleryImage $gallery)
    {
        $gallery->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Image deleted.']);
        }

        return back()->with('success', 'Image deleted.');
    }
}
