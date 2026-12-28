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

    public function test_rating_summary_uses_the_latest_qualifying_review_per_customer_and_destination(): void
    {
        $destination = $this->makeDestination('Repeat Visit Falls');
        $repeat = $this->makeUser('Repeat Visitor');
        $sameTime = '2026-12-10 10:00:00';
        $later = '2026-12-11 10:00:00';

        $this->makeReview(1, 'First visit review.', createdAt: $sameTime, user: $repeat, destination: $destination);
        $this->makeReview(5, 'Latest qualifying review.', createdAt: $sameTime, user: $repeat, destination: $destination);
        $this->makeReview(2, 'Backdated review.', createdAt: '2026-12-09 10:00:00', user: $repeat, destination: $destination);
        $this->makeReview(1, 'Pending repeat review.', status: Review::STATUS_PENDING, createdAt: $later, user: $repeat, destination: $destination);
        $this->makeReview(1, 'Unverified repeat review.', verified: false, createdAt: $later, user: $repeat, destination: $destination);
        $this->makeReview(3, 'Another reviewer.', destination: $destination);
        $other = $this->makeReview(2, 'Same customer elsewhere.', user: $repeat);

        $summary = Destination::withRatingSummary()->findOrFail($destination->id);
        $this->assertSame(2, (int) $summary->approved_reviews_count);
        $this->assertSame(4.0, (float) $summary->approved_reviews_avg_rating);
        $this->assertSame(4.0, $summary->average_rating);
        $this->assertSame(2.0, $other->destination->average_rating);

        $this->get(route('destinations.index'))->assertOk()->assertSee('(2 reviewers)');
        $this->get(route('destinations.show', $destination->slug))->assertOk()
            ->assertViewHas('reviewCount', 2)
            ->assertViewHas('averageRating', 4.0)
            ->assertSee('(2 reviewers)')
            ->assertSee('Unverified repeat review.')
            ->assertDontSee('Pending repeat review.');
        $this->get(route('destinations.show', [$destination->slug, 'reviews_page' => 2]))->assertOk()
            ->assertSee('First visit review.')
            ->assertDontSee('Pending repeat review.')
            ->assertViewHas('reviewCount', 2)
            ->assertViewHas('averageRating', 4.0);

        $admin = $this->makeUser('Admin');
        $admin->update(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get(route('admin.destinations.index'))->assertOk()
            ->assertSeeText('Repeat Visit Falls')
            ->assertDontSeeText('Total ulasan')
            ->assertDontSeeText('2 pengulas');
    }

    public function test_rating_summary_falls_back_when_the_latest_review_is_unpublished_or_deleted(): void
    {
        $destination = $this->makeDestination('Fallback Falls');
        $user = $this->makeUser('Returning Visitor');
        $previous = $this->makeReview(2, 'Previous qualifying review.', createdAt: '2026-12-09 10:00:00', user: $user, destination: $destination);
        $latest = $this->makeReview(5, 'Latest review.', createdAt: '2026-12-10 10:00:00', user: $user, destination: $destination);
        $this->assertSame(5.0, $destination->average_rating);

        $latest->update(['status' => Review::STATUS_PENDING, 'unpublished_at' => now()]);
        $this->assertSame([$previous->id], $destination->latestVerifiedReviewerReviews()->pluck('id')->all());

        $latest->update(['status' => Review::STATUS_APPROVED, 'unpublished_at' => null]);
        $latest->delete();
        $this->assertSame([$previous->id], $destination->latestVerifiedReviewerReviews()->pluck('id')->all());
        $this->get(route('destinations.show', $destination->slug))->assertOk()
            ->assertViewHas('reviewCount', 1)
            ->assertViewHas('averageRating', 2.0);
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
