<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Moderation\ReviewNotifications;
use App\Services\Moderation\ReviewRewards;
use Database\Seeders\DemoReviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\Concerns\RecordsReviewPayment;
use Tests\TestCase;

class DemoReviewIsolationTest extends TestCase
{
    use RecordsReviewPayment;
    use RefreshDatabase;

    public function test_only_approved_demo_reviews_on_demo_bookings_appear_with_a_label(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);
        $destination = Destination::create([
            'name' => 'Demo example destination',
            'slug' => 'demo-example',
            'ticket_price' => 20000,
            'is_active' => true,
        ]);
        $genuine = $this->booking($customer, $destination, 'BS-GENUINE', false);
        $demo = $this->booking($customer, $destination, 'DEMO-RV-1-EN', true);
        $pending = $this->booking($customer, $destination, 'DEMO-RV-1-ID', true);
        $mismatched = $this->booking($customer, $destination, 'BS-PAIR-MISMATCH', false);

        $this->recordReviewPayment($genuine);
        $this->review($genuine, 'Genuine visitor comment', false);
        $this->review($demo, 'Example review in English', true);
        $this->review($pending, 'Unapproved demo', true)->update(['status' => Review::STATUS_PENDING]);
        $this->review($mismatched, 'Demo on a genuine booking', true);

        $this->assertSame(1, $destination->approvedReviews()->count());
        $this->assertSame(2.0, $destination->average_rating);
        $this->assertSame(2, $destination->bookings()->count());
        $this->assertSame(0, Review::pending()->count());

        $this->get(route('destinations.show', $destination->slug))->assertOk()
            ->assertViewHas('reviewCount', 1)
            ->assertSee('Genuine visitor comment')
            ->assertSee('Demo review')
            ->assertSee('Example review in English')
            ->assertDontSee('Unapproved demo')
            ->assertDontSee('Demo on a genuine booking');
        $this->withSession(['locale' => 'id'])->get(route('destinations.show', $destination->slug))
            ->assertOk()->assertSee('Ulasan demo');
        $this->get(route('home'))->assertOk()->assertDontSee('Example review in English');
    }

    public function test_demo_records_cannot_enter_booking_moderation_analytics_or_reward_workflows(): void
    {
        $customer = $this->user(User::ROLE_CUSTOMER);
        $admin = $this->user(User::ROLE_ADMIN);
        $destination = Destination::create([
            'name' => 'Fixture destination',
            'slug' => 'fixture-destination',
            'ticket_price' => 20000,
            'is_active' => true,
        ]);
        $genuine = $this->booking($customer, $destination, 'BS-GENUINE', false);
        $this->recordReviewPayment($genuine);
        $demo = $this->booking($customer, $destination, 'DEMO-RV-1-EN', true);
        $review = $this->review($demo, 'Demo workflow fixture', true);

        $this->assertFalse($demo->canReview());
        $this->assertNull(Booking::find($demo->id));
        $this->assertNull(Review::find($review->id));
        $this->actingAs($customer)->get(route('profile.bookings'))->assertOk()
            ->assertSee('BS-GENUINE')->assertDontSee($demo->booking_code);
        $this->get(route('bookings.show', $demo->booking_code))->assertNotFound();
        $this->post(route('reviews.store'), ['booking_id' => $demo->id])->assertNotFound();
        $this->post(route('reviews.reports.store', $review->id))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.reviews.approve', $review->id))->assertNotFound();
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['total_bookings'] === 1
                && $stats['paid_ticket_count'] === 1 && $stats['total_revenue'] === 20000.0);

        UserNotification::forBooking($demo, 'completed');
        UserNotification::inviteForReview($demo);
        app(ReviewNotifications::class)->queue(1, $demo, $review, 'approved', 'approved_notice');
        $this->assertNull(app(ReviewRewards::class)->issueForApproval($review, $demo, 'manual', $admin->id));
        $this->assertDatabaseCount('user_notifications', 0);
        $this->assertDatabaseCount('review_notification_outbox', 0);
        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_demo_seeder_rejects_the_regular_test_environment(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('DemoReviewSeeder requires the local CLI');

        $this->seed(DemoReviewSeeder::class);
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' fixture',
            'email' => "{$role}@example.test",
            'password' => bcrypt('fixture-password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function booking(User $customer, Destination $destination, string $code, bool $demo): Booking
    {
        return Booking::forceCreate([
            'booking_code' => $code,
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'phone' => '081234567890',
            'visit_date' => now('Asia/Makassar')->subDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => 20000,
            'status' => Booking::STATUS_COMPLETED,
            'is_demo' => $demo,
        ]);
    }

    private function review(Booking $booking, string $comment, bool $demo): Review
    {
        return Review::forceCreate([
            'booking_id' => $booking->id,
            'destination_id' => $booking->destination_id,
            'status' => Review::STATUS_APPROVED,
            'locale' => 'en',
            'comment' => $comment,
            'rating' => $demo ? 5 : 2,
            'is_demo' => $demo,
        ]);
    }
}
