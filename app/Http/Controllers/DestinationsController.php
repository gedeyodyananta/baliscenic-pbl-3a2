<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Illuminate\Http\Request;

class DestinationsController extends Controller
{
    public function index(Request $request)
    {
        $query = Destination::active()->withCount('approvedReviews');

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

        return view('destinations.index', compact('destinations', 'categories'));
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

        $relatedDestinations = Destination::active()
            ->where('slug', '!=', $slug)
            ->when($destination->category, fn ($query) => $query->where('category', $destination->category))
            ->limit(3)
            ->get();

        if ($relatedDestinations->count() < 3) {
            $ids = $relatedDestinations->pluck('id')->push($destination->id);
            $additionalDestinations = Destination::active()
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
            'relatedDestinations'
        ));
    }
}
