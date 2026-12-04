<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Support\BaliTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $monthStart = $this->resolveMonth($request);
        $filters = $this->resolveFilters($request);
        $analytics = $this->monthlyAnalytics(
            $monthStart,
            $filters['destinationId'],
            $filters['status']
        );

        $latestReviews = Review::with(['booking.user', 'destination'])
            ->pending()
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', $analytics + [
            'latestReviews' => $latestReviews,
            'selectedMonth' => $monthStart->format('Y-m'),
            'selectedMonthLabel' => $monthStart->format('F Y'),
            'destinations' => Destination::orderBy('name')->get(['id', 'name']),
            'statuses' => Booking::allStatuses(),
            'selectedDestinationId' => $filters['destinationId'],
            'selectedStatus' => $filters['status'],
        ]);
    }

    public function exportSummary(Request $request)
    {
        $monthStart = $this->resolveMonth($request);
        $filters = $this->resolveFilters($request);
        $analytics = $this->monthlyAnalytics(
            $monthStart,
            $filters['destinationId'],
            $filters['status']
        );
        $monthLabel = $monthStart->format('F Y');

        return response()->streamDownload(function () use ($analytics, $monthLabel): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                throw new \RuntimeException('Unable to open CSV output stream.');
            }

            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, ['Month', 'Section', 'Item', 'Bookings', 'Revenue (IDR)']);

            $summaryRows = [
                ['Bookings', $analytics['stats']['total_bookings'], ''],
                ['Revenue', '', $analytics['stats']['total_revenue']],
                ['Website commission after discounts', '', $analytics['stats']['website_net_income']],
                ['Destination revenue', '', $analytics['stats']['destination_revenue']],
                ['Voucher discounts', '', $analytics['stats']['total_discounts']],
                ['Previous month revenue', '', $analytics['revenuePrevMonth']],
                ['Active destinations', $analytics['stats']['active_destinations'], ''],
                ['Pending reviews', $analytics['stats']['pending_reviews'], ''],
                ['Customers', $analytics['stats']['total_customers'], ''],
            ];

            foreach ($summaryRows as [$item, $bookings, $revenue]) {
                fputcsv($handle, [$monthLabel, 'Summary', $item, $bookings, $revenue]);
            }

            foreach ($analytics['destLabels'] as $index => $destination) {
                fputcsv($handle, [
                    $monthLabel,
                    'Destination',
                    $destination,
                    '',
                    $analytics['destRevenue'][$index],
                ]);
            }

            foreach ($analytics['weeklyLabels'] as $index => $week) {
                fputcsv($handle, [
                    $monthLabel,
                    'Week',
                    $week,
                    $analytics['weeklyVolume'][$index],
                    $analytics['weeklyRevenue'][$index],
                ]);
            }

            fclose($handle);
        }, 'dashboard-summary-'.$monthStart->format('Y-m').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveMonth(Request $request): CarbonImmutable
    {
        $value = $request->query('month');
        if ($value === null) {
            return CarbonImmutable::now(BaliTime::TIMEZONE)->startOfMonth();
        }

        if (! is_string($value) || preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $value) !== 1) {
            abort(422, 'The month must use the YYYY-MM format.');
        }

        $monthStart = CarbonImmutable::createFromFormat('!Y-m', $value, BaliTime::TIMEZONE);
        if ($monthStart === false) {
            abort(422, 'The selected month is invalid.');
        }

        return $monthStart;
    }

    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'destination_id' => [
                'nullable',
                'integer',
                Rule::exists((new Destination)->getTable(), 'id'),
            ],
            'status' => ['nullable', 'string', Rule::in(Booking::allStatuses())],
        ]);

        return [
            'destinationId' => isset($validated['destination_id'])
                ? (int) $validated['destination_id']
                : null,
            'status' => $validated['status'] ?? null,
        ];
    }

    private function monthlyAnalytics(
        CarbonImmutable $monthStart,
        ?int $destinationId = null,
        ?string $status = null
    ): array {
        $monthEnd = $monthStart->endOfMonth();
        $paidStatuses = [Booking::STATUS_PAID, Booking::STATUS_COMPLETED];
        $bookingQueryForPeriod = function (
            CarbonImmutable $start,
            CarbonImmutable $end
        ) use ($destinationId, $status): Builder {
            $query = Booking::whereBetween('created_at', [$start->utc(), $end->utc()]);

            if ($destinationId !== null) {
                $query->where('destination_id', $destinationId);
            }
            if ($status !== null) {
                $query->where('status', $status);
            }

            return $query;
        };

        $monthBookingsQuery = $bookingQueryForPeriod($monthStart, $monthEnd);
        $paidBookingsQuery = (clone $monthBookingsQuery)->whereIn('status', $paidStatuses);
        $monthlyBookingCount = (clone $monthBookingsQuery)->count();
        $revenueThisMonth = (float) (clone $paidBookingsQuery)->sum('total_amount');
        $websiteNetIncomeThisMonth = (float) (clone $paidBookingsQuery)->sum('commission_amount');
        $destinationRevenueThisMonth = (float) (clone $paidBookingsQuery)->sum('destination_revenue_amount');
        $discountsThisMonth = (float) (clone $paidBookingsQuery)->sum('discount_amount');
        $paidTicketCount = (int) (clone $paidBookingsQuery)->sum('ticket_quantity');

        $previousMonthStart = $monthStart->subMonthNoOverflow();
        $revenuePrevMonth = (float) $bookingQueryForPeriod(
            $previousMonthStart,
            $previousMonthStart->endOfMonth()
        )
            ->whereIn('status', $paidStatuses)
            ->sum('total_amount');

        $destRevenueRows = $bookingQueryForPeriod($monthStart, $monthEnd)
            ->with('destination')
            ->whereIn('status', $paidStatuses)
            ->get()
            ->groupBy(fn ($booking) => $booking->destination?->name ?? 'Other')
            ->map(fn ($group) => (float) $group->sum('total_amount'))
            ->sortDesc()
            ->take(5);
        $destRevenue = $destRevenueRows->values()->all();
        $destCommission = $bookingQueryForPeriod($monthStart, $monthEnd)
            ->with('destination')
            ->whereIn('status', $paidStatuses)
            ->get()
            ->groupBy(fn ($booking) => $booking->destination?->name ?? 'Other')
            ->map(fn ($group) => (float) $group->sum('commission_amount'));

        // ── Monthly-to-Date (MTD) daily chart ──────────────────────────────
        // Always start from day 1 of the selected month.
        // End at today if the selected month is current, or at the last day of
        // the month if it is a past month. Each data point = one calendar day.
        $weeklyLabels  = [];
        $weeklyRevenue = [];
        $weeklyVolume  = [];
        $today        = CarbonImmutable::now(BaliTime::TIMEZONE);
        $mtdEnd       = $monthStart->format('Y-m') === $today->format('Y-m')
            ? $today->startOfDay()       // current month: up to today
            : $monthEnd->startOfDay();   // past month: full month

        // Build one entry per day from the 1st to $mtdEnd (inclusive)
        // We collect all paid bookings for the month once, then bucket by day.
        $mtdBookings = Booking::with([])
            ->whereBetween('created_at', [$monthStart->utc(), $mtdEnd->endOfDay()->utc()])
            ->when($destinationId !== null, fn ($q) => $q->where('destination_id', $destinationId))
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->get(['created_at', 'status', 'total_amount']);

        // Index by date string for O(1) lookup
        $revenueByDay = [];
        $volumeByDay  = [];
        foreach ($mtdBookings as $b) {
            $day = $b->created_at->timezone(BaliTime::TIMEZONE)->format('Y-m-d');
            if (in_array($b->status, $paidStatuses, true)) {
                $revenueByDay[$day] = ($revenueByDay[$day] ?? 0.0) + (float) $b->total_amount;
            }
            $volumeByDay[$day] = ($volumeByDay[$day] ?? 0) + 1;
        }

        for ($day = $monthStart; $day->lessThanOrEqualTo($mtdEnd); $day = $day->addDay()) {
            $key              = $day->format('Y-m-d');
            $weeklyLabels[]   = $day->format('d M');
            $weeklyRevenue[]  = $revenueByDay[$key] ?? 0.0;
            $weeklyVolume[]   = $volumeByDay[$key]  ?? 0;
        }

        $recentBookings = $bookingQueryForPeriod($monthStart, $monthEnd)
            ->with(['user', 'destination'])
            ->latest()
            ->limit(6)
            ->get();

        return [
            'stats' => [
                'total_bookings' => $monthlyBookingCount,
                'active_destinations' => Destination::where('is_active', true)->count(),
                'pending_reviews' => Review::pending()->count(),
                'total_customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
                'total_revenue' => $revenueThisMonth,
                'website_net_income' => $websiteNetIncomeThisMonth,
                'destination_revenue' => $destinationRevenueThisMonth,
                'total_discounts' => $discountsThisMonth,
                'paid_ticket_count' => $paidTicketCount,
            ],
            'revenueThisMonth' => $revenueThisMonth,
            'revenuePrevMonth' => $revenuePrevMonth,
            'destLabels' => $destRevenueRows->keys()->values()->all(),
            'destRevenue' => $destRevenue,
            'destWebsiteNetIncome' => $destRevenueRows->keys()
                ->map(fn ($name) => (float) ($destCommission[$name] ?? 0))
                ->values()
                ->all(),
            'weeklyLabels' => $weeklyLabels,
            'weeklyRevenue' => $weeklyRevenue,
            'weeklyVolume' => $weeklyVolume,
            'recentBookings' => $recentBookings,
        ];
    }
}
