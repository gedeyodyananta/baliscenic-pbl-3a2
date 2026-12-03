<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['booking.user', 'destination'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('destination_id')) {
            $query->where('destination_id', $request->input('destination_id'));
        }

        $reviews = $query->paginate(20)->withQueryString();
        $destinations = Destination::orderBy('name')->get(['id', 'name']);

        return view('admin.reviews.index', compact('reviews', 'destinations'));
    }

    public function approve(Review $review)
    {
        $review->update(['status' => Review::STATUS_APPROVED]);

        return back()->with('success', 'Review approved.');
    }

    public function reject(Review $review)
    {
        $review->update(['status' => Review::STATUS_PENDING]);

        return back()->with('success', 'Review returned to pending.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted permanently.');
    }
}
