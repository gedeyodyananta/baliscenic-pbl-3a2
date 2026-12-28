<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use App\Models\SystemFeedback;
use App\Support\BaliTime;
use App\Support\CsvCell;
use App\Support\CsvExport;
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
        $periods = SystemFeedback::query()->selectRaw("substr($localDay, 1, 7) as period")
            ->groupBy('period')->pluck('period');
        if (isset($filters['month'])) {
            $periods->push($filters['month']);
        }
        $periods = $periods->unique()->sortDesc()->values();
        $trend = (clone $query)->selectRaw("$localDay as day, count(*) as total, avg(rating) as average")
            ->groupByRaw($localDay)->orderByDesc('day')->limit(30)->get()->reverse();
        $feedback = $query->with('booking')->latest('created_at')->latest('id')->paginate(20)->withQueryString();

        return response()->view('admin.system-feedback.index', compact('feedback', 'distribution', 'average', 'statuses', 'trend', 'filters', 'periods'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request)
    {
        $query = $this->filtered($this->filters($request));

        return CsvExport::download('masukan-situs.csv', function (callable $row) use ($query): void {
            $row([__('review.csv_date'), __('review.rating'), __('review.status'), __('review.csv_feedback')]);
            foreach ($query->latest('created_at')->latest('id')->cursor() as $entry) {
                $row([
                    $entry->created_at->timezone(BaliTime::TIMEZONE)->format('Y-m-d H:i:s'),
                    $entry->rating, __('review.feedback_status.'.$entry->status), CsvCell::sanitize($entry->comment),
                ]);
            }
        }, ['Cache-Control' => 'private, no-store']);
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
            'month' => ['nullable', 'date_format:Y-m', 'regex:/^[1-9][0-9]{3}-/'],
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
        if (isset($filters['month'])) {
            $month = CarbonImmutable::createFromFormat('!Y-m', $filters['month'], BaliTime::TIMEZONE);
            $query->where('created_at', '>=', $month->utc())
                ->where('created_at', '<', $month->addMonth()->utc());
        }

        return $query;
    }
}
