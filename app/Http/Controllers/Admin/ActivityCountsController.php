<?php

namespace App\Http\Controllers\Admin;

use App\Models\ContactInquiry;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\SystemFeedback;
use Illuminate\Http\JsonResponse;

final class ActivityCountsController
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'reviews' => Review::pending()->count(),
            'reports' => ReviewReport::pending()->count(),
            'feedback' => ContactInquiry::unread()->count() + SystemFeedback::where('status', 'new')->count(),
        ])->header('Cache-Control', 'private, no-store');
    }
}
