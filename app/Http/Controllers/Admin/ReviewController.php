<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DayTour;
use App\Models\Review;
use App\Models\Tour;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['tour', 'dayTour', 'user'])->latest();

        $pendingCount  = Review::where('status', 'pending')->count();
        $approvedCount = Review::where('status', 'approved')->count();
        $flaggedCount  = Review::where('status', 'flagged')->count();
        $totalCount    = Review::count();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reviews = $query->paginate(50)->withQueryString();

        return view('admin.reviews.index', compact(
            'reviews', 'pendingCount', 'approvedCount', 'flaggedCount', 'totalCount'
        ));
    }

    public function create()
    {
        return view('admin.reviews.form', [
            'review' => new Review(),
            'tours' => Tour::orderBy('title')->get(),
            'dayTours' => DayTour::orderBy('title')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Review::create($this->validated($request));

        return redirect()->route('admin.reviews.index')->with('success', 'Review added.');
    }

    public function edit(Review $review)
    {
        return view('admin.reviews.form', [
            'review' => $review,
            'tours' => Tour::orderBy('title')->get(),
            'dayTours' => DayTour::orderBy('title')->get(),
        ]);
    }

    public function update(Request $request, Review $review)
    {
        $review->update($this->validated($request));

        return redirect()->route('admin.reviews.index')->with('success', 'Review updated.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('success', 'Review deleted.');
    }

    public function approve(Review $review)
    {
        $review->update(['status' => 'approved']);

        return back()->with('success', 'Review approved.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_country' => 'nullable|string|max:80',
            'rating' => 'required|integer|min:1|max:5',
            'content' => 'required|string|max:2000',
            'tour_id' => 'nullable|exists:tours,id',
            'day_tour_id' => 'nullable|exists:day_tours,id',
            'status' => 'required|in:pending,approved',
        ]);
    }
}
