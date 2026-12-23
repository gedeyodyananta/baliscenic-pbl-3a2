<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Destination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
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

    private const SUGGESTION_PHOTOS = [
        'pantai-kelingking' => 'kelingking-bay.webp',
        'sawah-terasering-jatiluwih' => 'jatiluwih-valley.webp',
        'gunung-batur' => 'mount-batur-sunrise.webp',
        'danau-beratan-bedugul' => 'beratan-temple.webp',
        'air-terjun-nungnung' => 'nungnung-bridge.webp',
        'pantai-pasir-putih-candidasa' => 'virgin-beach-cover.webp',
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
        $this->applySearch($query, $search, $categories);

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

    public function suggestions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
        ]);
        $search = Str::trim($data['search'] ?? '');

        if (Str::length($search) < 2) {
            return response()->json(['results' => []])->header('Cache-Control', 'private, no-store');
        }

        $categories = Destination::active()->whereNotNull('category')->distinct()->pluck('category');
        $query = Destination::active()->with('photos')
            ->when($request->filled('category'), fn (Builder $query) => $query->where('category', $data['category']));
        $this->applySearch($query, $search, $categories);

        $images = Destination::localImageUrls();
        $results = $query->orderBy('sort_order')->orderBy('id')->limit(4)->get()
            ->map(function (Destination $destination) use ($images): array {
                $fallback = self::SUGGESTION_PHOTOS[$destination->slug] ?? null;

                return [
                    'name' => $destination->localizedName(),
                    'location' => $destination->displayLocation(),
                    'image' => $destination->cardImageUrl($images) ?? ($fallback ? asset("images/destinations/{$fallback}") : null),
                    'url' => route('destinations.show', $destination->slug, false),
                ];
            });

        return response()->json(compact('results'))->header('Cache-Control', 'private, no-store');
    }

    private function applySearch(Builder $query, string $search, iterable $categories): void
    {
        if ($search === '') {
            return;
        }

        $matchingCategories = collect($categories)->filter(fn (string $category): bool =>
            Str::contains(Destination::translateCategory($category, 'en'), $search, true)
            || Str::contains(Destination::translateCategory($category, 'id'), $search, true)
        );

        $query->where(function (Builder $query) use ($search, $matchingCategories): void {
            $query->whereLike('name', "%{$search}%")
                ->orWhereLike('name_en', "%{$search}%")
                ->orWhereLike('location', "%{$search}%")
                ->orWhereLike('category', "%{$search}%")
                ->orWhereIn('category', $matchingCategories);
        });
    }

    public function show(string $slug)
    {
        $destination = Destination::active()
            ->where('slug', $slug)
            ->with('photos')
            ->withRatingSummary()
            ->firstOrFail();

        $reviews = $destination->publicReviews()
            ->with(['booking.user', 'booking.paymentAttempts', 'booking.payments', 'rewardVoucher'])
            ->orderBy('reviews.is_demo')
            ->orderByRaw('CASE WHEN reviews.is_demo THEN reviews.locale END')
            ->latest()
            ->orderByDesc('reviews.id')
            ->paginate(3, ['reviews.*'], 'reviews_page')
            ->withQueryString()
            ->fragment('destination-reviews');

        $averageRating = (float) ($destination->approved_reviews_avg_rating ?? 0);
        $reviewCount = $destination->approved_reviews_count;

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
            'averageRating',
            'reviewCount',
            'relatedDestinations',
            'localDestinationImages',
            'savedDestinationIds'
        ));
    }
}
