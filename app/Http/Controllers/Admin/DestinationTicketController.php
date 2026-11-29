<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\DestinationPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DestinationTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = Destination::withCount(['bookings', 'reviews']);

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
        $coverPath = $request->file('cover_image')?->store('destination-covers', 'public');
        if ($coverPath !== null) {
            $data['cover_image'] = $coverPath;
        }

        try {
            $destination = Destination::create($data);
        } catch (Throwable $exception) {
            $this->deleteCoverFile($coverPath);
            throw $exception;
        }

        $this->storePhotos($request, $destination);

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
        $previousCoverPath = $destination->cover_image;
        $replacementCoverPath = $request->file('cover_image')?->store('destination-covers', 'public');

        if ($replacementCoverPath !== null) {
            $data['cover_image'] = $replacementCoverPath;
        } elseif ($request->boolean('remove_cover_image')) {
            $data['cover_image'] = null;
        }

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

        try {
            $destination->update($data);
        } catch (Throwable $exception) {
            $this->deleteCoverFile($replacementCoverPath);
            throw $exception;
        }

        if ($previousCoverPath !== $destination->cover_image) {
            $this->deleteCoverFile($previousCoverPath);
        }

        $this->storePhotos($request, $destination);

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
            'ticket_price' => 'required|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'availability_status' => 'nullable|in:available,temporarily_closed',
            'sort_order' => 'nullable|integer|min:0',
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

    private function storePhotos(Request $request, Destination $destination): void
    {
        $sortOrder = (int) ($destination->photos()->max('sort_order') ?? 0);

        foreach ($request->file('new_photos', []) as $file) {
            $destination->photos()->create([
                'image_path' => $file->store('destinasi', 'public'),
                'sort_order' => ++$sortOrder,
            ]);
        }
    }
}
