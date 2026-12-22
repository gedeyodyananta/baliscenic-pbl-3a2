<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\Review;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Voucher;
use App\Services\BookingPriceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\FakesMidtransStatus;
use Tests\TestCase;

class AdminReconciliationSafetyTest extends TestCase
{
    use RefreshDatabase;
    use FakesMidtransStatus;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->fakeMidtransStatusRequests();

        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'SB-Mid-server-mq03-test-key',
            'midtrans.client_key' => 'SB-Mid-client-mq03-test-key',
            'midtrans.signature_key' => 'SB-Mid-server-mq03-test-key',
        ]);
    }

    public function test_verified_closure_then_delayed_on_time_settlement_prevents_double_voucher_redemption(): void
    {
        // Setup: tokenless pending attempt with voucher reservation
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create(['is_active' => true]);
        $destination = Destination::create([
            'name' => 'Test Destination',
            'slug' => 'test-destination',
            'description' => 'Test',
            'location' => 'Test',
            'category' => 'waterfall',
            'ticket_price' => 50000,
            'is_active' => true,
        ]);

        $sourceBooking = Booking::create([
            'booking_code' => 'SOURCE-BOOKING',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Test Customer',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(7)->format('Y-m-d'),
            'ticket_quantity' => 1,
            'status' => Booking::STATUS_COMPLETED,
            'total_amount' => 50000,
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'destination_revenue_amount' => 45000,
            'commission_amount' => 5000,
        ]);

        $review = Review::create([
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'booking_id' => $sourceBooking->id,
            'rating' => 5,
            'comment' => 'Great!',
            'status' => Review::STATUS_APPROVED,
        ]);

        $voucher = Voucher::create([
            'user_id' => $customer->id,
            'review_id' => $review->id,
            'source_booking_id' => $sourceBooking->id,
            'code' => 'VCH-SAFETY-TEST-01',
            'discount_basis_points' => 300,
            'expires_at' => now()->addDays(7),
        ]);
        $quote = app(BookingPriceCalculator::class)->calculate($destination->ticket_price, 1, $voucher);

        $bookingWithVoucher = Booking::create([
            'booking_code' => 'TOKENLESS-BOOKING',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Test Customer',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(14)->format('Y-m-d'),
            'ticket_quantity' => 1,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'voucher_id' => $voucher->id,
            'payment_deadline' => now()->subHours(2),
        ] + $quote);

        $voucher->update([
            'current_booking_id' => $bookingWithVoucher->id,
            'reserved_at' => now()->subHours(3),
        ]);

        $attempt = PaymentAttempt::create([
            'booking_id' => $bookingWithVoucher->id,
            'order_id' => 'TOKENLESS-ORDER-001',
            'gross_amount' => 48500,
            'status' => 'pending',
            'snap_token' => 'first-session-token',
            'transaction_id' => null,
        ]);

        $otherAttempt = $attempt->replicate()->fill(['order_id' => 'TOKENLESS-ORDER-002', 'snap_token' => 'second-session-token']);
        $otherAttempt->save();
        config(['midtrans.order_status_covers_enabled_channels' => true]);
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions/*/cancel' => Http::response([
            'canceled_at' => now()->toIso8601String(),
        ])]);
        Log::spy();
        $this->actingAs($admin)
            ->post(route('admin.bookings.attempts.resolve', [$bookingWithVoucher, $attempt]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('expired', $attempt->fresh()->status);
        $this->assertNull($attempt->fresh()->reconciliation_issue);
        $this->assertSame($bookingWithVoucher->id, $voucher->fresh()->current_booking_id);

        $this->post(route('admin.bookings.attempts.resolve', [$bookingWithVoucher, $otherAttempt]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $voucher->refresh();
        $this->assertNull($voucher->current_booking_id);
        foreach ([$attempt, $otherAttempt] as $resolvedAttempt) {
            Log::shouldHaveReceived('info', ['Admin checked Midtrans payment closure.', [
                'admin_user_id' => $admin->id,
                'booking_id' => $bookingWithVoucher->id,
                'payment_attempt_id' => $resolvedAttempt->id,
                'closed' => true,
                'attempt_status' => 'expired',
                'reconciliation_issue' => null,
            ]])->once();
        }

        // Customer redeems voucher for new booking
        $newBooking = Booking::create([
            'booking_code' => 'NEW-BOOKING',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Test Customer',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(21)->format('Y-m-d'),
            'ticket_quantity' => 1,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'voucher_id' => $voucher->id,
            'payment_deadline' => now()->addHours(24),
        ] + $quote);

        $voucher->update(['current_booking_id' => $newBooking->id, 'reserved_at' => now()]);

        $gross = $attempt->fresh()->gross_amount;
        $lateSettlement = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'LATE-TX-001',
            'settlement_time' => now()->subHours(3)->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.config('midtrans.signature_key')),
        ];
        $this->postMidtransFixture($lateSettlement)->assertOk();

        $attempt->refresh();
        $this->assertSame('paid', $attempt->status);
        $this->assertSame('LATE-TX-001', $attempt->transaction_id);
        $this->assertSame('voucher_unavailable', $attempt->reconciliation_issue);

        $voucher->refresh();
        $this->assertSame($newBooking->id, $voucher->current_booking_id, 'Voucher must stay with new booking');
        $this->assertNull($voucher->redeemed_at, 'Voucher not yet redeemed by new booking');

        $bookingWithVoucher->refresh();
        $this->assertSame(Booking::STATUS_EXPIRED, $bookingWithVoucher->status);
        $this->assertSame('48500.00', $bookingWithVoucher->total_amount);
        $this->assertFalse($bookingWithVoucher->hasVerifiedPayment());

        $newBooking->refresh();
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $newBooking->status);

        $newAttempt = $newBooking->paymentAttempts()->create([
            'order_id' => 'REUSED-VOUCHER-ORDER',
            'gross_amount' => $newBooking->total_amount,
            'status' => 'pending',
        ]);
        $newSettlement = array_replace($lateSettlement, [
            'order_id' => $newAttempt->order_id,
            'transaction_id' => 'REUSED-VOUCHER-TX',
            'signature_key' => hash('sha512', $newAttempt->order_id.'200'.$gross.config('midtrans.signature_key')),
        ]);
        $this->postMidtransFixture($newSettlement)->assertOk();
        $this->postMidtransFixture($lateSettlement)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $newBooking->refresh()->status);
        $this->assertTrue($newBooking->hasVerifiedPayment());
        foreach ([$bookingWithVoucher->refresh(), $newBooking] as $booking) {
            $this->assertSame('48500.00', $booking->total_amount);
            $this->assertSame('1500.00', $booking->discount_amount);
            $this->assertSame('45000.00', $booking->destination_revenue_amount);
            $this->assertSame('3500.00', $booking->commission_amount);
        }
        $this->assertSame('voucher_unavailable', $attempt->fresh()->reconciliation_issue);
        $this->assertFalse($bookingWithVoucher->hasVerifiedPayment());
        $this->assertSame($newBooking->id, $voucher->refresh()->current_booking_id);
        $this->assertNotNull($voucher->redeemed_at);
        $this->assertSame(1, UserNotification::where('booking_id', $newBooking->id)->count());
        $this->assertSame(0, UserNotification::where('booking_id', $bookingWithVoucher->id)->count());
        Http::assertSentCount(7);
    }

    public function test_admin_verify_logs_audit_trail(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create(['is_active' => true]);
        $destination = Destination::create([
            'name' => 'Test',
            'slug' => 'test',
            'description' => 'Test',
            'location' => 'Test',
            'category' => 'waterfall',
            'ticket_price' => 50000,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'booking_code' => 'AUDIT-TEST',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Test',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(7)->format('Y-m-d'),
            'ticket_quantity' => 1,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'total_amount' => 50000,
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'destination_revenue_amount' => 45000,
            'commission_amount' => 5000,
            'payment_deadline' => now()->addHours(24),
        ]);

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'AUDIT-ORDER-001',
            'gross_amount' => 50000,
            'status' => 'pending',
            'snap_token' => null,
        ]);

        $this->midtransStatuses[$attempt->order_id] = [[
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'transaction_id' => 'TX-AUDIT',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
        ], 200];
        Log::shouldReceive('info')->once()->with('Admin verified payment attempt with Midtrans.', [
            'admin_user_id' => $admin->id,
            'booking_id' => $booking->id,
            'payment_attempt_id' => $attempt->id,
            'action' => 'verify',
            'gateway_status' => 'settlement',
            'attempt_status_before' => 'pending',
            'attempt_status_after' => 'paid',
            'reconciliation_issue' => null,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.attempts.verify', [$booking, $attempt]))
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSentCount(1);
        $this->assertSame('TX-AUDIT', $attempt->fresh()->transaction_id);
        $this->assertTrue($booking->fresh()->hasVerifiedPayment());
    }

    public function test_admin_resolve_logs_audit_trail(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($message, $context) {
                return $message === 'Admin checked Midtrans payment closure.'
                    && isset($context['admin_user_id'])
                    && isset($context['booking_id'])
                    && isset($context['payment_attempt_id'])
                    && ! $context['closed']
                    && $context['attempt_status'] === 'pending'
                    && $context['reconciliation_issue'] === 'tokenless_unresolved';
            });

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $customer = User::factory()->create(['is_active' => true]);
        $destination = Destination::create([
            'name' => 'Test',
            'slug' => 'test',
            'description' => 'Test',
            'location' => 'Test',
            'category' => 'waterfall',
            'ticket_price' => 50000,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'booking_code' => 'RESOLVE-AUDIT',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Test',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(7)->format('Y-m-d'),
            'ticket_quantity' => 1,
            'status' => Booking::STATUS_EXPIRED,
            'total_amount' => 50000,
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'destination_revenue_amount' => 45000,
            'commission_amount' => 5000,
            'payment_deadline' => now()->subHours(2),
        ]);

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'RESOLVE-ORDER',
            'gross_amount' => 50000,
            'status' => 'pending',
            'snap_token' => null,
            'reconciliation_issue' => 'tokenless_unresolved',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.bookings.attempts.resolve', [$booking, $attempt]))
            ->assertRedirect()
            ->assertSessionHas('error');
    }
}
