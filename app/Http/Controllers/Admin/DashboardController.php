<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Booking;
use App\Models\DayTour;
use App\Models\GalleryImage;
use App\Models\Tour;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'bookings' => Booking::count(),
            'tours' => Tour::count() + DayTour::count(),
            'gallery' => GalleryImage::count(),
            'messages' => Booking::where('booking_type', 'enquiry')->whereIn('inquiry_status', ['new', 'replied'])->count(),
            'pending_bookings' => Booking::where('status', 'pending')->count(),
            'revenue' => $this->estimateRevenue(),
        ];

        $recentBookings = Booking::with(['tour', 'dayTour'])
            ->latest()
            ->limit(6)
            ->get();

        $latestInquiries = Booking::with(['tour', 'dayTour'])
            ->where('booking_type', 'enquiry')
            ->latest()
            ->limit(5)
            ->get();

        $upcomingTours = Booking::with(['tour', 'dayTour'])
            ->whereNotNull('travel_date')
            ->where('travel_date', '>=', now()->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('travel_date')
            ->limit(5)
            ->get();

        $monthlyBookings = collect();
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $key = $date->format('Y-m');
            $monthlyBookings[$key] = Booking::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }

        $chartLabels = $monthlyBookings->keys()->map(fn ($m) => Carbon::createFromFormat('Y-m', $m)->format('M Y'))->values();
        $chartData = $monthlyBookings->values();

        $blogsCount = Blog::count();

        return view('admin.dashboard.index', compact(
            'stats', 'recentBookings', 'latestInquiries', 'upcomingTours',
            'chartLabels', 'chartData', 'blogsCount'
        ));
    }

    private function estimateRevenue(): float
    {
        $total = 0;

        Booking::with(['tour', 'dayTour'])
            ->whereIn('status', ['confirmed', 'completed'])
            ->get()
            ->each(function (Booking $booking) use (&$total) {
                if ($booking->tour) {
                    $total += ($booking->tour->price ?? 0) * max(1, $booking->guests_count);
                } elseif ($booking->dayTour) {
                    $total += ($booking->dayTour->price ?? 0) * max(1, $booking->guests_count);
                }
            });

        return round($total, 2);
    }
}
