<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RecordsReviewPayment;
use Tests\TestCase;

class DestinationSortingTest extends TestCase
{
    use RecordsReviewPayment;
    use RefreshDatabase;

    private function createDestination(array $attributes = []): Destination
    {
        static $counter = 1;
        $index = $counter++;

        return Destination::create(array_merge([
            'name' => "Destinasi Uji {$index}",
            'name_en' => "Test Destination {$index}",
            'slug' => "test-destination-{$index}",
            'category' => 'Air Terjun',
            'location' => 'Buleleng',
            'ticket_price' => 50000,
            'is_active' => true,
            'availability_status' => Destination::AVAILABILITY_AVAILABLE,
            'sort_order' => $index,
        ], $attributes));
    }

    private function createBookingFor(Destination $destination, User $user, string $status): Booking
    {
        static $counter = 1;
        $index = $counter++;

        return Booking::create([
            'booking_code' => "BSC-SORT-{$index}",
            'user_id' => $user->id,
            'destination_id' => $destination->id,
            'customer_name' => $user->name,
            'address' => 'Denpasar',
            'phone' => '08123456789',
            'email' => $user->email,
            'visit_date' => now()->addDays(5)->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => $status,
        ]);
    }

    public function test_destination_review_pages_keep_the_same_reviewer_summary_and_exclude_pending_reviews(): void
    {
        $destination = $this->createDestination();
        $user = User::factory()->create(['role' => 'customer']);

        foreach (range(1, 13) as $index) {
            $booking = $this->createBookingFor($destination, $user, Booking::STATUS_COMPLETED);
            if ($index <= 12) {
                $this->recordReviewPayment($booking);
            }
            Review::create([
                'booking_id' => $booking->id,
                'destination_id' => $destination->id,
                'rating' => $index === 1 ? 1 : 5,
                'comment' => "Unique review {$index}.",
                'status' => $index === 13 ? Review::STATUS_PENDING : Review::STATUS_APPROVED,
            ]);
        }

        $url = route('destinations.show', $destination->slug);
        $this->get($url)->assertOk()
            ->assertSee('Unique review 12.')
            ->assertDontSee('Unique review 1.')
            ->assertDontSee('Unique review 13.')
            ->assertSee('reviews_page=2#destination-reviews', false)
            ->assertViewHas('reviewCount', 1)
            ->assertViewHas('averageRating', 5.0);

        $this->withSession(['locale' => 'id'])->get($url.'?reviews_page=4')->assertOk()
            ->assertSee('Unique review 1.')
            ->assertDontSee('Unique review 12.')
            ->assertSee('reviews_page=3#destination-reviews', false)
            ->assertSee('Sebelumnya')
            ->assertViewHas('reviewCount', 1)
            ->assertViewHas('averageRating', 5.0)
            ->assertSee('(1 pengulas)');
    }

    public function test_recommended_sort_orders_by_sort_order_then_id_and_falls_back_for_invalid_sort(): void
    {
        $second = $this->createDestination(['name_en' => 'Sort Two', 'sort_order' => 2]);
        $first = $this->createDestination(['name_en' => 'Sort One', 'sort_order' => 1]);
        $third = $this->createDestination(['name_en' => 'Sort Three', 'sort_order' => 2]);

        foreach (['', 'recommended', 'unknown_sort'] as $sort) {
            $params = $sort === '' ? [] : ['sort' => $sort];

            $this->get(route('destinations.index', $params))
                ->assertOk()
                ->assertSeeInOrder([
                    $first->name_en,
                    $second->name_en,
                    $third->name_en,
                ]);
        }
    }

    public function test_price_sorting_orders_ascending_and_descending(): void
    {
        $mid = $this->createDestination(['name_en' => 'Mid Price Place', 'ticket_price' => 75000, 'sort_order' => 1]);
        $low = $this->createDestination(['name_en' => 'Low Price Place', 'ticket_price' => 25000, 'sort_order' => 2]);
        $high = $this->createDestination(['name_en' => 'High Price Place', 'ticket_price' => 150000, 'sort_order' => 3]);

        $this->get(route('destinations.index', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder([$low->name_en, $mid->name_en, $high->name_en]);

        $this->get(route('destinations.index', ['sort' => 'price_desc']))
            ->assertOk()
            ->assertSeeInOrder([$high->name_en, $mid->name_en, $low->name_en]);
    }

    public function test_highest_rated_sort_uses_approved_reviews_average(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $unrated = $this->createDestination(['name_en' => 'Unrated Place', 'sort_order' => 1]);
        $lower = $this->createDestination(['name_en' => 'Lower Rated Place', 'sort_order' => 2]);
        $higher = $this->createDestination(['name_en' => 'Higher Rated Place', 'sort_order' => 3]);

        $b1 = $this->createBookingFor($lower, $user, Booking::STATUS_COMPLETED);
        $this->recordReviewPayment($b1);
        Review::create([
            'booking_id' => $b1->id,
            'user_id' => $user->id,
            'destination_id' => $lower->id,
            'rating' => 3,
            'comment' => 'Nice place.',
            'status' => Review::STATUS_APPROVED,
        ]);

        // Pending 5-star review on unrated place must not affect sorting.
        $b2 = $this->createBookingFor($unrated, $user, Booking::STATUS_COMPLETED);
        Review::create([
            'booking_id' => $b2->id,
            'user_id' => $user->id,
            'destination_id' => $unrated->id,
            'rating' => 5,
            'comment' => 'Pending review.',
            'status' => Review::STATUS_PENDING,
        ]);

        $b3 = $this->createBookingFor($higher, $user, Booking::STATUS_COMPLETED);
        $this->recordReviewPayment($b3);
        Review::create([
            'booking_id' => $b3->id,
            'user_id' => $user->id,
            'destination_id' => $higher->id,
            'rating' => 5,
            'comment' => 'Great views.',
            'status' => Review::STATUS_APPROVED,
        ]);

        $this->get(route('destinations.index', ['sort' => 'highest_rated']))
            ->assertOk()
            ->assertSeeInOrder([$higher->name_en, $lower->name_en, $unrated->name_en]);
    }

    public function test_most_popular_sort_counts_paid_and_completed_bookings(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $cancelledOnly = $this->createDestination(['name_en' => 'Cancelled Only Place', 'sort_order' => 1]);
        $onePaid = $this->createDestination(['name_en' => 'One Paid Place', 'sort_order' => 2]);
        $twoConfirmed = $this->createDestination(['name_en' => 'Two Confirmed Place', 'sort_order' => 3]);

        $this->createBookingFor($cancelledOnly, $user, Booking::STATUS_CANCELLED);
        $this->createBookingFor($cancelledOnly, $user, Booking::STATUS_EXPIRED);
        $this->createBookingFor($onePaid, $user, Booking::STATUS_PAID);
        $this->createBookingFor($twoConfirmed, $user, Booking::STATUS_PAID);
        $this->createBookingFor($twoConfirmed, $user, Booking::STATUS_COMPLETED);

        $this->get(route('destinations.index', ['sort' => 'most_popular']))
            ->assertOk()
            ->assertSeeInOrder([$twoConfirmed->name_en, $onePaid->name_en, $cancelledOnly->name_en]);
    }

    public function test_sort_integrates_with_search_category_and_localization(): void
    {
        $cheapWaterfall = $this->createDestination([
            'name' => 'Air Terjun Murah',
            'name_en' => 'Cheap Waterfall',
            'category' => 'Air Terjun',
            'ticket_price' => 20000,
        ]);
        $expensiveWaterfall = $this->createDestination([
            'name' => 'Air Terjun Mahal',
            'name_en' => 'Expensive Waterfall',
            'category' => 'Air Terjun',
            'ticket_price' => 90000,
        ]);
        $mountain = $this->createDestination([
            'name' => 'Gunung Uji',
            'name_en' => 'Test Mountain',
            'category' => 'Gunung',
            'ticket_price' => 10000,
        ]);

        $this->withSession(['locale' => 'en'])
            ->get(route('destinations.index', [
                'category' => 'Air Terjun',
                'search' => 'Waterfall',
                'sort' => 'price_desc',
            ]))
            ->assertOk()
            ->assertSee('Sort destinations')
            ->assertSee('Highest price')
            ->assertSeeInOrder([$expensiveWaterfall->name_en, $cheapWaterfall->name_en])
            ->assertDontSee($mountain->name_en);

        $this->withSession(['locale' => 'id'])
            ->get(route('destinations.index', [
                'category' => 'Air Terjun',
                'search' => 'Air Terjun',
                'sort' => 'price_asc',
            ]))
            ->assertOk()
            ->assertSee('Urutkan destinasi')
            ->assertSee('Harga terendah')
            ->assertSee('Harga tertinggi')
            ->assertSeeInOrder([$cheapWaterfall->name, $expensiveWaterfall->name])
            ->assertDontSee($mountain->name);
    }
}
