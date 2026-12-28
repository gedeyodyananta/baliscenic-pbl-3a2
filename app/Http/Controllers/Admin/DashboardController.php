<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Support\BaliTime;
use App\Support\CsvCell;
use App\Support\CsvExport;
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

        $pendingReviews = Review::pending();
        $latestReviews = (clone $pendingReviews)->with(['booking.user', 'destination'])
            ->latest()
            ->latest('id')
            ->limit(3)
            ->get();

        $bookings = Booking::recentActivity();

        return view('admin.dashboard.index', $analytics + [
            'recentBookings' => (clone $bookings)->with('destination')->latest()->latest('id')->limit(6)->get(),
            'recentBookingCount' => $bookings->count(),
            'latestReviews' => $latestReviews,
            'pendingReviewCount' => $analytics['stats']['pending_reviews'],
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
        $filename = 'ringkasan-dasbor-'.$monthStart->format('Y-m').'.csv';

        return CsvExport::download($filename, function (callable $row) use ($analytics, $monthStart): void {
            $monthLabel = $monthStart->locale('id')->translatedFormat('F Y');
            $row([
                'Bulan', 'Bagian', 'Item', 'Pemesanan', 'Pembayaran tiket (Rp)',
                'Penjualan kotor (Rp)', 'Komisi Bali Scenic (Rp)', 'Bagian destinasi (Rp)', 'Potongan voucher (Rp)', 'Tiket',
            ]);

            $summaryRows = [
                ['Pemesanan', $analytics['stats']['total_bookings'], ''],
                ['Penjualan tiket terverifikasi', '', $analytics['stats']['total_revenue'], $analytics['stats']['gross_sales'],
                    $analytics['stats']['website_net_income'], $analytics['stats']['destination_revenue'], $analytics['stats']['total_discounts'], $analytics['stats']['paid_ticket_count']],
                ['Pembayaran tiket bulan sebelumnya', '', $analytics['revenuePrevMonth']],
                ['Destinasi aktif', $analytics['stats']['active_destinations'], ''],
                ['Ulasan menunggu', $analytics['stats']['pending_reviews'], ''],
                ['Pelanggan', $analytics['stats']['total_customers'], ''],
            ];

            foreach ($summaryRows as $values) {
                $item = array_shift($values);
                $row([
                    CsvCell::sanitize($monthLabel),
                    'Ringkasan',
                    CsvCell::sanitize($item),
                    ...array_pad($values, 7, ''),
                ]);
            }

            foreach ($analytics['destinationSalesBreakdown'] as $destination) {
                $row([
                    CsvCell::sanitize($monthLabel),
                    'Destinasi',
                    CsvCell::sanitize($destination->dest_name),
                    $destination->booking_count,
                    (float) $destination->sales_paid,
                    (float) $destination->sales_gross,
                    (float) $destination->commission,
                    (float) $destination->destination_share,
                    (float) $destination->discounts,
                    $destination->ticket_count,
                ]);
            }

            $totals = $analytics['destinationSalesTotals'];
            $row([
                CsvCell::sanitize($monthLabel), 'Total destinasi', 'Total',
                $totals->booking_count, (float) $totals->sales_paid, (float) $totals->sales_gross, (float) $totals->commission,
                (float) $totals->destination_share, (float) $totals->discounts, $totals->ticket_count,
            ]);

            foreach ($analytics['weeklyRevenue'] as $index => $revenue) {
                $row([
                    CsvCell::sanitize($monthLabel),
                    'Harian (WITA)',
                    $monthStart->addDays($index)->toDateString(),
                    $analytics['weeklyVolume'][$index],
                    $revenue,
                    '', '', '', '', '',
                ]);
            }

        }, ['Cache-Control' => 'private, no-store']);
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
            $query = Booking::whereBetween('bookings.created_at', [$start->utc(), $end->utc()]);

            if ($destinationId !== null) {
                $query->where('bookings.destination_id', $destinationId);
            }
            if ($status !== null) {
                $query->where('bookings.status', $status);
            }

            return $query;
        };

        $monthBookingsQuery = $bookingQueryForPeriod($monthStart, $monthEnd);
        $verifiedSales = fn (Builder $query): Builder => $query
            ->whereIn('bookings.status', $paidStatuses)
            ->withVerifiedPaymentEvidence();
        $monthSales = $verifiedSales(clone $monthBookingsQuery);
        $periodTotals = (clone $monthSales)
            ->selectRaw('SUM(total_amount) as total_revenue, SUM(subtotal_amount) as gross_sales,
                SUM(commission_amount) as commission_total, SUM(destination_revenue_amount) as destination_revenue_total,
                SUM(discount_amount) as discount_total, SUM(ticket_quantity) as paid_ticket_count')
            ->first();

        $revenueThisMonth = (float) ($periodTotals->total_revenue ?? 0);

        $previousMonthStart = $monthStart->subMonthNoOverflow();
        $revenuePrevMonth = (float) $verifiedSales($bookingQueryForPeriod(
            $previousMonthStart,
            $previousMonthStart->endOfMonth()
        ))->sum('total_amount');

        $destinationRevenueRows = (clone $monthSales)
            ->leftJoin('destinations', 'destinations.id', '=', 'bookings.destination_id')
            ->selectRaw("bookings.destination_id, COALESCE(destinations.name, 'Lainnya') as dest_name, COUNT(*) as booking_count,
                SUM(bookings.ticket_quantity) as ticket_count,
                SUM(bookings.subtotal_amount) as sales_gross, SUM(bookings.total_amount) as sales_paid,
                SUM(bookings.commission_amount) as commission, SUM(bookings.destination_revenue_amount) as destination_share,
                SUM(bookings.discount_amount) as discounts")
            ->groupBy('bookings.destination_id', 'destinations.name')
            ->orderByDesc('sales_gross')
            ->orderBy('dest_name')
            ->orderBy('bookings.destination_id')
            ->toBase()->get();

        $sales = $destinationRevenueRows->keyBy('destination_id');
        $zeroSales = Destination::query()
            ->when($destinationId !== null, fn (Builder $query) => $query->whereKey($destinationId))
            ->get(['id', 'name'])->toBase()
            ->reject(fn (Destination $destination) => $sales->has($destination->id))
            ->map(fn (Destination $destination) => (object) [
                'dest_name' => $destination->name, 'booking_count' => 0, 'ticket_count' => 0,
                'sales_gross' => 0, 'sales_paid' => 0, 'commission' => 0, 'destination_share' => 0, 'discounts' => 0,
            ]);
        $destinationSalesBreakdown = $destinationRevenueRows->concat($zeroSales)
            ->sortBy([['sales_gross', 'desc'], ['dest_name', 'asc']])->values();
        $destinationSalesTotals = (object) [
            'booking_count' => $destinationSalesBreakdown->sum('booking_count'),
            'ticket_count' => (int) ($periodTotals->paid_ticket_count ?? 0),
            'sales_gross' => $periodTotals->gross_sales ?? 0,
            'sales_paid' => $periodTotals->total_revenue ?? 0,
            'commission' => $periodTotals->commission_total ?? 0,
            'destination_share' => $periodTotals->destination_revenue_total ?? 0,
            'discounts' => $periodTotals->discount_total ?? 0,
        ];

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

        $dailyBookings = $bookingQueryForPeriod($monthStart, $mtdEnd->endOfDay());
        $revenueByDay = [];
        $volumeByDay  = [];
        foreach ((clone $dailyBookings)->select('created_at')->cursor() as $booking) {
            $day = $booking->created_at->timezone(BaliTime::TIMEZONE)->toDateString();
            $volumeByDay[$day] = ($volumeByDay[$day] ?? 0) + 1;
        }
        foreach ($verifiedSales($dailyBookings)->select(['created_at', 'total_amount'])->cursor() as $booking) {
            $day = $booking->created_at->timezone(BaliTime::TIMEZONE)->toDateString();
            $revenueByDay[$day] = ($revenueByDay[$day] ?? 0.0) + (float) $booking->total_amount;
        }

        for ($day = $monthStart; $day->lessThanOrEqualTo($mtdEnd); $day = $day->addDay()) {
            $key              = $day->format('Y-m-d');
            $weeklyLabels[]   = $day->locale('id')->translatedFormat('d M');
            $weeklyRevenue[]  = $revenueByDay[$key] ?? 0.0;
            $weeklyVolume[]   = $volumeByDay[$key]  ?? 0;
        }

        return [
            'stats' => [
                'total_bookings' => $monthBookingsQuery->count(),
                'active_destinations' => Destination::where('is_active', true)->count(),
                'pending_reviews' => Review::pending()->count(),
                'total_customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
                'total_revenue' => $revenueThisMonth,
                'gross_sales' => (float) ($periodTotals->gross_sales ?? 0),
                'website_net_income' => (float) ($periodTotals->commission_total ?? 0),
                'destination_revenue' => (float) ($periodTotals->destination_revenue_total ?? 0),
                'total_discounts' => (float) ($periodTotals->discount_total ?? 0),
                'paid_ticket_count' => (int) ($periodTotals->paid_ticket_count ?? 0),
            ],
            'revenueThisMonth' => $revenueThisMonth,
            'revenuePrevMonth' => $revenuePrevMonth,
            'destinationRevenueRows' => $destinationRevenueRows,
            'destinationSalesBreakdown' => $destinationSalesBreakdown,
            'destinationSalesTotals' => $destinationSalesTotals,
            'weeklyLabels' => $weeklyLabels,
            'weeklyRevenue' => $weeklyRevenue,
            'weeklyVolume' => $weeklyVolume,
        ];
    }
}
