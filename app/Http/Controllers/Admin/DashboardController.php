<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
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
            ->where('status', Review::STATUS_PENDING)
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
            return CarbonImmutable::now()->startOfMonth();
        }

        if (! is_string($value) || preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D', $value) !== 1) {
            abort(422, 'The month must use the YYYY-MM format.');
        }

        $monthStart = CarbonImmutable::createFromFormat('!Y-m', $value);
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
            $query = Booking::whereBetween('created_at', [$start, $end]);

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

        $weeklyLabels = [];
        $weeklyRevenue = [];
        $weeklyVolume = [];
        $today = CarbonImmutable::now();
        $weeklyEnd = $monthStart->format('Y-m') === $today->format('Y-m')
            ? $today->endOfDay()
            : $monthEnd;

        // Always show at least 4 weekly data points.
        // If the selected month is current and has fewer than 4 weeks elapsed,
        // extend the chart start back enough to fill 4 buckets.
        $chartStart = $monthStart;
        $weeksElapsed = (int) ceil($monthStart->diffInDays($weeklyEnd) / 7);
        if ($weeksElapsed < 4) {
            $chartStart = $weeklyEnd->subDays(27)->startOfDay(); // 4 weeks × 7 days - 1
        }

        for ($weekStart = $chartStart; $weekStart->lessThanOrEqualTo($weeklyEnd); $weekStart = $weekStart->addDays(7)) {
            $weekEnd = $weekStart->addDays(6)->endOfDay();
            if ($weekEnd->greaterThan($weeklyEnd)) {
                $weekEnd = $weeklyEnd;
            }

            $weeklyLabels[] = $weekStart->format('d M').' - '.$weekEnd->format('d M');
            $weekBookingQuery = $bookingQueryForPeriod($weekStart, $weekEnd);
            $weekRevenueQuery = (clone $weekBookingQuery)->whereIn('status', $paidStatuses);
            $weekVolumeQuery = $status === null
                ? (clone $weekBookingQuery)->whereIn('status', $paidStatuses)
                : clone $weekBookingQuery;

            $weeklyRevenue[] = (float) $weekRevenueQuery->sum('total_amount');
            $weeklyVolume[] = $weekVolumeQuery->count();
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
                'pending_reviews' => Review::where('status', Review::STATUS_PENDING)->count(),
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
