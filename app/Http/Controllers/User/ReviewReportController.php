<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use App\Models\ReviewReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ReviewReportController extends Controller
{
    public function store(Request $request, Review $review)
    {
        $data = $request->validateWithBag('reviewReport'.$review->id, [
            'category' => ['required', Rule::in(ReviewReport::CATEGORIES)], 'comment' => 'nullable|string|max:1000',
        ]);
        $reported = DB::transaction(function () use ($review, $request, $data): bool {
            Booking::whereKey($review->booking_id)->lockForUpdate()->firstOrFail();
            $published = Review::approved()->whereKey($review->id)->lockForUpdate()->firstOrFail();

            return ReviewReport::firstOrCreate(
                ['review_id' => $published->id, 'reporter_id' => $request->user()->id],
                [
                    'category' => $data['category'], 'comment' => $data['comment'] ?? null, 'status' => ReviewReport::PENDING,
                    'review_snapshot' => ['rating' => $published->rating, 'comment' => $published->comment],
                ],
            )->wasRecentlyCreated;
        }, 3);

        $message = __('review.'.($reported ? 'report_submitted' : 'report_already_submitted'));

        return $request->expectsJson()
            ? response()->json([
                'outcome' => $reported ? 'created' : 'duplicate',
                'message' => $message,
            ], $reported ? 201 : 200)
            : back()->withFragment('report-review-'.$review->id)->with($reported ? 'success' : 'info', $message);
    }
}
