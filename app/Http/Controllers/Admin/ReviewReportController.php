<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReviewReport;
use App\Services\Moderation\ReviewAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ReviewReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => 'nullable|in:pending,resolved,dismissed']);
        $status = $data['status'] ?? 'pending';
        $reports = ReviewReport::with('review.destination')->where('status', $status)
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.reviews.reports', compact('reports', 'status'));
    }

    public function update(Request $request, ReviewReport $report, ReviewAudit $audit)
    {
        $data = $request->validate(['status' => 'required|in:resolved,dismissed', 'reason' => 'required|string|max:1000']);
        DB::transaction(function () use ($report, $request, $data, $audit): void {
            $locked = ReviewReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return;
            }
            $locked->update([
                'status' => $data['status'], 'resolved_by' => $request->user()->id,
                'resolution_reason' => $data['reason'], 'resolved_at' => now(),
            ]);
            $audit->record($locked->review, 'report_'.$locked->status, 'manual', $locked->resolved_by,
                'pending', $locked->resolution_reason, reportId: $locked->id, next: $locked->status);
        }, 3);

        return back()->with('success', __('review.report_decision_saved'));
    }
}
