<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Support\PhotoUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DestinationTicketController extends Controller
{
    public function __construct(private PhotoUpload $photos) {}

    public function index(Request $request)
    {
        $query = Destination::with('photos')->withCount('bookings');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $destinations = $query->orderBy('sort_order')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.destination-tickets.index', compact('destinations'));
    }

    public function create()
    {
        return view('admin.destination-tickets.form', ['destination' => new Destination()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Destination::makeSlug($data['name']);
        $this->saveDestination($request, new Destination, $data);

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destinasi berhasil ditambahkan.');
    }

    public function edit(Destination $destination)
    {
        $destination->load('photos');

        return view('admin.destination-tickets.form', compact('destination'));
    }

    public function update(Request $request, Destination $destination)
    {
        $data = $this->validated($request);
        if ($data['name'] !== $destination->name) {
            $base = Str::slug($data['name']);
            $slug = $base;
            $suffix = 1;
            while (Destination::where('slug', $slug)->where('id', '!=', $destination->id)->exists()) {
                $slug = "{$base}-{$suffix}";
                $suffix++;
            }
            $data['slug'] = $slug;
        }

        $this->saveDestination($request, $destination, $data);

        foreach ((array) $request->input('delete_photos', []) as $photoId) {
            $photo = $destination->photos()->find($photoId);
            if ($photo) {
                Storage::disk('public')->delete($photo->image_path);
                $photo->delete();
            }
        }

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destinasi berhasil diperbarui.');
    }

    public function destroy(Destination $destination)
    {
        if ($destination->bookings()->exists()) {
            return back()->with('error', 'Destinasi tidak dapat dihapus karena memiliki data pemesanan.');
        }

        foreach ($destination->photos as $photo) {
            Storage::disk('public')->delete($photo->image_path);
        }

        $coverPath = $destination->cover_image;
        $destination->delete();
        $this->deleteCoverFile($coverPath);

        return redirect()->route('admin.destinations.index')
            ->with('success', 'Destinasi berhasil dihapus.');
    }

    public function toggleActive(Destination $destination)
    {
        $destination->update(['is_active' => ! $destination->is_active]);

        return back()->with('success', 'Status destinasi diperbarui.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'name_en' => 'nullable|string|max:150',
            'description' => 'nullable|string',
            'description_en' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:50',
            'additional_information' => 'nullable|string',
            'additional_information_en' => 'nullable|string',
            'opening_hours' => 'nullable|string|max:100',
            'open_days' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'address_en' => 'nullable|string|max:500',
            'maps_url' => 'nullable|url|max:1000',
            'facilities' => 'nullable|string',
            'facilities_en' => 'nullable|string',
            'visitor_guidelines' => 'nullable|string',
            'visitor_guidelines_en' => 'nullable|string',
            'ticket_price' => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'availability_status' => 'nullable|in:available,temporarily_closed',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_cover_image' => 'nullable|boolean',
            'new_photos' => 'nullable|array',
            'new_photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'delete_photos' => 'nullable|array',
            'delete_photos.*' => 'integer',
        ]);
    }

    private function deleteCoverFile(?string $path): void
    {
        $prefix = 'destination-covers/';
        $storedName = $path !== null ? substr($path, strlen($prefix)) : '';

        if ($storedName !== '' && str_starts_with($path, $prefix) && basename($storedName) === $storedName) {
            Storage::disk('public')->delete($path);
        }
    }

    private function saveDestination(Request $request, Destination $destination, array $data): void
    {
        $coverPath = null;
        $galleryPaths = [];
        $previousCover = $destination->cover_image;
        unset($data['cover_image']);

        try {
            if ($file = $request->file('cover_image')) {
                $coverPath = $this->photos->store($file, 'destination-covers');
                $data['cover_image'] = $coverPath;
            } elseif ($request->boolean('remove_cover_image')) {
                $data['cover_image'] = null;
            }

            foreach ($request->file('new_photos', []) as $file) {
                $galleryPaths[] = $this->photos->store($file, 'destinasi', 'new_photos');
            }

            DB::transaction(function () use ($destination, $data, $galleryPaths): void {
                if (! $destination->exists) {
                    $last = Destination::orderByDesc('sort_order')->orderByDesc('id')->lockForUpdate()->first(['id', 'sort_order']);
                    $data['sort_order'] = (int) ($last?->sort_order ?? 0) + 1;
                }

                $destination->fill($data)->save();
                $sortOrder = (int) ($destination->photos()->max('sort_order') ?? 0);

                foreach ($galleryPaths as $path) {
                    $destination->photos()->create([
                        'image_path' => $path,
                        'sort_order' => ++$sortOrder,
                    ]);
                }
            }, 3);
        } catch (Throwable $exception) {
            $this->deleteCoverFile($coverPath);
            Storage::disk('public')->delete($galleryPaths);

            throw $exception;
        }

        if ($previousCover !== $destination->cover_image) {
            $this->deleteCoverFile($previousCover);
        }
    }
}
