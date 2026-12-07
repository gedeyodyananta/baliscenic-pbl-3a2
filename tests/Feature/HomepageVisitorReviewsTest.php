<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Models\PaymentAccount;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\RecordsReviewPayment;
use Tests\TestCase;

class HomepageVisitorReviewsTest extends TestCase
{
    use RecordsReviewPayment;
    use RefreshDatabase;

    private int $sequence = 0;

    public function test_homepage_only_renders_three_highest_ranked_approved_payment_verified_reviews(): void
    {
        $top = $this->makeReview(5, 'An unforgettable walk through the quiet green terraces.');
        $second = $this->makeReview(5, 'A lovely afternoon.');
        $third = $this->makeReview(4, 'A thoughtful visit with beautiful views.', paymentEvidence: 'legacy');
        $unpaid = $this->makeReview(5, 'An approved comment without payment evidence.', verified: false);
        $pending = $this->makeReview(5, 'A pending comment with payment evidence.', status: Review::STATUS_PENDING);

        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $this->assertSame(3, substr_count($html, '<div class="hp-review-card hp-reveal '));
        $this->assertInOrder($html, [
            $top->comment,
            $second->comment,
            $third->comment,
        ]);
        $response->assertDontSee($unpaid->comment)->assertDontSee($pending->comment);
    }

    public function test_homepage_prefers_distinct_reviewers_and_destinations_and_keeps_reward_disclosure(): void
    {
        $distinctUser = $this->makeUser('Distinct Visitor');
        $distinctDestination = $this->makeDestination('West Coast');
        $repeatUser = $this->makeUser('Repeat Visitor');
        $repeatDestination = $this->makeDestination('North Coast');

        $distinct = $this->makeReview(
            5,
            'Lovely coastal day!',
            user: $distinctUser,
            destination: $distinctDestination,
            createdAt: now()->subDays(2)->toDateTimeString(),
        );
        $this->addRewardVoucher($distinct);

        for ($minute = 3; $minute >= 1; $minute--) {
            $this->makeReview(
                5,
                'Lovely coastal day!',
                user: $repeatUser,
                destination: $repeatDestination,
                createdAt: now()->subMinutes($minute)->toDateTimeString(),
            );
        }

        $response = $this->get(route('home'))->assertOk();
        $html = $response->getContent();

        $this->assertSame(3, substr_count($html, '<div class="hp-review-card hp-reveal '));
        $response->assertSee('Distinct Visitor')
            ->assertSee('West Coast')
            ->assertSee(__('review.verified_booking'))
            ->assertSee(__('app.review_incentive_disclosure'));
    }

    public function test_homepage_shows_fewer_than_three_eligible_reviews_and_detail_keeps_negative_reviews(): void
    {
        $this->makeReview(5, 'A verified positive account.');
        $this->makeReview(4, 'A second verified account.');
        $negative = $this->makeReview(
            1,
            'The visit was disappointing and difficult.',
            verified: false,
            userName: 'Critical Visitor',
            destinationName: 'Quiet Falls',
        );
        $this->makeReview(5, 'A pending high-rated account.', status: Review::STATUS_PENDING);

        $home = $this->get(route('home'))->assertOk();
        $this->assertSame(2, substr_count($home->getContent(), '<div class="hp-review-card hp-reveal '));
        $home->assertDontSee($negative->comment);

        $this->get(route('destinations.show', $negative->destination->slug))
            ->assertOk()
            ->assertSee($negative->comment);
    }

    public function test_homepage_hides_the_reviews_section_when_no_review_qualifies(): void
    {
        $this->makeReview(5, 'An approved comment without payment evidence.', verified: false);
        $this->makeReview(5, 'A pending comment with payment evidence.', status: Review::STATUS_PENDING);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="reviews-title"', false);
    }

    private function makeReview(
        int $rating,
        string $comment,
        bool $verified = true,
        string $paymentEvidence = 'attempt',
        string $status = Review::STATUS_APPROVED,
        ?string $userName = null,
        ?string $destinationName = null,
        ?string $createdAt = null,
        ?User $user = null,
        ?Destination $destination = null,
    ): Review {
        $this->sequence++;
        $userName ??= "Visitor {$this->sequence}";
        $destinationName ??= "Destination {$this->sequence}";

        $user ??= $this->makeUser($userName);
        $destination ??= $this->makeDestination($destinationName);
        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $user->id,
            'destination_id' => $destination->id,
            'customer_name' => $user->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $user->email,
            'visit_date' => '2026-12-08',
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_PAID,
        ]);

        if ($verified && $paymentEvidence === 'legacy') {
            $account = PaymentAccount::create([
                'type' => 'bank',
                'account_holder' => 'Fixture account',
                'is_active' => false,
            ]);
            $booking->payments()->create([
                'payment_account_id' => $account->id,
                'transfer_proof' => 'test-fixtures/verified-payment.webp',
                'verification_status' => Payment::STATUS_VALID,
                'uploaded_at' => now(),
                'verified_at' => now(),
            ]);
        } elseif ($verified) {
            $this->recordReviewPayment($booking);
        }

        $review = Review::create([
            'booking_id' => $booking->id,
            'destination_id' => $destination->id,
            'rating' => $rating,
            'comment' => $comment,
            'status' => $status,
            'locale' => 'en',
        ]);

        if ($createdAt !== null) {
            $review->forceFill(['created_at' => $createdAt])->saveQuietly();
        }

        return $review;
    }

    private function makeUser(string $name): User
    {
        $this->sequence++;

        return User::create([
            'name' => $name,
            'email' => 'visitor-'.$this->sequence.'@example.test',
            'password' => Hash::make('test-password'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
    }

    private function makeDestination(string $name): Destination
    {
        $this->sequence++;

        return Destination::create([
            'name' => $name,
            'name_en' => $name,
            'slug' => 'destination-'.$this->sequence,
            'ticket_price' => 20000,
            'is_active' => true,
        ]);
    }

    private function addRewardVoucher(Review $review): void
    {
        Voucher::create([
            'user_id' => $review->booking->user_id,
            'review_id' => $review->id,
            'source_booking_id' => $review->booking_id,
            'code' => 'REVIEW-'.str_pad((string) $review->id, 10, '0', STR_PAD_LEFT),
            'discount_basis_points' => Voucher::DISCOUNT_BASIS_POINTS,
            'expires_at' => now()->addYear(),
        ]);
    }

    /** @param list<string> $comments */
    private function assertInOrder(string $html, array $comments): void
    {
        $previousPosition = -1;

        foreach ($comments as $comment) {
            $position = strpos($html, $comment);
            $this->assertNotFalse($position, "Expected review comment '{$comment}' to be rendered.");
            $this->assertGreaterThan($previousPosition, $position);
            $previousPosition = $position;
        }
    }
}
