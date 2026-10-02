<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\DayTour;
use App\Support\Pages;
use Illuminate\Http\Request;

class ExperiencesController extends Controller
{
    public function index()
    {
        $page = Pages::get('experiences');
        $intro = $page['intro'] ?? [];
        $categories = $page['categories'] ?? [];
        $items = $page['items'] ?? [];
        $whyUs = $page['why_us'] ?? [];

        return view('experiences.index', compact('intro', 'categories', 'items', 'whyUs'));
    }

    public function show($slug)
    {
        $page = Pages::get('experiences');
        $items = $page['items'] ?? [];
        $exp = $items[$slug] ?? null;

        if (!$exp) {
            abort(404);
        }

        $categories = $page['categories'] ?? [];
        $slug = $slug;

        $tourCategories = $exp['tour_categories'] ?? [];
        $keywords = $exp['tour_keywords'] ?? [];

        $tours = Tour::published()
            ->when(count($tourCategories), fn ($q) => $q->whereIn('category', $tourCategories))
            ->limit(3)
            ->get();

        if ($tours->isEmpty() && count($keywords)) {
            $tours = Tour::published()
                ->where(function ($q) use ($keywords) {
                    foreach ($keywords as $kw) {
                        $q->orWhere('slug', 'like', "%{$kw}%")
                          ->orWhere('title', 'like', "%{$kw}%");
                    }
                })
                ->limit(3)
                ->get();
        }

        if ($tours->isEmpty()) {
            $tours = Tour::published()->limit(3)->get();
        }

        $dayTourSlugs = $exp['day_tour_slugs'] ?? [];
        $dayTours = DayTour::published()
            ->when(count($dayTourSlugs), fn ($q) => $q->whereIn('slug', $dayTourSlugs))
            ->limit(4)
            ->get();

        $relatedExps = collect($items)
            ->filter(fn ($item, $s) => $s !== $slug)
            ->take(4)
            ->all();

        return view('experiences.show', compact('exp', 'slug', 'tours', 'dayTours', 'relatedExps'));
    }
}
