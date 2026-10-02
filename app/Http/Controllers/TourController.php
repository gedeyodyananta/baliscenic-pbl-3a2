<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\Booking;
use App\Support\FormOptions;
use Illuminate\Http\Request;

class TourController extends Controller
{
    public function show($slug)
    {
        $tour = Tour::published()->where('slug', $slug)->with('days')->firstOrFail();
        $relatedTours = Tour::published()->where('slug', '!=', $slug)->limit(3)->get();

        $media = config('tour_media.' . $tour->slug, config('tour_media.default', []));
        $gallery = !empty($tour->gallery) ? $tour->gallery : ($media['gallery'] ?? []);
        $videoUrl = $tour->video_url ?: ($media['video'] ?? null);
        $faqs = !empty($tour->faqs) ? $tour->faqs : ($media['faqs'] ?? []);
        $exclusions = !empty($tour->exclusions)
            ? $tour->exclusions
            : [
                'International flights & visa fees',
                'Travel insurance',
                'Personal expenses (beverages, laundry, tips, etc.)',
                'Optional activities & tour extensions unless stated',
            ];

        return view('tours.show', compact('tour', 'relatedTours', 'media', 'gallery', 'videoUrl', 'faqs', 'exclusions'));
    }

    public function enquire(Request $request)
    {
        $request->validate([
            'tour_id' => 'required|exists:tours,id',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:50',
            'travel_date' => 'nullable|date',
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
            'booking_type' => 'enquiry',
            'tour_id' => $request->tour_id,
            'customer_name' => $request->customer_name,
            'customer_email' => $request->customer_email,
            'customer_phone' => $request->customer_phone,
            'travel_date' => $request->travel_date,
            'guests_count' => $guests,
            'special_requirements' => $requirements,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Your enquiry has been successfully submitted! Avondora Travels will get in touch with you shortly.');
    }
}
