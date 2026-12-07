<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Services\MidtransPaymentStatus;
use App\Services\ReconcileMidtransPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MQ04TransactionIdReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function createPendingBooking(): array
    {
        $user = User::factory()->create();
        $destination = Destination::create([
            'name' => 'Test Destination',
            'slug' => 'test-destination',
            'description' => 'Test description',
            'location' => 'Test location',
            'category' => 'waterfall',
            'ticket_price' => 50000,
            'is_active' => true,
        ]);
        $booking = Booking::create([
            'booking_code' => 'TEST-' . uniqid(),
            'user_id' => $user->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Test Customer',
            'phone' => '081234567890',
            'email' => $user->email,
            'visit_date' => now()->addDays(7)->format('Y-m-d'),
            'ticket_quantity' => 1,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'total_amount' => 50000,
            'subtotal_amount' => 50000,
            'discount_amount' => 0,
            'destination_revenue_amount' => 50000,
            'commission_amount' => 0,
            'payment_deadline' => now()->addHours(24),
        ]);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'TEST-ORDER-'.uniqid(),
            'gross_amount' => 50000,
            'status' => 'pending',
        ]);

        return compact('user', 'destination', 'booking', 'attempt');
    }

    public function test_transaction_id_persisted_inside_reconciliation_transaction(): void
    {
        ['attempt' => $attempt] = $this->createPendingBooking();

        Http::fake([
            '*/v2/*/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => '50000.00',
                'transaction_id' => 'verified-tx-100',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
        ]);

        // Start a transaction depth monitor
        $updateDepths = [];
        DB::listen(function ($query) use (&$updateDepths, $attempt) {
            // MySQL uses backticks, SQLite uses double quotes for identifiers
            if ((str_contains($query->sql, 'update `payment_attempts`')
                 || str_contains($query->sql, 'update "payment_attempts"'))
                && (str_contains($query->sql, 'where `id` = ')
                    || str_contains($query->sql, 'where "id" = '))) {
                $updateDepths[] = DB::transactionLevel();
            }
        });

        $gateway = app(MidtransPaymentStatus::class);
        $reconciler = app(ReconcileMidtransPayment::class);
        $status = $gateway->fetch($attempt);
        $reconciler->apply($attempt, $status);

        $this->assertNotEmpty($updateDepths, 'No payment_attempts UPDATE was recorded');
        $this->assertTrue(min($updateDepths) > 0, 'transaction_id persisted at transaction depth 0');

        $attempt->refresh();
        $this->assertEquals('verified-tx-100', $attempt->transaction_id);
        $this->assertEquals('paid', $attempt->status);
    }

    public function test_conflicting_webhook_transaction_id_rejected(): void
    {
        ['attempt' => $attempt] = $this->createPendingBooking();

        // Simulate the actual MQ-04 scenario:
        // 1. Webhook receives payload.transaction_id = 'conflicting-tx-999'
        // 2. Status API (source of truth) returns 'canonical-tx-100'
        // 3. The reconciliation must reject the conflict and NOT persist the conflicting ID

        Http::fake([
            '*/v2/*/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => '50000.00',
                'transaction_id' => 'canonical-tx-100',  // Canonical from Status API
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
        ]);

        $gateway = app(MidtransPaymentStatus::class);
        $reconciler = app(ReconcileMidtransPayment::class);

        // Fetch verified status from Status API
        $status = $gateway->fetch($attempt);

        // Simulate a conflicting transaction_id already written outside the transaction
        // (this is what the old code did - wrote it before reconciliation)
        DB::transaction(function () use ($attempt) {
            PaymentAttempt::whereKey($attempt->id)->update(['transaction_id' => 'conflicting-tx-999']);
        });
        $attempt->refresh();

        $this->assertEquals('conflicting-tx-999', $attempt->transaction_id);

        // Now reconciliation should detect the conflict and reject it
        $this->expectExceptionMessage('Payment verification does not match the transaction.');
        $reconciler->apply($attempt, $status);
    }

    public function test_concurrent_webhooks_with_same_transaction_id_idempotent(): void
    {
        ['booking' => $booking, 'attempt' => $attempt] = $this->createPendingBooking();

        Http::fake([
            '*/v2/*/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => '50000.00',
                'transaction_id' => 'canonical-tx-100',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
        ]);

        $gateway = app(MidtransPaymentStatus::class);
        $reconciler = app(ReconcileMidtransPayment::class);
        $status = $gateway->fetch($attempt);

        // First reconciliation
        $reconciler->apply($attempt, $status);
        $attempt->refresh();
        $this->assertEquals('paid', $attempt->status);
        $this->assertEquals('canonical-tx-100', $attempt->transaction_id);

        // Second reconciliation (duplicate webhook)
        $reconciler->apply($attempt, $status);
        $attempt->refresh();
        $this->assertEquals('paid', $attempt->status);
        $this->assertEquals('canonical-tx-100', $attempt->transaction_id);

        $booking->refresh();
        $this->assertEquals(Booking::STATUS_PAID, $booking->status);
    }

    public function test_different_attempts_cannot_share_transaction_id(): void
    {
        ['booking' => $booking] = $this->createPendingBooking();

        // Create a second attempt for the same booking
        $attempt1 = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'TEST-ORDER-1-'.uniqid(),
            'gross_amount' => 50000,
            'status' => 'pending',
        ]);

        $attempt2 = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'TEST-ORDER-2-'.uniqid(),
            'gross_amount' => 50000,
            'status' => 'pending',
        ]);

        Http::fake([
            '*/v2/TEST-ORDER-1-*/status' => Http::response([
                'order_id' => $attempt1->order_id,
                'status_code' => '200',
                'gross_amount' => '50000.00',
                'transaction_id' => 'shared-tx-100',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
            '*/v2/TEST-ORDER-2-*/status' => Http::response([
                'order_id' => $attempt2->order_id,
                'status_code' => '200',
                'gross_amount' => '50000.00',
                'transaction_id' => 'shared-tx-100',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
        ]);

        $gateway = app(MidtransPaymentStatus::class);
        $reconciler = app(ReconcileMidtransPayment::class);

        // First attempt succeeds
        $status1 = $gateway->fetch($attempt1);
        $reconciler->apply($attempt1, $status1);
        $attempt1->refresh();
        $this->assertEquals('paid', $attempt1->status);
        $this->assertEquals('shared-tx-100', $attempt1->transaction_id);

        // Second attempt with same transaction_id rejected
        $status2 = $gateway->fetch($attempt2);
        $this->expectExceptionMessage('Payment verification does not match the transaction.');
        $reconciler->apply($attempt2, $status2);
    }
}
