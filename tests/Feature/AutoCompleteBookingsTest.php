<?php

namespace Tests\Feature;

use App\Actions\CompleteEligibleBookings;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\User;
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

    /** Paid valid, visit_date today → completed */
    public function test_paid_verified_today_visit_date_becomes_completed(): void
    {
        $booking = $this->makeBooking(['visit_date' => now('Asia/Jakarta')->toDateString()]);
        $this->addVerifiedPayment($booking);

        $count = app(CompleteEligibleBookings::class)->execute();

        $this->assertSame(1, $count);
        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
    }

    /** Paid valid, visit_date tomorrow → stays paid */
    public function test_paid_verified_future_visit_date_stays_paid(): void
    {
        $booking = $this->makeBooking(['visit_date' => now()->addDay()->toDateString()]);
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
