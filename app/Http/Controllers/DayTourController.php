<?php

namespace App\Http\Controllers;

use App\Models\DayTour;
use App\Models\Booking;
use App\Support\FormOptions;
use Illuminate\Http\Request;

class DayTourController extends Controller
{
    public function index(Request $request)
    {
        $query = DayTour::published();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('destination', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('destination')) {
            $query->where('destination', $request->destination);
        }

        if ($request->filled('price')) {
            $priceRange = $request->input('price');
            if ($priceRange === 'under-75') {
                $query->where('price', '<', 75);
            } elseif ($priceRange === '75-100') {
                $query->whereBetween('price', [75, 100]);
            } elseif ($priceRange === '100+') {
                $query->where('price', '>', 100);
            }
        }

        if ($request->filled('duration')) {
            $duration = $request->input('duration');
            $query->where(function ($q) use ($duration) {
                if ($duration === 'under-8') {
                    $q->where('duration_hours', 'like', '%5%')
                      ->orWhere('duration_hours', 'like', '%6%')
                      ->orWhere('duration_hours', 'like', '%7%');
                } elseif ($duration === '8-10') {
                    $q->where('duration_hours', 'like', '%8%')
                      ->orWhere('duration_hours', 'like', '%9%')
                      ->orWhere('duration_hours', 'like', '%10%');
                } elseif ($duration === 'full-day') {
                    $q->where('duration_hours', 'like', '%Full%');
                }
            });
        }

        $dayTours = $query->get();

        $intro = config('day_tours.intro', []);
        $featuredSlugs = config('day_tours.featured_slugs', []);
        $categories = config('day_tours.categories', []);
        $whyBook = config('day_tours.why_book', []);
        $faqs = config('day_tours.faqs', []);
        $items = config('day_tours.items', []);

        $featuredTours = DayTour::published()->whereIn('slug', $featuredSlugs)->get()
            ->sortBy(fn ($t) => array_search($t->slug, $featuredSlugs));

        $hasFilters = $request->filled('search')
            || $request->filled('category')
            || $request->filled('destination')
            || $request->filled('price')
            || $request->filled('duration');

        return view('day-tours.index', compact(
            'dayTours',
            'intro',
            'featuredTours',
            'categories',
            'whyBook',
            'faqs',
            'items',
            'hasFilters'
        ));
    }

    public function show($slug)
    {
        $dayTour = DayTour::published()->where('slug', $slug)->firstOrFail();
        $media = config("day_tours.items.{$slug}", []);
        $defaults = config('day_tours.defaults', []);

        $gallery = !empty($dayTour->gallery) ? $dayTour->gallery : ($media['gallery'] ?? [$dayTour->image_path]);
        $video = $media['video'] ?? null;
        $schedule = !empty($dayTour->schedule) ? $dayTour->schedule : ($media['schedule'] ?? []);
        $inclusions = !empty($dayTour->inclusions_list) ? $dayTour->inclusions_list : ($media['inclusions'] ?? ($defaults['inclusions'] ?? []));
        $exclusions = !empty($dayTour->exclusions_list) ? $dayTour->exclusions_list : ($media['exclusions'] ?? ($defaults['exclusions'] ?? []));
        $reviews = !empty($dayTour->reviews_data) ? $dayTour->reviews_data : ($media['reviews'] ?? ($defaults['reviews'] ?? []));
        $tagline = $media['tagline'] ?? null;
        $badge = $media['badge'] ?? null;
        $mapEmbed = $media['map_embed'] ?? null;

        $relatedSlugs = $media['related_slugs'] ?? [];
        $relatedDayTours = DayTour::published()->where('slug', '!=', $slug)
            ->when(count($relatedSlugs), fn ($q) => $q->whereIn('slug', $relatedSlugs))
            ->when(! count($relatedSlugs), fn ($q) => $q->where('category', $dayTour->category))
            ->limit(3)
            ->get();

        if ($relatedDayTours->count() < 3) {
            $extra = DayTour::published()->where('slug', '!=', $slug)
                ->whereNotIn('slug', $relatedDayTours->pluck('slug'))
                ->limit(3 - $relatedDayTours->count())
                ->get();
            $relatedDayTours = $relatedDayTours->merge($extra);
        }

        return view('day-tours.show', compact(
            'dayTour',
            'relatedDayTours',
            'gallery',
            'video',
            'schedule',
            'inclusions',
            'exclusions',
            'reviews',
            'tagline',
            'badge',
            'mapEmbed'
        ));
    }

    public function book(Request $request)
    {
        $request->validate([
            'day_tour_id' => 'required|exists:day_tours,id',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:50',
            'travel_date' => 'required|date',
            'adults' => FormOptions::travellerRule('adults'),
            'children' => FormOptions::travellerRule('children'),
            'infants' => FormOptions::travellerRule('infants'),
            'children_ages' => 'nullable|string|max:80',
            'guests_count' => 'nullable|integer|min:1',
            'special_requirements' => 'nullable|string',
        ]);

        $adults = FormOptions::travellerCount('adults', $request->input('adults', $request->guests_count));
        $children = FormOptions::travellerCount('children', $request->children);
        $infants = FormOptions::travellerCount('infants', $request->infants);
        $guests = FormOptions::totalGuests($adults, $children, $infants);

        $requirements = trim((string) $request->special_requirements);
        $travellerLine = 'Travellers: ' . FormOptions::travellerSummary($adults, $children, $infants, $request->children_ages);
        $requirements = $requirements ? $requirements . "\n\n" . $travellerLine : $travellerLine;

        Booking::create([
            'booking_type' => 'day_tour',
            'day_tour_id' => $request->day_tour_id,
            'customer_name' => $request->customer_name,
            'customer_email' => $request->customer_email,
            'customer_phone' => $request->customer_phone,
            'travel_date' => $request->travel_date,
            'guests_count' => $guests,
            'special_requirements' => $requirements,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Your day tour booking has been placed successfully! Avondora Travels will contact you via email or phone to confirm the schedule.');
    }
}
