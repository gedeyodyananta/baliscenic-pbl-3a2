<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Review;
use App\Services\Moderation\ReviewLifecycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([Review::STATUS_PENDING, Review::STATUS_APPROVED, 'rejected', 'unpublished'])],
            'destination_id' => ['nullable', 'integer'],
        ]);
        $destinationId = $filters['destination_id'] ?? null;
        $destinationReviews = Review::query()->when($destinationId !== null, fn ($query) => $query->where('destination_id', $destinationId));
        $counts = [
            'total' => (clone $destinationReviews)->count(),
            'pending' => (clone $destinationReviews)->pending()->count(),
            'approved' => (clone $destinationReviews)->approved()->count(),
        ];

        $query = (clone $destinationReviews)->with(['booking.user', 'destination', 'rewardVoucher'])->latest()->latest('id');
        match ($filters['status'] ?? null) {
            Review::STATUS_PENDING => $query->pending(),
            Review::STATUS_APPROVED => $query->approved(),
            'rejected' => $query->rejected(),
            'unpublished' => $query->unpublished(),
            default => null,
        };

        $reviews = $query->paginate(20)->withQueryString();
        $destinations = Destination::orderBy('name')->get(['id', 'name']);

        return view('admin.reviews.index', compact('reviews', 'destinations', 'counts'));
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

        return back()->with('success', __('review.audit_action.review_rejected'));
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
