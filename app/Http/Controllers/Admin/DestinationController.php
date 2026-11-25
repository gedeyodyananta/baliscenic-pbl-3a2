<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $query = Destination::orderBy('sort_order')->orderBy('name');

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($sq) use ($q) {
                $sq->where('name', 'like', "%{$q}%")
                   ->orWhere('region', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('nature_type') && $request->nature_type !== 'all') {
            $query->where('nature_type', $request->nature_type);
        }

        $destinations = $query->get();

        $stats = [
            'total'     => Destination::count(),
            'published' => Destination::where('status', 'published')->count(),
            'draft'     => Destination::where('status', 'draft')->count(),
        ];

        // Selected destination for edit panel
        $selected = null;
        if ($request->filled('edit')) {
            $selected = Destination::find($request->edit);
        }

        $natureTypes = ['Waterfall','Lake','Rice Terrace','Mountain','Beach','Temple','Forest','Other'];

        return view('admin.destinations.index', compact('destinations', 'stats', 'selected', 'natureTypes'));
    }

    public function create()
    {
        return view('admin.destinations.form', ['destination' => new Destination()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug']       = $this->slugify($data['name'], Destination::class);
        $data['image_path'] = $this->storeUpload($request->file('cover_image'), 'destinations') ?? $data['image_path'] ?? null;

        Destination::create($data);

        return redirect()->route('admin.destinations.index')->with('success', 'Destination created successfully.');
    }

    public function edit(Destination $destination)
    {
        // Inline panel via index with ?edit= param
        return redirect()->route('admin.destinations.index', ['edit' => $destination->id]);
    }

    public function update(Request $request, Destination $destination)
    {
        $data = $this->validated($request);
        if ($path = $this->storeUpload($request->file('cover_image'), 'destinations')) {
            $data['image_path'] = $path;
        }

        $destination->update($data);

        return redirect()
            ->route('admin.destinations.index')
            ->with('success', "Destination \"{$destination->name}\" updated.");
    }

    public function destroy(Destination $destination)
    {
        $destination->delete();
        return redirect()
            ->route('admin.destinations.index')
            ->with('success', "Destination deleted.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'            => 'required|string|max:120',
            'region'          => 'nullable|string|max:80',
            'description'     => 'nullable|string',
            'map_embed'       => 'nullable|string',
            'status'          => 'required|in:draft,published,restricted,seasonal',
            'sort_order'      => 'nullable|integer|min:0',
            'image_path'      => 'nullable|string|max:255',
            'highlights_text' => 'nullable|string',
            'nature_type'     => 'nullable|string|max:60',
            'regency'         => 'nullable|string|max:80',
            'zone'            => 'nullable|string|max:80',
            'open_time'       => 'nullable|string|max:10',
            'close_time'      => 'nullable|string|max:10',
            'daily_quota'     => 'nullable|integer|min:0',
            'notes'           => 'nullable|string',
        ]);

        $data['highlights'] = $this->linesToArray($data['highlights_text'] ?? '');
        $data['sort_order'] = $data['sort_order'] ?? 0;
        unset($data['highlights_text']);

        return $data;
    }
}
