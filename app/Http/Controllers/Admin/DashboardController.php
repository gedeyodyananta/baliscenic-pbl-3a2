<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $paidStatuses = [Booking::STATUS_PAID, Booking::STATUS_COMPLETED];

        $stats = [
            'total_bookings' => Booking::count(),
            'total_destinations' => Destination::count(),
            'pending_reviews' => Review::where('status', Review::STATUS_PENDING)->count(),
            'total_customers' => User::where('role', 'customer')->count(),
            'total_revenue' => Booking::whereIn('status', $paidStatuses)->sum('total_amount'),
        ];

        $revenueThisMonth = (float) Booking::whereIn('status', $paidStatuses)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total_amount');

        $revenuePrevMonth = (float) Booking::whereIn('status', $paidStatuses)
            ->whereBetween('created_at', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])
            ->sum('total_amount');

        $destRevenueRows = Booking::with('destination')
            ->whereIn('status', $paidStatuses)
            ->get()
            ->groupBy(fn ($b) => $b->destination?->name ?? 'Other')
            ->map(fn ($group) => (float) $group->sum('total_amount'))
            ->sortDesc()
            ->take(5);

        $destLabels = $destRevenueRows->keys()->values()->all();
        $destRevenue = $destRevenueRows->values()->all();

        $weeklyLabels = [];
        $weeklyRevenue = [];
        $weeklyVolume = [];
        for ($i = 3; $i >= 0; $i--) {
            $start = now()->startOfWeek()->subWeeks($i);
            $end = $start->copy()->endOfWeek();
            $weeklyLabels[] = $start->format('d M');

            $weekQuery = Booking::whereIn('status', $paidStatuses)
                ->whereBetween('created_at', [$start, $end]);

            $weeklyRevenue[] = (float) (clone $weekQuery)->sum('total_amount');
            $weeklyVolume[] = (clone $weekQuery)->count();
        }

        $recentBookings = Booking::with(['user', 'destination'])
            ->latest()
            ->limit(6)
            ->get();

        $latestReviews = Review::with(['booking.user', 'destination'])
            ->where('status', Review::STATUS_PENDING)
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', compact(
            'stats',
            'revenueThisMonth',
            'revenuePrevMonth',
            'destLabels',
            'destRevenue',
            'weeklyLabels',
            'weeklyRevenue',
            'weeklyVolume',
            'recentBookings',
            'latestReviews'
        ));
    }
}
