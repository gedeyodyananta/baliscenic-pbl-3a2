<?php

namespace App\Http\Controllers;

use App\Models\Tour;
use App\Models\DayTour;
use App\Models\Booking;
use App\Support\FormOptions;
use App\Support\Site;
use App\Support\Pages;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index()
    {
        $tours = Tour::published()->orderBy('title')->get();
        $dayTours = DayTour::published()->orderBy('title')->get();
        $page = Pages::get('plan');
        $intro = $page['intro'] ?? [];
        $steps = $page['steps'] ?? [];
        $sidebar = $page['sidebar'] ?? [];
        $interests = FormOptions::get('interests', $page['interests'] ?? []);
        $trust = $page['trust'] ?? [];
        $success = $page['success'] ?? [];
        $whatsapp = Site::whatsappUrl();

        return view('plan.index', compact(
            'tours',
            'dayTours',
            'intro',
            'steps',
            'sidebar',
            'interests',
            'trust',
            'success',
            'whatsapp'
        ));
    }

    public function submit(Request $request)
    {
        $validated = $request->validate([
            'journey_type' => 'required|in:multi_day,day_tour',
            'tour_id' => 'nullable|integer|exists:tours,id',
            'day_tour_id' => 'nullable|integer|exists:day_tours,id',
            'travel_date' => 'required|date|after:today',
            'departure_date' => 'nullable|date',
            'travel_month' => 'nullable|string|max:40|' . FormOptions::validationInRule('travel_months'),
            'duration_range' => 'nullable|string|max:40|' . FormOptions::validationInRule('duration_ranges'),
            'arrival_airport' => 'nullable|string|max:80|' . FormOptions::validationInRule('arrival_airports'),
            'hotel_category' => 'nullable|string|max:80|' . FormOptions::validationInRule('hotel_categories'),
            'room_type' => 'nullable|string|max:80|' . FormOptions::validationInRule('room_types'),
            'interests' => 'nullable|array',
            'interests.*' => 'string|max:40|' . FormOptions::validationInRule('interests'),
            'title' => 'nullable|string|max:10|' . FormOptions::validationInRule('titles'),
            'first_name' => 'required|string|max:60',
            'last_name' => 'required|string|max:60',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|max:30',
            'country' => 'required|string|max:80|' . FormOptions::validationInRule('countries'),
            'adults' => FormOptions::travellerRule('adults'),
            'children' => FormOptions::travellerRule('children'),
            'infants' => FormOptions::travellerRule('infants'),
            'children_ages' => 'nullable|string|max:80',
            'budget' => 'nullable|' . FormOptions::validationInRule('budget_ranges'),
            'preferences' => 'nullable|string|max:2000',
            'name' => 'nullable|string|max:120',
            'guests' => 'nullable|integer|min:1|max:20',
        ]);

        $fullName = trim(($validated['title'] ?? '') . ' ' . $validated['first_name'] . ' ' . $validated['last_name']);
        $adults = FormOptions::travellerCount('adults', $validated['adults'] ?? null);
        $children = FormOptions::travellerCount('children', $validated['children'] ?? null);
        $infants = FormOptions::travellerCount('infants', $validated['infants'] ?? null);
        $guests = FormOptions::totalGuests($adults, $children, $infants);

        $details = [];
        $details[] = 'Journey type: ' . ($validated['journey_type'] === 'multi_day' ? 'Multi-Day Journey' : 'Day Tour');
        if (!empty($validated['travel_month'])) {
            $details[] = 'Preferred month: ' . $validated['travel_month'];
        }
        if (!empty($validated['duration_range'])) {
            $details[] = 'Duration range: ' . $validated['duration_range'];
        }
        if (!empty($validated['departure_date'])) {
            $details[] = 'Departure date: ' . $validated['departure_date'];
        }
        if (!empty($validated['arrival_airport'])) {
            $details[] = 'Arrival airport: ' . $validated['arrival_airport'];
        }
        if (!empty($validated['hotel_category'])) {
            $details[] = 'Hotel category: ' . $validated['hotel_category'];
        }
        if (!empty($validated['room_type'])) {
            $details[] = 'Room type: ' . $validated['room_type'];
        }
        if (!empty($validated['interests'])) {
            $details[] = 'Interests: ' . implode(', ', $validated['interests']);
        }
        $details[] = 'Travellers: ' . FormOptions::travellerSummary($adults, $children, $infants, $validated['children_ages'] ?? null);
        if (!empty($validated['budget'])) {
            $details[] = 'Budget: ' . (FormOptions::budgetLabel($validated['budget']) ?? $validated['budget']);
        }
        $details[] = 'Country: ' . $validated['country'];
        if (!empty($validated['preferences'])) {
            $details[] = 'Special requests: ' . $validated['preferences'];
        }

        Booking::create([
            'booking_type' => $validated['journey_type'] === 'day_tour' ? 'day_tour' : 'enquiry',
            'user_id' => auth()->id(), // link to logged-in user if available
            'tour_id' => ($validated['journey_type'] === 'multi_day' && !empty($validated['tour_id'])) ? $validated['tour_id'] : null,
            'day_tour_id' => ($validated['journey_type'] === 'day_tour' && !empty($validated['day_tour_id'])) ? $validated['day_tour_id'] : null,
            'customer_name' => $fullName,
            'customer_email' => $validated['email'],
            'customer_phone' => $validated['phone'],
            'country' => $validated['country'],
            'travel_date' => $validated['travel_date'],
            'guests_count' => $guests,
            'special_requirements' => implode("\n", $details),
            'status' => 'pending',
        ]);

        return redirect('/plan')->with('success', Pages::section('plan', 'success')['message'] ?? 'Your journey request has been submitted! We\'ll be in touch within 24 hours.');
    }
}
