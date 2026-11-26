<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Review;

class HomeController extends Controller
{
    public function index()
    {
        $destinations = Destination::active()
            ->withCount('approvedReviews')
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        $latestReviews = Review::approved()
            ->with(['booking.user', 'destination'])
            ->latest()
            ->limit(6)
            ->get();

        return view('home', compact('destinations', 'latestReviews'));
    }
}
