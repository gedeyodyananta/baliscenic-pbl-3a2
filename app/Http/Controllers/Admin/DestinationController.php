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

        $natureTypes = ['Waterfall','Lake','Rice Terrace','Mountain','Beach','Temple','Forest','Other'];

        return view('admin.destinations.index', compact('destinations', 'stats', 'natureTypes'));
    }

    public function create()
    {
        return view('admin.destinations.form', ['destination' => new Destination()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug']       = $this->slugify($data['name'], Destination::class);
        $data['image_path'] = $this->storeUpload($request->file('cover_image'), 'destinations')
                              ?? $data['image_path']
                              ?? null;

        // Handle gallery uploads
        $data['gallery'] = $this->processGallery($request, []);

        Destination::create($data);

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destination created successfully.');
    }

    public function edit(Destination $destination)
    {
        return redirect()->route('admin.destinations.index', ['edit' => $destination->id]);
    }

    public function update(Request $request, Destination $destination)
    {
        $data = $this->validated($request);

        // Cover image — only replace if a new file was uploaded
        if ($path = $this->storeUpload($request->file('cover_image'), 'destinations')) {
            $data['image_path'] = $path;
        }
        // Otherwise keep the existing image_path from hidden field (already in $data)

        // Handle gallery — merge new uploads with existing kept paths
        $data['gallery'] = $this->processGallery($request, $destination->gallery ?? []);

        $destination->update($data);

        return redirect()->route('admin.destinations.index')
            ->with('success', "Destination \"{$destination->name}\" updated.");
    }

    public function destroy(Destination $destination)
    {
        $destination->delete();
        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destination deleted.');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Process gallery uploads + merge with kept existing paths.
     * The form sends:
     *   - gallery_upload[]  — new File objects
     *   - gallery           — JSON array of existing paths to keep
     */
    private function processGallery(Request $request, array $existing): array
    {
        // Paths the user wants to keep (sent as JSON hidden field)
        $kept = [];
        if ($request->filled('gallery')) {
            $decoded = json_decode($request->input('gallery'), true);
            if (is_array($decoded)) {
                // Only keep real server paths (not data: URLs from JS previews)
                $kept = array_values(array_filter($decoded, fn($p) => is_string($p) && !str_starts_with($p, 'data:')));
            }
        }

        // Upload new files
        $newPaths = [];
        if ($request->hasFile('gallery_upload')) {
            foreach ($request->file('gallery_upload') as $file) {
                if ($file && $file->isValid()) {
                    $path = $this->storeUpload($file, 'destinations/gallery');
                    if ($path) {
                        $newPaths[] = $path;
                    }
                }
            }
        }

        // Merge: kept existing + newly uploaded, max 8
        return array_slice(array_merge($kept, $newPaths), 0, 8);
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
