<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\DayTour;
use App\Models\Tour;
use App\Support\Destinations;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [
            ['loc' => url('/'), 'priority' => '1.0'],
            ['loc' => url('/journeys'), 'priority' => '0.9'],
            ['loc' => url('/day-tours'), 'priority' => '0.9'],
            ['loc' => url('/destinations'), 'priority' => '0.9'],
            ['loc' => url('/experiences'), 'priority' => '0.8'],
            ['loc' => url('/about'), 'priority' => '0.7'],
            ['loc' => url('/contact'), 'priority' => '0.8'],
            ['loc' => url('/plan'), 'priority' => '0.9'],
            ['loc' => url('/blog'), 'priority' => '0.7'],
            ['loc' => url('/privacy-policy'), 'priority' => '0.3'],
            ['loc' => url('/terms-and-conditions'), 'priority' => '0.3'],
        ];

        foreach (Tour::published()->get(['slug']) as $tour) {
            $urls[] = ['loc' => url('/tours/' . $tour->slug), 'priority' => '0.8'];
        }

        foreach (DayTour::published()->get(['slug']) as $dayTour) {
            $urls[] = ['loc' => url('/day-tours/' . $dayTour->slug), 'priority' => '0.8'];
        }

        foreach (array_keys(Destinations::places()) as $slug) {
            $urls[] = ['loc' => url('/destinations/' . $slug), 'priority' => '0.7'];
        }

        foreach (array_keys(config('experiences.items', [])) as $slug) {
            $urls[] = ['loc' => url('/experiences/' . $slug), 'priority' => '0.7'];
        }

        Blog::query()->where('status', 'published')->pluck('slug')->each(function ($slug) use (&$urls) {
            $urls[] = ['loc' => url('/blog/' . $slug), 'priority' => '0.6'];
        });

        $xml = view('sitemap', compact('urls'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
