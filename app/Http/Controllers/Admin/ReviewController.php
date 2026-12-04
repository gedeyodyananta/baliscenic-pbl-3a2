<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Review;
use App\Services\Moderation\ReviewLifecycle;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['booking.user', 'destination', 'rewardVoucher'])->latest();

        if ($request->input('status') === 'rejected') {
            $query->whereNotNull('rejection_reason');
        } elseif ($request->input('status') === 'unpublished') {
            $query->whereNotNull('unpublished_at');
        } elseif ($request->input('status') === Review::STATUS_PENDING) {
            $query->pending();
        } elseif ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('destination_id')) {
            $query->where('destination_id', $request->input('destination_id'));
        }

        $reviews = $query->paginate(20)->withQueryString();
        $destinations = Destination::orderBy('name')->get(['id', 'name']);

        return view('admin.reviews.index', compact('reviews', 'destinations'));
    }

    public function approve(Request $request, Review $review, ReviewLifecycle $lifecycle)
    {
        $result = $lifecycle->moderate($review, $request->user()->id, 'approve');

        return back()->with($result === 'approved' ? 'success' : 'error', __('review.'.$result));
    }

    public function reject(Request $request, Review $review, ReviewLifecycle $lifecycle)
    {
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $lifecycle->moderate($review, $request->user()->id, 'reject', $data['reason']);

        return back()->with('success', __('review.rejected'));
    }

    public function unpublish(Request $request, Review $review, ReviewLifecycle $lifecycle)
    {
        $lifecycle->moderate($review, $request->user()->id, 'unpublish');

        return back()->with('success', __('review.unpublished'));
    }

    public function destroy(Request $request, Review $review, ReviewLifecycle $lifecycle)
    {
        $lifecycle->moderate($review, $request->user()->id, 'remove');

        return back()->with('success', __('review.removed'));
    }
}
