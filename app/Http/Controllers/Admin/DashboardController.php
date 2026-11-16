<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // --- Status pills (8 counters) ---
        // $statusCounts: booking.status breakdown
        $statusCounts = [
            'pending'   => Booking::where('status', 'pending')->count(),
            'confirmed' => Booking::where('status', 'confirmed')->count(),
            'completed' => Booking::where('status', 'completed')->count(),
            'declined'  => Booking::where('status', 'declined')->count(),
            'expired'   => Booking::where('status', 'expired')->count(),
            'cancelled' => Booking::where('status', 'cancelled')->count(),
        ];

        // $paymentStatusCounts: payment_status breakdown
        $paymentStatusCounts = [
            'unpaid'               => Booking::where('payment_status', 'pending')
                                             ->whereNotIn('status', ['cancelled', 'declined', 'expired'])->count(),
            'pending_verification' => Booking::where('payment_status', 'verifying')->count(),
            'paid'                 => Booking::where('payment_status', 'paid')
                                             ->whereIn('status', ['confirmed', 'completed'])->count(),
        ];

        // --- Metrics: tickets this month ---
        $monthStart = now()->startOfMonth();
        $monthEnd   = now()->endOfMonth();

        $ticketsThisMonth = (int) (Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('guests_count') ?? 0);

        // --- Metrics: revenue this month ---
        $revenueBookings = Booking::with(['tour', 'dayTour'])
            ->where('payment_status', 'paid')
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->get();
        $revenueThisMonth = 0;
        foreach ($revenueBookings as $b) {
            $price = $b->tour?->price ?? $b->dayTour?->price ?? 0;
            $revenueThisMonth += $price * max(1, $b->guests_count);
        }

        // --- Metrics: revenue previous month (for % change) ---
        $prevStart = now()->subMonth()->startOfMonth();
        $prevEnd   = now()->subMonth()->endOfMonth();
        $prevRevenueBookings = Booking::with(['tour', 'dayTour'])
            ->where('payment_status', 'paid')
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$prevStart, $prevEnd])
            ->get();
        $revenuePrevMonth = 0;
        foreach ($prevRevenueBookings as $b) {
            $price = $b->tour?->price ?? $b->dayTour?->price ?? 0;
            $revenuePrevMonth += $price * max(1, $b->guests_count);
        }

        // --- Metrics: action backlog ---
        $actionBacklog = [
            'confirm'  => Booking::where('status', 'pending')->count(),
            'verify'   => Booking::where('payment_status', 'verifying')->count(),
            'moderate' => Review::where('status', 'pending')->count(),
        ];

        // --- Current month label ---
        $currentMonth = Carbon::now()->isoFormat('MMMM YYYY');

        // --- Chart: per-destination revenue (horizontal bar) — paid only ---
        $allPaidBookings = Booking::with(['tour', 'dayTour'])
            ->where('payment_status', 'paid')
            ->whereIn('status', ['confirmed', 'completed'])
            ->get();
        $destRevenueMap = [];
        $destBookingsMap = [];
        foreach ($allPaidBookings as $b) {
            $label = $b->dayTour?->destination
                    ?? $b->tour?->category
                    ?? 'Other';
            $price = $b->tour?->price ?? $b->dayTour?->price ?? 0;
            $destRevenueMap[$label]   = ($destRevenueMap[$label] ?? 0)
                                        + ($price * max(1, $b->guests_count));
            $destBookingsMap[$label]  = ($destBookingsMap[$label] ?? 0) + 1;
        }
        arsort($destRevenueMap);
        $destRevenueMap   = array_slice($destRevenueMap, 0, 5, true);
        $destinationRevenue = collect(array_map(
            fn($name) => (object)[
                'name'           => $name,
                'revenue'        => $destRevenueMap[$name],
                'bookings_count' => $destBookingsMap[$name] ?? 0,
            ],
            array_keys($destRevenueMap)
        ));

        // For chart serialization, also keep flat arrays
        $destLabels  = $destinationRevenue->pluck('name')->toArray();
        $destRevenue = $destinationRevenue->pluck('revenue')->toArray();

        // --- Chart: 4-week rolling revenue + volume (line) — paid only ---
        $weeklyLabels  = [];
        $weeklyRevenue = [];
        $weeklyVolume  = [];
        for ($i = 3; $i >= 0; $i--) {
            $start = now()->startOfWeek()->subWeeks($i);
            $end   = $start->copy()->endOfWeek();
            $weeklyLabels[] = $start->format('d M');
            $weekBookings = Booking::with(['tour', 'dayTour'])
                ->where('payment_status', 'paid')
                ->whereBetween('created_at', [$start, $end])
                ->get();
            $rev = 0;
            foreach ($weekBookings as $b) {
                $price = $b->tour?->price ?? $b->dayTour?->price ?? 0;
                $rev += $price * max(1, $b->guests_count);
            }
            $weeklyRevenue[] = $rev;
            $weeklyVolume[]  = $weekBookings->count();
        }

        // --- Needs Attention: up to 8 urgent bookings ---
        $attention48h = Booking::with(['tour', 'dayTour'])
            ->whereNotNull('travel_date')
            ->whereBetween('travel_date', [now(), now()->addHours(48)])
            ->whereNotIn('status', ['cancelled', 'declined', 'expired'])
            ->orderBy('travel_date')
            ->limit(4)->get();

        $pendingOldest = Booking::with(['tour', 'dayTour'])
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->limit(4)->get();

        $unverifiedHighValue = Booking::with(['tour', 'dayTour'])
            ->where('payment_status', 'verifying')
            ->orderByDesc('guests_count')
            ->limit(4)->get();

        $urgentBookings = $attention48h
            ->concat($pendingOldest)
            ->concat($unverifiedHighValue)
            ->unique('id')
            ->take(8);

        // --- Latest reviews ---
        $pendingReviews = Review::where('status', 'pending')
            ->with('user')
            ->latest()
            ->limit(4)
            ->get();

        $avgRating = number_format(Review::where('status', 'approved')->avg('rating') ?? 0, 2);

        return view('admin.dashboard.index', compact(
            'statusCounts',
            'paymentStatusCounts',
            'ticketsThisMonth',
            'revenueThisMonth',
            'revenuePrevMonth',
            'actionBacklog',
            'currentMonth',
            'destinationRevenue',
            'destLabels',
            'destRevenue',
            'weeklyLabels',
            'weeklyRevenue',
            'weeklyVolume',
            'urgentBookings',
            'pendingReviews',
            'avgRating'
        ));
    }
}
