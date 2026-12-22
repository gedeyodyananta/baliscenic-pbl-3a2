<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use App\Models\SystemFeedback;
use App\Support\BaliTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SystemFeedbackController extends Controller
{
    public function inquiries(Request $request)
    {
        $request->validate(['unread' => ['nullable', 'boolean']]);
        $unread = $request->boolean('unread');
        $inquiries = ContactInquiry::query()->when($unread, fn (Builder $query) => $query->unread())
            ->latest()->latest('id')->paginate(20)->withQueryString();

        return view('admin.system-feedback.inquiries', compact('inquiries', 'unread'));
    }

    public function readInquiry(ContactInquiry $inquiry)
    {
        ContactInquiry::unread()->whereKey($inquiry->id)->update(['read_at' => now()]);

        return back()->with('success', 'Pesan ditandai sudah dibaca.');
    }

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->filtered($filters);
        $distribution = (clone $query)->selectRaw('rating, count(*) as total')
            ->groupBy('rating')->pluck('total', 'rating');
        $average = (clone $query)->avg('rating');
        $statuses = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $localDay = $query->getModel()->getConnection()->getDriverName() === 'sqlite'
            ? "date(created_at, '+8 hours')" : 'DATE(DATE_ADD(created_at, INTERVAL 8 HOUR))';
        $trend = (clone $query)->selectRaw("$localDay as day, count(*) as total, avg(rating) as average")
            ->groupByRaw($localDay)->orderByDesc('day')->limit(30)->get()->reverse();
        $feedback = $query->with('booking')->latest('updated_at')->latest('id')->paginate(20)->withQueryString();

        return response()->view('admin.system-feedback.index', compact('feedback', 'distribution', 'average', 'statuses', 'trend', 'filters'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request)
    {
        $query = $this->filtered($this->filters($request));

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, [__('review.csv_date'), __('review.rating'), __('review.status'), __('review.csv_feedback')], escape: '');
            foreach ($query->lazyById() as $entry) {
                fputcsv($output, [
                    $entry->created_at->timezone(BaliTime::TIMEZONE)->format('Y-m-d H:i:s'),
                    $entry->rating, __('review.feedback_status.'.$entry->status), \App\Support\CsvCell::sanitize($entry->comment),
                ], escape: '');
            }
            fclose($output);
        }, 'masukan-situs.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function update(Request $request, SystemFeedback $feedback)
    {
        $feedback->update($request->validate(['status' => ['required', Rule::in(SystemFeedback::STATUSES)]]));

        return back()->with('success', __('review.feedback_saved'));
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in(SystemFeedback::STATUSES)],
            'rating' => 'nullable|integer|between:1,5',
            'search' => 'nullable|string|max:100',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
        ]);
    }

    private function filtered(array $filters): Builder
    {
        $query = SystemFeedback::query();
        foreach (['status', 'rating'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['search'])) {
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['search']));
            $query->whereRaw("lower(comment) like ? escape '!'", ['%'.$term.'%']);
        }
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', CarbonImmutable::parse($filters['from'], BaliTime::TIMEZONE)->startOfDay()->utc());
        }
        if (isset($filters['to'])) {
            $query->where('created_at', '<', CarbonImmutable::parse($filters['to'], BaliTime::TIMEZONE)->startOfDay()->addDay()->utc());
        }

        return $query;
    }
}
