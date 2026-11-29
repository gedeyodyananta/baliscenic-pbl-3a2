<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Review;

class HomeController extends Controller
{
    public function index()
    {
        $candidates = Destination::active()
            ->available()
            ->with('photos')
            ->withCount(['photos', 'approvedReviews', 'bookings'])
            ->withAvg('approvedReviews', 'rating')
            ->orderByRaw('CASE WHEN photos_count > 0 AND description IS NOT NULL AND description != "" THEN 0 ELSE 1 END')
            ->orderByDesc('approved_reviews_avg_rating')
            ->orderByDesc('bookings_count')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Prefer category variety (1 per category first), then fill up to 3 deterministically.
        $featured = $candidates->unique('category')->take(3);
        if ($featured->count() < 3) {
            $remaining = $candidates->whereNotIn('id', $featured->pluck('id'))->take(3 - $featured->count());
            $featured = $featured->concat($remaining);
        }
        $destinations = $featured->values();

        $remaining = $candidates->whereNotIn('id', $destinations->pluck('id'));
        $featuredCategories = $destinations->pluck('category')->filter()->all();
        $otherCategories = $remaining->reject(
            fn (Destination $destination) => filled($destination->category)
                && in_array($destination->category, $featuredCategories, true)
        );
        $uniqueByCategory = fn (Destination $destination) => $destination->category ?: $destination->id;
        $discoverMore = $otherCategories->unique($uniqueByCategory)->take(3);

        if ($discoverMore->count() < 3) {
            $fillCandidates = $remaining->whereNotIn('id', $discoverMore->pluck('id'));
            $categoryFill = $fillCandidates
                ->reject(fn (Destination $destination) => filled($destination->category)
                    && $discoverMore->contains('category', $destination->category))
                ->unique($uniqueByCategory)
                ->take(3 - $discoverMore->count());
            $discoverMore = $discoverMore->concat($categoryFill);
        }

        if ($discoverMore->count() < 3) {
            $fillCandidates = $remaining->whereNotIn('id', $discoverMore->pluck('id'));
            $discoverMore = $discoverMore->concat(
                $fillCandidates->take(3 - $discoverMore->count())
            );
        }

        $discoverMore = $discoverMore->values();

        $latestReviews = Review::approved()
            ->with(['booking.user', 'destination'])
            ->latest()
            ->limit(6)
            ->get();

        $localDestinationImages = [
            'sawah-terasering-jatiluwih' => asset('images/destinations/jatiluwih.webp'),
            'gunung-batur' => asset('images/destinations/batur.webp'),
            'air-terjun-sekumpul' => asset('images/destinations/sekumpul.webp'),
            'danau-beratan-bedugul' => asset('images/destinations/bedugul-danau-beratan.webp')
                            . '?v=' . filemtime(public_path('images/destinations/bedugul-danau-beratan.webp')),
            'air-terjun-nungnung' => asset('images/destinations/nungnung.webp'),
            'pantai-pasir-putih-candidasa' => asset('images/destinations/candidasa.webp'),
        ];

        return view('home', compact('destinations', 'discoverMore', 'latestReviews', 'localDestinationImages'));
    }
}
