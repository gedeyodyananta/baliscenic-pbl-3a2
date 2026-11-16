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
        $pills = [
            'awaiting_confirmation' => Booking::where('status', 'pending')->count(),
            'awaiting_payment'      => Booking::where('payment_status', 'pending')
                                               ->whereNotIn('status', ['cancelled', 'declined', 'expired'])->count(),
            'verifying_payment'     => Booking::where('payment_status', 'verifying')->count(),
            'paid_confirmed'        => Booking::where('payment_status', 'paid')
                                               ->whereIn('status', ['confirmed', 'completed'])->count(),
            'completed'             => Booking::where('status', 'completed')->count(),
            'declined'              => Booking::where('status', 'declined')->count(),
            'expired'               => Booking::where('status', 'expired')->count(),
            'cancelled'             => Booking::where('status', 'cancelled')->count(),
        ];

        // --- Metrics: tickets this month ---
        $monthStart = now()->startOfMonth();
        $monthEnd   = now()->endOfMonth();

        $ticketsThisMonth = (int) (Booking::whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('guests_count') ?? 0);

        // --- Metrics: revenue this month ---
        $revenueBookings = Booking::with(['tour', 'dayTour'])
            ->whereIn('payment_status', ['paid'])
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->get();
        $revenueThisMonth = 0;
        foreach ($revenueBookings as $b) {
            $price = $b->tour?->price ?? $b->dayTour?->price ?? 0;
            $revenueThisMonth += $price * max(1, $b->guests_count);
        }

        // --- Metrics: action backlog ---
        $pendingConfirmations = Booking::where('status', 'pending')->count();
        $pendingPaymentSlips  = Booking::where('payment_status', 'verifying')->count();
        $pendingReviewsCount  = Review::where('status', 'pending')->count();
        $actionBacklog        = $pendingConfirmations + $pendingPaymentSlips + $pendingReviewsCount;

        // --- Chart: per-destination revenue (horizontal bar) ---
        $allPaidBookings = Booking::with(['tour', 'dayTour'])
            ->whereIn('status', ['confirmed', 'completed'])
            ->get();
        $destinationRevenue = [];
        foreach ($allPaidBookings as $b) {
            $label = $b->dayTour?->destination
                    ?? $b->tour?->category
                    ?? 'Other';
            $price = $b->tour?->price ?? $b->dayTour?->price ?? 0;
            $destinationRevenue[$label] = ($destinationRevenue[$label] ?? 0)
                                          + ($price * max(1, $b->guests_count));
        }
        arsort($destinationRevenue);
        $destLabels  = array_keys($destinationRevenue);
        $destRevenue = array_values($destinationRevenue);

        // --- Chart: 4-week rolling revenue + volume (line) ---
        $weeklyLabels  = [];
        $weeklyRevenue = [];
        $weeklyVolume  = [];
        for ($i = 3; $i >= 0; $i--) {
            $start = now()->startOfWeek()->subWeeks($i);
            $end   = $start->copy()->endOfWeek();
            $weeklyLabels[] = $start->format('d M');
            $weekBookings = Booking::with(['tour', 'dayTour'])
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

        $needsAttention = $attention48h
            ->concat($pendingOldest)
            ->concat($unverifiedHighValue)
            ->unique('id')
            ->take(8);

        // --- Latest reviews ---
        $latestPendingReviews = Review::where('status', 'pending')
            ->latest()
            ->limit(4)
            ->get();

        $avgRating = round(Review::where('status', 'approved')->avg('rating') ?? 0, 1);

        return view('admin.dashboard.index', compact(
            'pills',
            'ticketsThisMonth',
            'revenueThisMonth',
            'actionBacklog',
            'destLabels',
            'destRevenue',
            'weeklyLabels',
            'weeklyRevenue',
            'weeklyVolume',
            'needsAttention',
            'latestPendingReviews',
            'avgRating'
        ));
    }
}
