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

        $latestReviews = Review::approved()
            ->with(['booking.user', 'destination'])
            ->latest()
            ->limit(6)
            ->get();

        return view('home', compact('destinations', 'latestReviews'));
    }
}
