<?php

namespace Tests\Feature;

use App\Actions\CompleteEligibleBookings;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\NotificationText;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoCompleteBookingsTest extends TestCase
{
    use RefreshDatabase;

    private Destination $destination;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name'     => 'Test Customer',
            'email'    => 'test@example.com',
            'password' => bcrypt('password'),
            'role'     => 'customer',
            'is_active'=> true,
        ]);

        $this->destination = Destination::create([
            'name'                => 'Test Destination',
            'slug'                => 'test-destination',
            'ticket_price'        => 50000,
            'is_active'           => true,
            'availability_status' => Destination::AVAILABILITY_AVAILABLE,
            'sort_order'          => 0,
        ]);
    }

    private function makeBooking(array $attrs = []): Booking
    {
        static $seq = 0;
        $seq++;

        $defaults = [
            'booking_code'               => 'BS-TEST' . str_pad($seq, 4, '0', STR_PAD_LEFT),
            'user_id'                    => $this->user->id,
            'destination_id'             => $this->destination->id,
            'customer_name'              => 'Test Customer',
            'phone'                      => '08123456789',
            'email'                      => 'test@example.com',
            'visit_date'                 => now()->toDateString(),
            'ticket_quantity'            => 2,
            'total_amount'               => 100000,
            'subtotal_amount'            => 100000,
            'discount_amount'            => 0,
            'destination_revenue_amount' => 90000,
            'commission_amount'          => 10000,
            'status'                     => Booking::STATUS_PAID,
            'payment_deadline'           => now()->addHours(24),
            'refund_issued'              => false,
        ];

        return Booking::create(array_merge($defaults, $attrs));
    }

    private function addVerifiedPayment(Booking $booking): void
    {
        PaymentAttempt::create([
            'booking_id'                 => $booking->id,
            'order_id'                   => 'ORDER-' . $booking->id,
            'gross_amount'               => $booking->total_amount,
            'subtotal_amount'            => $booking->subtotal_amount,
            'discount_amount'            => $booking->discount_amount,
            'destination_revenue_amount' => $booking->destination_revenue_amount,
            'commission_amount'          => $booking->commission_amount,
            'status'                     => 'paid',
            'transaction_id'             => 'TXN-VERIFIED-' . $booking->id,
            'transaction_status'         => 'settlement',
        ]);
    }

    public function test_scheduled_on_open_and_repeated_admin_completion_share_one_notification(): void
    {
        $admin = User::create([
            'name' => 'Notification Admin', 'email' => 'notification-admin@example.test',
            'password' => bcrypt('password'), 'role' => 'admin', 'is_active' => true,
        ]);
        $completion = app(CompleteEligibleBookings::class);

        foreach (['admin', 'scheduled', 'on-open'] as $firstPath) {
            $booking = $this->makeBooking(['visit_date' => now()->subDay()->toDateString()]);
            $this->addVerifiedPayment($booking);

            match ($firstPath) {
                'admin' => $this->actingAs($admin)->post(route('admin.bookings.status', $booking), [
                    'status' => Booking::STATUS_COMPLETED,
                ])->assertRedirect(),
                'scheduled' => $completion->execute(),
                'on-open' => $completion->completeIfEligible($booking),
            };
            $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
            $completion->execute();
            $completion->completeIfEligible($booking);
            $this->actingAs($admin)->post(route('admin.bookings.status', $booking), [
                'status' => Booking::STATUS_COMPLETED,
                'reason' => 'Internal update',
            ])->assertRedirect();
            $rows = $booking->userNotifications()->get();
            $this->assertCount(1, $rows);
            $this->assertEquals($booking->id, $rows->sole()->review_invitation_booking_id);
        }
    }

    public function test_legacy_and_new_notifications_switch_language_without_rewriting_history(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-10 04:00:00', 'UTC'));
        $booking = $this->makeBooking();
        $legacy = UserNotification::create([
            'user_id' => $this->user->id,
            'booking_id' => $booking->id,
            'title' => 'app.booking_completed_notif_title',
            'message' => "Pemesanan #{$booking->booking_code} selesai. Terima kasih telah berkunjung.",
            'is_read' => true,
        ])->fresh();
        UserNotification::create([
            'user_id' => $this->user->id,
            'booking_id' => $booking->id,
            'title' => 'Pembayaran Berhasil',
            'message' => "Pembayaran #{$booking->booking_code} telah terverifikasi. E-Ticket telah tersedia.",
        ]);
        UserNotification::forBooking($booking, 'created', ['deadline_at' => '2026-09-11T04:00:00+00:00']);
        $this->travel(2)->minutes();

        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Booking completed')
            ->assertSeeText('Payment verified')
            ->assertSeeText('11 Sep 2026 12:00 WITA')
            ->assertSeeText('2 minutes ago')
            ->assertSeeText('View booking')
            ->assertDontSeeText('View booking #'.$booking->booking_code)
            ->assertSee(route('bookings.show', $booking->booking_code))
            ->assertDontSeeText('app.booking_completed_notif_title');

        $this->withSession(['locale' => 'id'])->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Pemesanan selesai')
            ->assertSeeText('Pembayaran terverifikasi')
            ->assertSeeText('Pemesanan dibuat')
            ->assertSeeText('2 menit yang lalu')
            ->assertSeeText('Lihat pemesanan')
            ->assertDontSeeText('Lihat pemesanan #'.$booking->booking_code);
        $this->assertSame($legacy->getRawOriginal(), $legacy->fresh()->getRawOriginal());
        $this->assertSame(3, $booking->userNotifications()->count());
    }

    public function test_legacy_review_messages_and_admin_cancellation_keep_original_details(): void
    {
        $reason = 'Please describe the trail. Keep this text.';
        $legacy = NotificationText::fromLegacy(
            __('review.rejected', [], 'id'),
            __('review.rejected_notice', ['code' => 'BS-ABC', 'reason' => $reason], 'id'),
        );
        $this->assertSame(__('review.rejected_notice', ['code' => 'BS-ABC', 'reason' => $reason], 'en'), NotificationText::render($legacy, 'en')['message']);

        $legacy = NotificationText::fromLegacy('Update Pemesanan #BS-ABC', 'Pemesanan #BS-ABC dibatalkan. '.$reason);
        $this->assertSame('Booking #BS-ABC has been cancelled. '.$reason, NotificationText::render($legacy, 'en')['message']);
        $this->assertNull(NotificationText::fromLegacy('Custom notice', $reason));
    }

    public function test_generic_legacy_booking_title_displays_the_specific_event_without_a_code(): void
    {
        $notification = new UserNotification([
            'title' => 'Booking update #BS-ABC',
            'message' => 'Booking #BS-ABC has expired.',
        ]);

        foreach (['en' => 'Booking expired', 'id' => 'Pemesanan kedaluwarsa'] as $locale => $title) {
            app()->setLocale($locale);
            $text = $notification->localizedText();
            $this->assertSame($title, $text['title']);
            $this->assertSame(1, substr_count($text['message'], 'BS-ABC'));
        }
    }

    // ── Scenario table ─────────────────────────────────────────────────── //

    /** Paid valid, visit_date yesterday → completed */
    public function test_paid_verified_past_visit_date_becomes_completed(): void
    {
        $booking = $this->makeBooking(['visit_date' => now()->subDay()->toDateString()]);
        $this->addVerifiedPayment($booking);

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(1, $count);
        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
    }

    public function test_paid_booking_completes_at_midnight_after_the_visit_in_wita(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-11 15:59:59', 'UTC'));
        $booking = $this->makeBooking(['visit_date' => '2026-03-11']);
        $this->addVerifiedPayment($booking);

        $this->assertSame(0, app(CompleteEligibleBookings::class)->execute());
        $this->assertSame(Booking::STATUS_PAID, app(CompleteEligibleBookings::class)->completeIfEligible($booking)->status);
        $this->assertSame(0, $booking->userNotifications()->count());

        $this->travel(1)->second();
        $this->assertSame(Booking::STATUS_COMPLETED, app(CompleteEligibleBookings::class)->completeIfEligible($booking)->status);

        $scheduledBooking = $this->makeBooking(['visit_date' => '2026-03-11']);
        $this->addVerifiedPayment($scheduledBooking);
        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(1, $count);
        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
        $this->assertSame(Booking::STATUS_COMPLETED, $scheduledBooking->fresh()->status);
    }

    public function test_overdue_booking_is_invited_once_after_a_missed_schedule_and_the_link_is_localized(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-20 09:33:00', 'Asia/Makassar'));
        $booking = $this->makeBooking(['visit_date' => '2026-03-12']);
        $this->addVerifiedPayment($booking);
        $event = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command ?? '', 'bookings:auto-complete'));
        $this->assertTrue($event->isDue(app()));
        $this->artisan('bookings:auto-complete')->assertSuccessful();
        $this->artisan('bookings:auto-complete')->assertSuccessful();

        $url = route('reviews.create', ['booking_code' => $booking->booking_code]);
        $this->assertSame(1, $booking->userNotifications()->count());
        $this->actingAs($this->user)->get(route('notifications.index'))->assertOk()
            ->assertSeeText('How was your visit?')
            ->assertSeeText('Share your experience at '.$this->destination->name)
            ->assertSeeText('Write a review')->assertSee($url);
        $this->withSession(['locale' => 'id'])->get(route('notifications.index'))->assertOk()
            ->assertSeeText('Bagaimana kunjungan Anda?')->assertSeeText('Tulis ulasan')->assertSee($url);
    }

    public function test_existing_and_removed_reviews_are_not_invited_again(): void
    {
        foreach ([false, true] as $removed) {
            $booking = $this->makeBooking(['visit_date' => now('Asia/Makassar')->subDays(3)->toDateString()]);
            $this->addVerifiedPayment($booking);
            $review = $booking->review()->create([
                'destination_id' => $this->destination->id, 'rating' => 4, 'comment' => 'Existing review.',
                'status' => \App\Models\Review::STATUS_PENDING,
            ]);
            if ($removed) {
                $review->delete();
            }
            app(CompleteEligibleBookings::class)->execute();
            $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
            $this->assertSame(0, $booking->userNotifications()->count());
        }
    }

    /** Paid valid, visit_date tomorrow → stays paid */
    public function test_paid_verified_future_visit_date_stays_paid(): void
    {
        $booking = $this->makeBooking(['visit_date' => now('Asia/Makassar')->addDay()->toDateString()]);
        $this->addVerifiedPayment($booking);

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(0, $count);
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
    }

    /** Unpaid, visit_date yesterday → stays awaiting_payment */
    public function test_unpaid_past_visit_date_stays_awaiting_payment(): void
    {
        $booking = $this->makeBooking([
            'status'     => Booking::STATUS_AWAITING_PAYMENT,
            'visit_date' => now()->subDay()->toDateString(),
        ]);

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(0, $count);
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
    }

    /** Cancelled, visit_date yesterday → stays cancelled */
    public function test_cancelled_past_visit_date_stays_cancelled(): void
    {
        $booking = $this->makeBooking([
            'status'     => Booking::STATUS_CANCELLED,
            'visit_date' => now()->subDay()->toDateString(),
        ]);

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(0, $count);
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
    }

    /** Refunded booking → not completed */
    public function test_refunded_booking_stays_unchanged(): void
    {
        $booking = $this->makeBooking([
            'status'        => Booking::STATUS_PAID,
            'visit_date'    => now()->subDay()->toDateString(),
            'refund_issued' => true,
            'refunded_at'   => now(),
        ]);
        $this->addVerifiedPayment($booking);

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(0, $count);
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
    }

    /** Paid but no verified payment_attempt → not completed */
    public function test_paid_without_verified_attempt_stays_paid(): void
    {
        $booking = $this->makeBooking(['visit_date' => now()->subDay()->toDateString()]);
        // No PaymentAttempt — hasVerifiedPayment() returns false

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(0, $count);
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
    }

    /** Already completed → not processed again */
    public function test_already_completed_booking_not_processed_again(): void
    {
        $booking = $this->makeBooking([
            'status'     => Booking::STATUS_COMPLETED,
            'visit_date' => now()->subDay()->toDateString(),
        ]);
        $this->addVerifiedPayment($booking);

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(0, $count);
        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
        $this->assertSame(1, $booking->userNotifications()->count());
    }

    /** Idempotent — running twice gives same result */
    public function test_running_twice_is_idempotent(): void
    {
        $booking = $this->makeBooking(['visit_date' => now()->subDay()->toDateString()]);
        $this->addVerifiedPayment($booking);

        $action = app(CompleteEligibleBookings::class);
        $action->execute();
        $count2 = $action->execute();

        $this->assertSame(0, $count2);
        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
    }
}
