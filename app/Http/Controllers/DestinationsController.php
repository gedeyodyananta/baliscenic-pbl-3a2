<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\DayTour;
use App\Support\Destinations;
use App\Support\Pages;
use Illuminate\Http\Request;

class DestinationsController extends Controller
{
    public function index()
    {
        $page = Pages::get('destinations');
        $regions = $page['regions'] ?? config('destinations.regions', []);
        $places = Destinations::places();
        $whyVisit = $page['why_visit'] ?? config('destinations.why_visit', []);

        return view('destinations.index', compact('regions', 'places', 'whyVisit'));
    }

    public function show($slug)
    {
        $places = Destinations::places();
        $dest = $places[$slug] ?? null;

        if (!$dest) {
            abort(404);
        }

        $keywords = $dest['tour_keywords'] ?? [];
        $tours = Tour::published()
            ->when(count($keywords), function ($q) use ($keywords) {
                $q->where(function ($inner) use ($keywords) {
                    foreach ($keywords as $kw) {
                        $inner->orWhere('slug', 'like', "%{$kw}%")
                              ->orWhere('title', 'like', "%{$kw}%")
                              ->orWhere('overview', 'like', "%{$kw}%");
                    }
                });
            })
            ->limit(3)
            ->get();

        if ($tours->isEmpty()) {
            $tours = Tour::published()->limit(3)->get();
        }

        $dayTourSlugs = $dest['day_tour_slugs'] ?? [];
        $dayTours = DayTour::published()
            ->when(count($dayTourSlugs), fn ($q) => $q->whereIn('slug', $dayTourSlugs))
            ->limit(3)
            ->get();

        if ($dayTours->isEmpty()) {
            $dayTours = DayTour::published()
                ->where('destination', 'like', '%' . ($dest['title'] ?? '') . '%')
                ->limit(3)
                ->get();
        }

        $relatedDests = collect($places)
            ->filter(fn ($p, $s) => ($p['region'] ?? '') === ($dest['region'] ?? '') && $s !== $slug)
            ->take(3)
            ->all();

        if (count($relatedDests) < 3) {
            $extra = collect($places)
                ->filter(fn ($p, $s) => $s !== $slug && !isset($relatedDests[$s]))
                ->take(3 - count($relatedDests))
                ->all();
            $relatedDests = array_merge($relatedDests, $extra);
        }

        $regionTitle = collect(config('destinations.regions', []))
            ->firstWhere('id', $dest['region'] ?? '')['title'] ?? 'Sri Lanka';

        return view('destinations.show', compact('dest', 'slug', 'tours', 'dayTours', 'relatedDests', 'regionTitle'));
    }
}
