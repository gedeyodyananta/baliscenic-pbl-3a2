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

        $localDestinationImages = Destination::localImageUrls();
        $savedDestinationIds = auth()->check() && auth()->user()->isCustomer()
            ? auth()->user()->savedDestinations()->pluck('destinations.id')->all()
            : [];

        return view('destinations.index', compact('destinations', 'categories', 'localDestinationImages', 'savedDestinationIds'));
    }

    public function show(string $slug)
    {
        $destination = Destination::active()
            ->where('slug', $slug)
            ->with('photos')
            ->firstOrFail();

        $reviews = $destination->approvedReviews()
            ->with(['booking.user', 'rewardVoucher'])
            ->latest()
            ->get();

        $averageRating = $reviews->avg('rating') ?? 0;
        $reviewCount = $reviews->count();

        $localDestinationImage = $destination->slug === 'danau-beratan-bedugul'
            ? asset('images/destinations/bedugul-danau-beratan.webp')
            : null;
        $localDestinationImages = Destination::localImageUrls();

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

        $savedDestinationIds = auth()->check() && auth()->user()->isCustomer()
            ? auth()->user()->savedDestinations()->pluck('destinations.id')->all()
            : [];

        return view('destinations.show', compact(
            'destination',
            'reviews',
            'averageRating',
            'reviewCount',
            'relatedDestinations',
            'localDestinationImage',
            'localDestinationImages',
            'savedDestinationIds'
        ));
    }
}
