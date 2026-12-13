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
            ->latest()
            ->limit(5)
            ->get();

        // Attention: bookings needing action right now (unfiltered, operational)
        $awaitingVerification = Booking::where('status', Booking::STATUS_AWAITING_VERIFICATION)
            ->with(['destination', 'user'])
            ->latest()
            ->limit(10)
            ->get();

        $pendingReviewCount = Review::pending()->count();

        return view('admin.dashboard.index', $analytics + [
            'latestReviews' => $latestReviews,
            'awaitingVerification' => $awaitingVerification,
            'pendingReviewCount' => $pendingReviewCount,
            'selectedMonth' => $monthStart->format('Y-m'),
            'selectedMonthLabel' => $monthStart->locale('id')->translatedFormat('F Y'),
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
        $monthLabel = $monthStart->locale('id')->translatedFormat('F Y');

        return response()->streamDownload(function () use ($analytics, $monthLabel): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                throw new \RuntimeException('Unable to open CSV output stream.');
            }

            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($handle, ['Bulan', 'Bagian', 'Item', 'Pemesanan', 'Pendapatan (Rp)'], escape: '');

            $summaryRows = [
                ['Pemesanan', $analytics['stats']['total_bookings'], ''],
                ['Pendapatan', '', $analytics['stats']['total_revenue']],
                ['Komisi Bali Scenic setelah potongan', '', $analytics['stats']['website_net_income']],
                ['Pendapatan destinasi', '', $analytics['stats']['destination_revenue']],
                ['Potongan voucher', '', $analytics['stats']['total_discounts']],
                ['Pendapatan bulan sebelumnya', '', $analytics['revenuePrevMonth']],
                ['Destinasi aktif', $analytics['stats']['active_destinations'], ''],
                ['Ulasan menunggu', $analytics['stats']['pending_reviews'], ''],
                ['Pelanggan', $analytics['stats']['total_customers'], ''],
            ];

            foreach ($summaryRows as [$item, $bookings, $revenue]) {
                fputcsv($handle, [
                    \App\Support\CsvCell::sanitize($monthLabel),
                    'Ringkasan',
                    \App\Support\CsvCell::sanitize($item),
                    $bookings,
                    $revenue,
                ], escape: '');
            }

            foreach ($analytics['destLabels'] as $index => $destination) {
                fputcsv($handle, [
                    \App\Support\CsvCell::sanitize($monthLabel),
                    'Destinasi',
                    \App\Support\CsvCell::sanitize($destination),
                    '',
                    $analytics['destRevenue'][$index],
                ], escape: '');
            }

            foreach ($analytics['weeklyLabels'] as $index => $week) {
                fputcsv($handle, [
                    \App\Support\CsvCell::sanitize($monthLabel),
                    'Minggu',
                    \App\Support\CsvCell::sanitize($week),
                    $analytics['weeklyVolume'][$index],
                    $analytics['weeklyRevenue'][$index],
                ], escape: '');
            }

            fclose($handle);
        }, 'ringkasan-dasbor-'.$monthStart->format('Y-m').'.csv', [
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
            abort(422, 'Format bulan harus YYYY-MM.');
        }

        $monthStart = CarbonImmutable::createFromFormat('!Y-m', $value, BaliTime::TIMEZONE);
        if ($monthStart === false) {
            abort(422, 'Bulan yang dipilih tidak sesuai.');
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
        $paidStatusPlaceholders = implode(', ', array_fill(0, count($paidStatuses), '?'));
        $periodTotals = (clone $monthBookingsQuery)
            ->selectRaw(
                "COUNT(*) as total_bookings,
                 COALESCE(SUM(CASE WHEN status IN ({$paidStatusPlaceholders}) THEN total_amount ELSE 0 END), 0) as total_revenue,
                 COALESCE(SUM(CASE WHEN status IN ({$paidStatusPlaceholders}) THEN commission_amount ELSE 0 END), 0) as commission_total,
                 COALESCE(SUM(CASE WHEN status IN ({$paidStatusPlaceholders}) THEN destination_revenue_amount ELSE 0 END), 0) as destination_revenue_total,
                 COALESCE(SUM(CASE WHEN status IN ({$paidStatusPlaceholders}) THEN discount_amount ELSE 0 END), 0) as discount_total,
                 COALESCE(SUM(CASE WHEN status IN ({$paidStatusPlaceholders}) THEN ticket_quantity ELSE 0 END), 0) as paid_ticket_count",
                array_merge($paidStatuses, $paidStatuses, $paidStatuses, $paidStatuses, $paidStatuses)
            )
            ->first();

        $monthlyBookingCount = (int) ($periodTotals->total_bookings ?? 0);
        $revenueThisMonth = (float) ($periodTotals->total_revenue ?? 0);
        $websiteNetIncomeThisMonth = (float) ($periodTotals->commission_total ?? 0);
        $destinationRevenueThisMonth = (float) ($periodTotals->destination_revenue_total ?? 0);
        $discountsThisMonth = (float) ($periodTotals->discount_total ?? 0);
        $paidTicketCount = (int) ($periodTotals->paid_ticket_count ?? 0);

        $previousMonthStart = $monthStart->subMonthNoOverflow();
        $revenuePrevMonth = (float) $bookingQueryForPeriod(
            $previousMonthStart,
            $previousMonthStart->endOfMonth()
        )
            ->whereIn('status', $paidStatuses)
            ->sum('total_amount');

        $destAggregates = Booking::query()
            ->leftJoin('destinations', 'destinations.id', '=', 'bookings.destination_id')
            ->whereBetween('bookings.created_at', [$monthStart->utc(), $monthEnd->utc()])
            ->when($destinationId !== null, fn ($q) => $q->where('bookings.destination_id', $destinationId))
            ->when($status !== null, fn ($q) => $q->where('bookings.status', $status))
            ->whereIn('bookings.status', $paidStatuses)
            ->selectRaw("COALESCE(destinations.name, 'Lainnya') as dest_name, COALESCE(SUM(bookings.total_amount), 0) as revenue_sum, COALESCE(SUM(bookings.commission_amount), 0) as commission_sum")
            ->groupByRaw("COALESCE(destinations.name, 'Lainnya')")
            ->orderByDesc('revenue_sum')
            ->limit(5)
            ->get();

        $destRevenueRows = $destAggregates->pluck('revenue_sum', 'dest_name')->map(fn ($v) => (float) $v);
        $destRevenue = $destRevenueRows->values()->all();
        $destCommission = $destAggregates->pluck('commission_sum', 'dest_name')->map(fn ($v) => (float) $v);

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
            $weeklyLabels[]   = $day->locale('id')->translatedFormat('d M');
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
