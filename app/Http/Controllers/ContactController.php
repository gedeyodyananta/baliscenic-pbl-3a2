<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\DayTour;
use App\Models\Booking;
use App\Support\FormOptions;
use App\Support\Site;
use App\Support\Pages;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function index()
    {
        $page = Pages::get('contact');
        $intro = $page['intro'] ?? [];
        $channels = $this->channels($page['channels'] ?? []);
        $office = $page['office'] ?? [];
        $gallery = $page['gallery'] ?? [];
        $trust = $page['trust'] ?? [];
        $faqs = $page['faqs'] ?? [];
        $whatsappConfig = config('contact.whatsapp', []);
        $whatsapp = array_merge($whatsappConfig, ['url' => Site::whatsappUrl()]);
        $tours = Tour::published()->orderBy('title')->get();
        $dayTours = DayTour::published()->orderBy('title')->get();

        return view('contact', compact(
            'intro',
            'channels',
            'office',
            'gallery',
            'trust',
            'faqs',
            'whatsapp',
            'tours',
            'dayTours'
        ));
    }

    public function submit(Request $request)
    {
        $validated = $request->validate([
            'journey_type' => 'required|' . FormOptions::validationInRule('journey_types'),
            'tour_id' => 'nullable|integer|exists:tours,id',
            'day_tour_id' => 'nullable|integer|exists:day_tours,id',
            'travel_date' => 'nullable|date|after:today',
            'adults' => FormOptions::travellerRule('adults'),
            'children' => FormOptions::travellerRule('children'),
            'infants' => FormOptions::travellerRule('infants'),
            'children_ages' => 'nullable|string|max:80',
            'budget' => 'nullable|' . FormOptions::validationInRule('budget_ranges'),
            'preferences' => 'required|string|max:2000',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:30',
            'country' => 'required|string|max:80|' . FormOptions::validationInRule('countries'),
        ]);

        $adults = FormOptions::travellerCount('adults', $validated['adults'] ?? null);
        $children = FormOptions::travellerCount('children', $validated['children'] ?? null);
        $infants = FormOptions::travellerCount('infants', $validated['infants'] ?? null);
        $guests = FormOptions::totalGuests($adults, $children, $infants);

        $requirements = $validated['preferences'];
        $requirements .= "\n\nCountry: " . $validated['country'];
        $requirements .= "\nTravellers: " . FormOptions::travellerSummary($adults, $children, $infants, $validated['children_ages'] ?? null);
        if (!empty($validated['budget'])) {
            $requirements .= "\nBudget: " . (FormOptions::budgetLabel($validated['budget']) ?? $validated['budget']);
        }
        if ($validated['journey_type'] === 'general') {
            $requirements .= "\nEnquiry type: Custom / General itinerary";
        }

        Booking::create([
            'booking_type' => $validated['journey_type'] === 'day_tour' ? 'day_tour' : 'enquiry',
            'tour_id' => ($validated['journey_type'] === 'multi_day' && !empty($validated['tour_id'])) ? $validated['tour_id'] : null,
            'day_tour_id' => ($validated['journey_type'] === 'day_tour' && !empty($validated['day_tour_id'])) ? $validated['day_tour_id'] : null,
            'customer_name' => $validated['name'],
            'customer_email' => $validated['email'],
            'customer_phone' => $validated['phone'],
            'country' => $validated['country'],
            'travel_date' => $validated['travel_date'] ?? now()->addDays(30)->format('Y-m-d'),
            'guests_count' => $guests,
            'special_requirements' => $requirements,
            'status' => 'pending',
        ]);

        return redirect()->route('contact')->with('success', 'Thank you! Your enquiry has been received. Avondora Travels will reply within 24 hours.');
    }

    private function channels(array $defaults): array
    {
        return [
            [
                'icon' => 'fa-location-dot',
                'title' => 'Office Address',
                'lines' => [Site::get('company_name'), Site::get('contact_address')],
                'link' => null,
            ],
            [
                'icon' => 'fa-phone',
                'title' => 'Phone',
                'lines' => [Site::get('contact_phone'), 'Hotline Support'],
                'link' => 'tel:' . preg_replace('/\D/', '', Site::get('contact_phone', '') ?? ''),
            ],
            [
                'icon' => 'fa-envelope',
                'title' => 'Email',
                'lines' => [Site::get('contact_email'), 'Enquiries'],
                'link' => 'mailto:' . Site::get('contact_email'),
            ],
            [
                'icon' => 'fa-brands fa-whatsapp',
                'title' => 'WhatsApp',
                'lines' => [Site::get('contact_phone'), 'Instant Reply — 24/7'],
                'link' => Site::whatsappUrl(),
            ],
        ];
    }
}
