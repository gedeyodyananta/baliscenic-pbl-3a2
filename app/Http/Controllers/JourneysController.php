<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Support\Pages;
use Illuminate\Http\Request;

class JourneysController extends Controller
{
    public function index(Request $request)
    {
        $query = Tour::published();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('subtitle', 'like', "%{$search}%")
                  ->orWhere('overview', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('duration')) {
            $duration = $request->input('duration');
            if ($duration === '1-7') {
                $query->whereBetween('duration_days', [1, 7]);
            } elseif ($duration === '8-10') {
                $query->whereBetween('duration_days', [8, 10]);
            } elseif ($duration === '11+') {
                $query->where('duration_days', '>=', 11);
            }
        }

        if ($request->filled('price')) {
            $priceRange = $request->input('price');
            if ($priceRange === 'under-1500') {
                $query->where('price', '<', 1500);
            } elseif ($priceRange === '1500-2000') {
                $query->whereBetween('price', [1500, 2000]);
            } elseif ($priceRange === '2000+') {
                $query->where('price', '>', 2000);
            }
        }

        if ($request->filled('travel_style')) {
            $query->where('travel_style', $request->travel_style);
        }

        if ($request->filled('filter')) {
            $query->where('category', 'like', '%' . $request->filter . '%');
        }

        $hasFilters = $request->filled('search')
            || $request->filled('category')
            || $request->filled('duration')
            || $request->filled('price')
            || $request->filled('travel_style')
            || $request->filled('filter');

        $tours = $hasFilters
            ? $query->paginate(6)->withQueryString()
            : $query->get();

        $page = Pages::get('journeys');
        $intro = $page['intro'] ?? [];
        $stats = $page['stats'] ?? [];
        $categories = $page['categories'] ?? [];
        $whyUs = $page['why_us'] ?? [];
        $faqs = $page['faqs'] ?? [];
        $items = $page['items'] ?? [];
        $featuredSlugs = $page['featured_slugs'] ?? [];
        $tourMedia = config('tour_media', []);

        $featuredTours = Tour::published()->whereIn('slug', $featuredSlugs)->get()
            ->sortBy(fn ($t) => array_search($t->slug, $featuredSlugs));

        return view('journeys.index', compact(
            'tours',
            'intro',
            'stats',
            'categories',
            'whyUs',
            'faqs',
            'items',
            'featuredTours',
            'tourMedia',
            'hasFilters'
        ));
    }
}
