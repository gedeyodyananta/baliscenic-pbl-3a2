<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Review;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function index()
    {
        $candidates = Destination::active()
            ->available()
            ->with('photos')
            ->withCount(['photos', 'bookings'])
            ->withRatingSummary()
            ->orderByRaw('CASE WHEN photos_count > 0 AND description IS NOT NULL AND description != "" THEN 0 ELSE 1 END')
            ->orderByDesc('approved_reviews_avg_rating')
            ->orderByDesc('bookings_count')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Prefer category variety (1 per category first), then fill up to 3 deterministically.
        $featured = $candidates->unique('category')->take(3);
        if ($featured->count() < 3) {
            $remaining = $candidates->whereNotIn('id', $featured->pluck('id'))->take(3 - $featured->count());
            $featured = $featured->concat($remaining);
        }
        $destinations = $featured->values();

        $remaining = $candidates->whereNotIn('id', $destinations->pluck('id'));
        $featuredCategories = $destinations->pluck('category')->filter()->all();
        $otherCategories = $remaining->reject(
            fn (Destination $destination) => filled($destination->category)
                && in_array($destination->category, $featuredCategories, true)
        );
        $uniqueByCategory = fn (Destination $destination) => $destination->category ?: $destination->id;
        $discoverMore = $otherCategories->unique($uniqueByCategory)->take(3);

        if ($discoverMore->count() < 3) {
            $fillCandidates = $remaining->whereNotIn('id', $discoverMore->pluck('id'));
            $categoryFill = $fillCandidates
                ->reject(fn (Destination $destination) => filled($destination->category)
                    && $discoverMore->contains('category', $destination->category))
                ->unique($uniqueByCategory)
                ->take(3 - $discoverMore->count());
            $discoverMore = $discoverMore->concat($categoryFill);
        }

        if ($discoverMore->count() < 3) {
            $fillCandidates = $remaining->whereNotIn('id', $discoverMore->pluck('id'));
            $discoverMore = $discoverMore->concat(
                $fillCandidates->take(3 - $discoverMore->count())
            );
        }

        $discoverMore = $discoverMore->values();

        $latestReviews = $this->selectVisitorReviews();

        $savedDestinationIds = auth()->check() && auth()->user()->isCustomer()
            ? auth()->user()->savedDestinations()->pluck('destinations.id')->all()
            : [];

        return view('home', compact('destinations', 'discoverMore', 'latestReviews', 'savedDestinationIds'));
    }

    private function selectVisitorReviews(): Collection
    {
        $rankedReviews = Review::approved()
            ->whereHas('booking', fn ($query) => $query->withVerifiedPaymentEvidence())
            ->with(['booking.user', 'booking.paymentAttempts', 'booking.payments', 'destination', 'rewardVoucher'])
            ->get()
            ->sort(function (Review $left, Review $right): int {
                $ratingOrder = $right->rating <=> $left->rating;
                if ($ratingOrder !== 0) {
                    return $ratingOrder;
                }

                $leftLength = mb_strlen(trim((string) $left->comment));
                $rightLength = mb_strlen(trim((string) $right->comment));
                $commentOrder = $rightLength <=> $leftLength;
                if ($commentOrder !== 0) {
                    return $commentOrder;
                }

                return ($right->created_at?->getTimestamp() <=> $left->created_at?->getTimestamp())
                    ?: ($right->id <=> $left->id);
            })
            ->values();

        $selected = collect();
        $usedDestinations = [];
        $usedReviewers = [];

        while ($selected->count() < 3 && $rankedReviews->isNotEmpty()) {
            /** @var Review $bestRanked */
            $bestRanked = $rankedReviews->first();
            $bestCommentLength = mb_strlen(trim((string) $bestRanked->comment));
            $equallyRanked = $rankedReviews->filter(fn (Review $review): bool => $review->rating === $bestRanked->rating
                && mb_strlen(trim((string) $review->comment)) === $bestCommentLength);

            $introducesBoth = fn (Review $review): bool => ! isset($usedDestinations[$review->destination_id])
                && ($review->booking?->user_id === null || ! isset($usedReviewers[$review->booking->user_id]));
            $introducesEither = fn (Review $review): bool => ! isset($usedDestinations[$review->destination_id])
                || ($review->booking?->user_id === null || ! isset($usedReviewers[$review->booking->user_id]));

            $next = $equallyRanked->first($introducesBoth)
                ?? $equallyRanked->first($introducesEither)
                ?? $bestRanked;

            $selected->push($next);
            $usedDestinations[$next->destination_id] = true;
            if ($next->booking?->user_id !== null) {
                $usedReviewers[$next->booking->user_id] = true;
            }

            $rankedReviews = $rankedReviews->reject(fn (Review $review): bool => $review->is($next))->values();
        }

        return $selected;
    }
}
