<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Tour;
use App\Models\DayTour;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function create(Request $request)
    {
        $tours    = Tour::published()->orderBy('title')->get();
        $dayTours = DayTour::published()->orderBy('title')->get();

        $selectedTourId    = $request->query('tour_id');
        $selectedDayTourId = $request->query('day_tour_id');

        return view('user.reviews.create', compact('tours', 'dayTours', 'selectedTourId', 'selectedDayTourId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tour_id'     => 'nullable|integer|exists:tours,id',
            'day_tour_id' => 'nullable|integer|exists:day_tours,id',
            'rating'      => 'required|integer|min:1|max:5',
            'content'     => 'required|string|min:20|max:2000',
        ]);

        if (empty($validated['tour_id']) && empty($validated['day_tour_id'])) {
            return back()->with('error', 'Please select a tour to review.');
        }

        $user = auth()->user();

        Review::create([
            'user_id'          => $user->id,
            'customer_name'    => $user->name,
            'customer_country' => null,
            'customer_photo'   => $user->photo,
            'tour_id'          => $validated['tour_id'] ?? null,
            'day_tour_id'      => $validated['day_tour_id'] ?? null,
            'rating'           => $validated['rating'],
            'content'          => $validated['content'],
            'status'           => 'pending', // admin must approve
        ]);

        return redirect()->route('profile.index')
            ->with('success', 'Thank you for your review! It will appear once approved by our team.');
    }
}
