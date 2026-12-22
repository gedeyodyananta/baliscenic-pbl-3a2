<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReviewReport;
use App\Services\Moderation\ReviewLifecycle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ReviewReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in([...ReviewReport::PRIMARY_STATUSES, ReviewReport::LEGACY_RESOLVED])],
        ]);
        $status = $data['status'] ?? ReviewReport::PENDING;
        $reports = ReviewReport::with('review.destination')
            ->when($status === ReviewReport::PENDING, fn ($query) => $query->pending(), fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();
        if ($reports->currentPage() > $reports->lastPage()) {
            return redirect()->to($reports->url($reports->lastPage()));
        }

        $hasHistory = $status === ReviewReport::LEGACY_RESOLVED
            || ReviewReport::where('status', ReviewReport::LEGACY_RESOLVED)->exists();

        return view('admin.reviews.reports', compact('reports', 'status', 'hasHistory'));
    }

    public function update(Request $request, ReviewReport $report, ReviewLifecycle $lifecycle)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(ReviewReport::DECISIONS)],
            'reason' => 'required|string|max:1000',
        ]);
        $decided = $lifecycle->decideReport($report, $request->user()->id, $data['status'], $data['reason']);

        return $decided
            ? back()->with('success', __('review.report_decision_saved'))
            : back()->with('info', __('review.report_decision_already_saved'));
    }
}
