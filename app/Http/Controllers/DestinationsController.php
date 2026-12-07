<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DestinationsController extends Controller
{
    public const SORT_OPTIONS = [
        'recommended',
        'highest_rated',
        'most_popular',
        'price_asc',
        'price_desc',
    ];

    public function index(Request $request)
    {
        $query = Destination::active()
            ->with('photos')
            ->withRatingSummary()
            ->withCount([
                'bookings as paid_bookings_count' => fn ($bookings) => $bookings
                    ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_COMPLETED]),
            ]);
        $categories = Destination::active()
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        $search = $request->string('search')->trim()->toString();
        if ($search !== '') {
            $matchingCategories = $categories->filter(fn (string $category): bool =>
                Str::contains(Destination::translateCategory($category, 'en'), $search, true)
                || Str::contains(Destination::translateCategory($category, 'id'), $search, true)
            );

            $query->where(function ($query) use ($search, $matchingCategories): void {
                $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('name_en', "%{$search}%")
                    ->orWhereLike('location', "%{$search}%")
                    ->orWhereLike('category', "%{$search}%")
                    ->orWhereIn('category', $matchingCategories);
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $sort = $request->string('sort')->trim()->toString();
        if (! in_array($sort, self::SORT_OPTIONS, true)) {
            $sort = 'recommended';
        }

        match ($sort) {
            'highest_rated' => $query
                ->orderByRaw('COALESCE(approved_reviews_avg_rating, 0) DESC')
                ->orderByDesc('approved_reviews_count')
                ->orderBy('sort_order')
                ->orderBy('id'),
            'most_popular' => $query
                ->orderByDesc('paid_bookings_count')
                ->orderByDesc('approved_reviews_count')
                ->orderBy('sort_order')
                ->orderBy('id'),
            'price_asc' => $query
                ->orderBy('ticket_price')
                ->orderBy('sort_order')
                ->orderBy('id'),
            'price_desc' => $query
                ->orderByDesc('ticket_price')
                ->orderBy('sort_order')
                ->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };

        $destinations = $query->paginate(12)->withQueryString();
        $localDestinationImages = Destination::localImageUrls();
        $savedDestinationIds = auth()->check() && auth()->user()->isCustomer()
            ? auth()->user()->savedDestinations()->pluck('destinations.id')->all()
            : [];

        return view('destinations.index', compact('destinations', 'categories', 'localDestinationImages', 'savedDestinationIds', 'sort'));
    }

    public function show(string $slug)
    {
        $destination = Destination::active()
            ->where('slug', $slug)
            ->with('photos')
            ->firstOrFail();

        $reviews = $destination->approvedReviews()
            ->with(['booking.user', 'booking.paymentAttempts', 'booking.payments', 'rewardVoucher'])
            ->latest()
            ->get();

        $verifiedReviews = $destination->verifiedApprovedReviews()->get();
        $averageRating = $verifiedReviews->avg('rating') ?? 0;
        $reviewCount = $reviews->count();
        $demoReviews = $destination->demoReviews()->orderBy('locale')->get();

        $localDestinationImages = Destination::localImageUrls();

        $relatedDestinations = Destination::active()
            ->with('photos')
            ->withRatingSummary()
            ->where('slug', '!=', $slug)
            ->when($destination->category, fn ($query) => $query->where('category', $destination->category))
            ->limit(3)
            ->get();

        if ($relatedDestinations->count() < 3) {
            $ids = $relatedDestinations->pluck('id')->push($destination->id);
            $additionalDestinations = Destination::active()
                ->with('photos')
                ->withRatingSummary()
                ->whereNotIn('id', $ids)
                ->limit(3 - $relatedDestinations->count())
                ->get();
            $relatedDestinations = $relatedDestinations->concat($additionalDestinations);
        }

        $savedDestinationIds = auth()->check() && auth()->user()->isCustomer()
            ? auth()->user()->savedDestinations()->pluck('destinations.id')->all()
            : [];

        return view('destinations.show', compact(
            'destination',
            'reviews',
            'demoReviews',
            'averageRating',
            'reviewCount',
            'relatedDestinations',
            'localDestinationImages',
            'savedDestinationIds'
        ));
    }
}
