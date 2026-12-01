<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Illuminate\Http\Request;

class DestinationsController extends Controller
{
    public function index(Request $request)
    {
        $query = Destination::active()->with('photos')->withCount('approvedReviews');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $destinations = $query->orderBy('sort_order')->orderBy('id')->paginate(12)->withQueryString();
        $categories = Destination::active()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        $localDestinationImages = $this->localDestinationImages();

        return view('destinations.index', compact('destinations', 'categories', 'localDestinationImages'));
    }

    public function show(string $slug)
    {
        $destination = Destination::active()
            ->where('slug', $slug)
            ->with('photos')
            ->firstOrFail();

        $reviews = $destination->approvedReviews()
            ->with('booking.user')
            ->latest()
            ->get();

        $averageRating = $reviews->avg('rating') ?? 0;
        $reviewCount = $reviews->count();

        $localDestinationImage = $destination->slug === 'danau-beratan-bedugul'
            ? asset('images/destinations/bedugul-danau-beratan.webp')
            : null;
        $localDestinationImages = $this->localDestinationImages();

        $relatedDestinations = Destination::active()
            ->with('photos')
            ->where('slug', '!=', $slug)
            ->when($destination->category, fn ($query) => $query->where('category', $destination->category))
            ->limit(3)
            ->get();

        if ($relatedDestinations->count() < 3) {
            $ids = $relatedDestinations->pluck('id')->push($destination->id);
            $additionalDestinations = Destination::active()
                ->with('photos')
                ->whereNotIn('id', $ids)
                ->limit(3 - $relatedDestinations->count())
                ->get();
            $relatedDestinations = $relatedDestinations->concat($additionalDestinations);
        }

        return view('destinations.show', compact(
            'destination',
            'reviews',
            'averageRating',
            'reviewCount',
            'relatedDestinations',
            'localDestinationImage',
            'localDestinationImages'
        ));
    }

    private function localDestinationImages(): array
    {
        return [
            'sawah-terasering-jatiluwih' => asset('images/destinations/jatiluwih.webp'),
            'gunung-batur' => asset('images/destinations/batur.webp'),
            'air-terjun-sekumpul' => asset('images/destinations/sekumpul.webp'),
            'danau-beratan-bedugul' => asset('images/destinations/pura.webp')
                            . '?v=' . filemtime(public_path('images/destinations/pura.webp')),
            'air-terjun-nungnung' => asset('images/destinations/nungnung.webp'),
            'pantai-pasir-putih-candidasa' => asset('images/destinations/candidasa.webp'),
        ];
    }
}
