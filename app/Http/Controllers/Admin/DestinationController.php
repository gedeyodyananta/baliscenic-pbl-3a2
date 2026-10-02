<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    use HandlesUploads;

    public function index()
    {
        $destinations = Destination::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.destinations.index', compact('destinations'));
    }

    public function create()
    {
        return view('admin.destinations.form', ['destination' => new Destination()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->slugify($data['name'], Destination::class);
        $data['image_path'] = $this->storeUpload($request->file('cover_image'), 'destinations') ?? $data['image_path'] ?? null;

        Destination::create($data);

        return redirect()->route('admin.destinations.index')->with('success', 'Destination created.');
    }

    public function edit(Destination $destination)
    {
        return view('admin.destinations.form', compact('destination'));
    }

    public function update(Request $request, Destination $destination)
    {
        $data = $this->validated($request);
        if ($path = $this->storeUpload($request->file('cover_image'), 'destinations')) {
            $data['image_path'] = $path;
        }

        $destination->update($data);

        return redirect()->route('admin.destinations.index')->with('success', 'Destination updated.');
    }

    public function destroy(Destination $destination)
    {
        $destination->delete();

        return redirect()->route('admin.destinations.index')->with('success', 'Destination deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'region' => 'nullable|string|max:80',
            'description' => 'nullable|string',
            'map_embed' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'sort_order' => 'nullable|integer|min:0',
            'image_path' => 'nullable|string|max:255',
            'highlights_text' => 'nullable|string',
        ]);

        $data['highlights'] = $this->linesToArray($data['highlights_text'] ?? '');
        $data['sort_order'] = $data['sort_order'] ?? 0;
        unset($data['highlights_text']);

        return $data;
    }
}
