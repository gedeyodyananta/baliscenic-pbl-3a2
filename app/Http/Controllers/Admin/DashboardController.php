<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const ADMIN_COMMISSION_RATE = 0.10;

    public function index(Request $request)
    {
        $monthStart = $this->resolveMonth($request);
        $analytics = $this->monthlyAnalytics($monthStart);

        $latestReviews = Review::with(['booking.user', 'destination'])
            ->where('status', Review::STATUS_PENDING)
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', $analytics + [
            'latestReviews' => $latestReviews,
            'selectedMonth' => $monthStart->format('Y-m'),
            'selectedMonthLabel' => $monthStart->format('F Y'),
        ]);
    }

    public function exportSummary(Request $request)
    {
        $monthStart = $this->resolveMonth($request);
        $analytics = $this->monthlyAnalytics($monthStart);
        $monthLabel = $monthStart->format('F Y');

        return response()->streamDownload(function () use ($analytics, $monthLabel): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                throw new \RuntimeException('Unable to open CSV output stream.');
            }

            fwrite($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['Month', 'Section', 'Item', 'Bookings', 'Revenue (IDR)']);

            $summaryRows = [
                ['Bookings', $analytics['stats']['total_bookings'], ''],
                ['Revenue', '', $analytics['stats']['total_revenue']],
                ['Admin earnings (10%)', '', $analytics['stats']['admin_earnings']],
                ['Previous month revenue', '', $analytics['revenuePrevMonth']],
                ['Destinations', $analytics['stats']['total_destinations'], ''],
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
        }, 'dashboard-summary-' . $monthStart->format('Y-m') . '.csv', [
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

    private function monthlyAnalytics(CarbonImmutable $monthStart): array
    {
        $monthEnd = $monthStart->endOfMonth();
        $paidStatuses = [Booking::STATUS_PAID, Booking::STATUS_COMPLETED];
        $monthBookingsQuery = Booking::whereBetween('created_at', [$monthStart, $monthEnd]);
        $paidBookingsQuery = (clone $monthBookingsQuery)->whereIn('status', $paidStatuses);
        $monthlyBookingCount = (clone $monthBookingsQuery)->count();
        $revenueThisMonth = (float) (clone $paidBookingsQuery)->sum('total_amount');
        $adminEarningsThisMonth = $revenueThisMonth * self::ADMIN_COMMISSION_RATE;
        $paidTicketCount = (int) (clone $paidBookingsQuery)->sum('ticket_quantity');

        $previousMonthStart = $monthStart->subMonthNoOverflow();
        $revenuePrevMonth = (float) Booking::whereIn('status', $paidStatuses)
            ->whereBetween('created_at', [$previousMonthStart, $previousMonthStart->endOfMonth()])
            ->sum('total_amount');

        $destRevenueRows = Booking::with('destination')
            ->whereIn('status', $paidStatuses)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->get()
            ->groupBy(fn ($booking) => $booking->destination?->name ?? 'Other')
            ->map(fn ($group) => (float) $group->sum('total_amount'))
            ->sortDesc()
            ->take(5);
        $destRevenue = $destRevenueRows->values()->all();

        $weeklyLabels = [];
        $weeklyRevenue = [];
        $weeklyVolume = [];
        $today = CarbonImmutable::now();
        $weeklyEnd = $monthStart->format('Y-m') === $today->format('Y-m')
            ? $today->endOfDay()
            : $monthEnd;

        for ($weekStart = $monthStart; $weekStart->lessThanOrEqualTo($weeklyEnd); $weekStart = $weekStart->addDays(7)) {
            $weekEnd = $weekStart->addDays(6)->endOfDay();
            if ($weekEnd->greaterThan($weeklyEnd)) {
                $weekEnd = $weeklyEnd;
            }

            $weeklyLabels[] = $weekStart->format('d M') . ' - ' . $weekEnd->format('d M');
            $weekQuery = Booking::whereIn('status', $paidStatuses)
                ->whereBetween('created_at', [$weekStart, $weekEnd]);

            $weeklyRevenue[] = (float) (clone $weekQuery)->sum('total_amount');
            $weeklyVolume[] = (clone $weekQuery)->count();
        }

        $recentBookings = Booking::with(['user', 'destination'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->latest()
            ->limit(6)
            ->get();

        return [
            'stats' => [
                'total_bookings' => $monthlyBookingCount,
                'total_destinations' => Destination::count(),
                'pending_reviews' => Review::where('status', Review::STATUS_PENDING)->count(),
                'total_customers' => User::where('role', 'customer')->count(),
                'total_revenue' => $revenueThisMonth,
                'admin_earnings' => $adminEarningsThisMonth,
                'paid_ticket_count' => $paidTicketCount,
            ],
            'revenueThisMonth' => $revenueThisMonth,
            'revenuePrevMonth' => $revenuePrevMonth,
            'destLabels' => $destRevenueRows->keys()->values()->all(),
            'destRevenue' => $destRevenue,
            'destAdminEarnings' => array_map(
                fn ($revenue) => $revenue * self::ADMIN_COMMISSION_RATE,
                $destRevenue
            ),
            'weeklyLabels' => $weeklyLabels,
            'weeklyRevenue' => $weeklyRevenue,
            'weeklyVolume' => $weeklyVolume,
            'recentBookings' => $recentBookings,
        ];
    }
}
