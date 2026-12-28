<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use App\Services\MidtransPaymentStatus;
use App\Services\ReconcileMidtransPayment;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MQ03TokenlessPaymentRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'SB-Mid-server-mq03-test-key',
            'midtrans.client_key' => 'SB-Mid-client-mq03-test-key',
            'midtrans.signature_key' => 'SB-Mid-server-mq03-test-key',
        ]);
    }

    public function test_scheduled_recovery_event_is_registered_and_executes_via_schedule_run(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 10:00:00', 'UTC'));

        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => $event->description === 'midtrans-recover-tokenless-attempts');
        $this->assertCount(1, $events);

        [$customer, $booking, $voucher] = $this->createBookingWithVoucher('BS-MQ03-SCHED');
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-MQ03-SCHED-01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);
        $attempt->forceFill(['created_at' => now()->subMinutes(2), 'updated_at' => now()->subMinutes(2)])->save();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/BS-MQ03-SCHED-01/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $attempt->gross_amount, 2, '.', ''),
                'currency' => 'IDR',
                'transaction_id' => 'TX-MQ03-SCHED-1',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
                'settlement_time' => '2026-12-06 17:00:00',
            ], 200),
        ]);

        Artisan::call('schedule:run');

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame('TX-MQ03-SCHED-1', $attempt->fresh()->transaction_id);
        $this->assertNull($attempt->fresh()->reconciliation_issue);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
    }

    public function test_bounded_retries_cooldown_and_unresolved_reconciliation_preserve_voucher_and_duplicate_protection(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 10:00:00', 'UTC'));
        [$customer, $booking, $voucher] = $this->createBookingWithVoucher('BS-MQ03-BOUND');
        $admin = $this->makeAdmin();

        $gatewayCallCount = 0;
        $phase = 'snap_500';
        Http::fake(function (ClientRequest $request) use (&$gatewayCallCount, &$phase) {
            if ($request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions') {
                return Http::response(['message' => 'Upstream error'], 500);
            }

            if (str_contains($request->url(), '/v2/')) {
                $gatewayCallCount++;
                if ($phase === 'timeout') {
                    throw new ConnectionException('Midtrans Status API timeout');
                }
                if ($phase === '404') {
                    return Http::response([
                        'status_code' => '404',
                        'status_message' => 'Transaction does not exist.',
                    ], 200);
                }

                return Http::response(['status_message' => 'Unavailable'], 503);
            }

            return Http::response([], 404);
        });

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(502);

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertNull($attempt->snap_token);
        $this->assertSame('pending', $attempt->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        // Within ambiguity grace window (60s), recovery does not probe yet.
        $reconciler = app(ReconcileMidtransPayment::class);
        $gateway = app(MidtransPaymentStatus::class);
        $this->assertSame(0, $reconciler->recoverTokenlessPendingAttempts($gateway));
        $this->assertSame(0, $gatewayCallCount);

        // Retry 1 (timeout / ConnectionException) after 2 minutes.
        $this->travel(2)->minutes();
        $phase = 'timeout';
        $this->assertSame(1, $reconciler->recoverTokenlessPendingAttempts($gateway));
        $this->assertSame(1, $gatewayCallCount);
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertNull($attempt->fresh()->reconciliation_issue);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        // Immediate re-run respects 5-minute cooldown.
        $this->travel(1)->minute();
        $this->assertSame(0, $reconciler->recoverTokenlessPendingAttempts($gateway));
        $this->assertSame(1, $gatewayCallCount);

        // Retry 2 (Midtrans early/missing 404) after cooldown elapses.
        $this->travel(5)->minutes();
        $phase = '404';
        $this->assertSame(1, $reconciler->recoverTokenlessPendingAttempts($gateway));
        $this->assertSame(2, $gatewayCallCount);
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertNull($attempt->fresh()->reconciliation_issue);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        // Retry 3 (503 unavailable) reaches max retries and enters explicit reconciliation state.
        $this->travel(5)->minutes();
        $phase = '503';
        $this->assertSame(1, $reconciler->recoverTokenlessPendingAttempts($gateway));
        $this->assertSame(3, $gatewayCallCount);

        $attempt->refresh();
        $this->assertSame('pending', $attempt->status);
        $this->assertSame(ReconcileMidtransPayment::TOKENLESS_RECOVERY_ISSUE, $attempt->reconciliation_issue);
        $this->assertSame(3, $attempt->notification_payload['_recovery']['attempts'] ?? null);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertSame(1, PaymentAttempt::needsReconciliation()->whereKey($attempt->id)->count());

        // Duplicate-charge protection stays active on token endpoint.
        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);

        // Subsequent scheduled runs do not exceed the bounded retry count.
        $this->travel(10)->minutes();
        $this->assertSame(0, $reconciler->recoverTokenlessPendingAttempts($gateway));
        $this->assertSame(3, $gatewayCallCount);

        // Admin reconciliation filter and booking detail expose the explicit recovery path.
        $reconciliationList = $this->actingAs($admin)
            ->get(route('admin.bookings.index', ['status' => 'payment_reconciliation']))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSeeText('Perlu Rekonsiliasi');
        $this->assertSame(1, substr_count($reconciliationList->getContent(), 'class="adm-badge adm-badge-'));
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);

        $this->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee(__('app.booking_payment_reconciliation.tokenless_unresolved'))
            ->assertSee('Verifikasi melalui Midtrans')
            ->assertSee('Periksa penutupan pembayaran');
    }

    public function test_concurrency_lock_skips_in_flight_attempt_without_duplicate_gateway_calls(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 10:00:00', 'UTC'));
        [$customer, $booking, $voucher] = $this->createBookingWithVoucher('BS-MQ03-LOCK');

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-MQ03-LOCK-01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);
        $attempt->forceFill(['created_at' => now()->subMinutes(5), 'updated_at' => now()->subMinutes(5)])->save();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/BS-MQ03-LOCK-01/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $attempt->gross_amount, 2, '.', ''),
                'currency' => 'IDR',
                'transaction_id' => 'TX-MQ03-LOCK-1',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
            ], 200),
        ]);

        $reconciler = app(ReconcileMidtransPayment::class);
        $gateway = app(MidtransPaymentStatus::class);

        $lock = Cache::lock("midtrans_attempt_reconcile:{$attempt->id}", 30);
        $this->assertTrue($lock->get());

        try {
            $this->assertSame(0, $reconciler->recoverTokenlessPendingAttempts($gateway));
            Http::assertNothingSent();
            $this->assertSame('pending', $attempt->fresh()->status);
        } finally {
            $lock->release();
        }

        $this->assertSame(1, $reconciler->recoverTokenlessPendingAttempts($gateway));
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
    }

    public function test_recovery_accepts_an_on_time_settlement_observed_after_booking_expiry(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 10:00:00', 'UTC'));
        [$customer, $booking, $voucher] = $this->createBookingWithVoucher('BS-MQ03-LATE');
        $booking->update([
            'status' => Booking::STATUS_EXPIRED,
            'payment_deadline' => now()->subHour(),
        ]);

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-MQ03-LATE-01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);
        $attempt->forceFill(['created_at' => now()->subMinutes(10), 'updated_at' => now()->subMinutes(10)])->save();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/BS-MQ03-LATE-01/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $attempt->gross_amount, 2, '.', ''),
                'currency' => 'IDR',
                'transaction_id' => 'TX-MQ03-LATE-1',
                'transaction_status' => 'settlement',
                'payment_type' => 'bank_transfer',
                'fraud_status' => 'accept',
                'settlement_time' => '2026-12-06 15:55:00',
            ], 200),
        ]);

        app(ReconcileMidtransPayment::class)->recoverTokenlessPendingAttempts(app(MidtransPaymentStatus::class));

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
        $this->assertTrue($booking->fresh()->hasVerifiedPayment());
    }

    public function test_transaction_expiry_alone_keeps_tokenless_order_and_voucher_reserved(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 10:00:00', 'UTC'));
        [$customer, $booking, $voucher] = $this->createBookingWithVoucher('BS-MQ03-TERM');

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-MQ03-TERM-01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);
        $attempt->forceFill(['created_at' => now()->subMinutes(10), 'updated_at' => now()->subMinutes(10)])->save();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/BS-MQ03-TERM-01/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '407',
                'gross_amount' => number_format((float) $attempt->gross_amount, 2, '.', ''),
                'currency' => 'IDR',
                'transaction_id' => 'TX-MQ03-TERM-1',
                'transaction_status' => 'expire',
                'payment_type' => 'qris',
            ], 200),
        ]);

        app(ReconcileMidtransPayment::class)->recoverTokenlessPendingAttempts(app(MidtransPaymentStatus::class));

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertSame('expired', $attempt->transactions()->sole()->status);
        $this->assertNull($attempt->fresh()->reconciliation_issue);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNotNull($voucher->fresh()->reserved_at);
        $this->assertNull($voucher->fresh()->redeemed_at);
    }

    public function test_status_polling_checks_tokenless_pending_attempt_with_throttling(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 10:00:00', 'UTC'));
        [$customer, $booking, $voucher] = $this->createBookingWithVoucher('BS-MQ03-POLL');

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-MQ03-POLL-01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $callCount = 0;
        Http::fake(function () use (&$callCount, $attempt) {
            $callCount++;
            if ($callCount === 1) {
                return Http::response(['status_code' => '404', 'status_message' => 'Not found yet'], 200);
            }

            return Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $attempt->gross_amount, 2, '.', ''),
                'currency' => 'IDR',
                'transaction_id' => 'TX-MQ03-POLL-1',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
            ], 200);
        });

        // t=0: probes gateway (returns 404), booking remains awaiting_payment and voucher preserved.
        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('status', Booking::STATUS_AWAITING_PAYMENT);
        $this->assertSame(1, $callCount);

        // t=5s: throttled within 10-second window.
        $this->travel(5)->seconds();
        $this->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('status', Booking::STATUS_AWAITING_PAYMENT);
        $this->assertSame(1, $callCount);

        // t=11s: throttle expired, polls gateway again and settles payment.
        $this->travel(6)->seconds();
        $this->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('status', Booking::STATUS_PAID)
            ->assertJsonPath('payment_confirmed', true);
        $this->assertSame(2, $callCount);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
    }

    public function test_admin_cannot_clear_ambiguous_attempt_and_on_time_settlement_can_still_succeed(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 10:00:00', 'UTC'));
        [$customer, $booking, $voucher] = $this->createBookingWithVoucher('BS-MQ03-ADM');
        $admin = $this->makeAdmin();

        $booking->update([
            'status' => Booking::STATUS_EXPIRED,
            'payment_deadline' => now()->subMinute(),
        ]);

        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-MQ03-ADM-01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
            'reconciliation_issue' => ReconcileMidtransPayment::TOKENLESS_RECOVERY_ISSUE,
        ]);

        $gatewayState = '404';
        Http::fake(function () use (&$gatewayState, $attempt) {
            if ($gatewayState === '404') {
                return Http::response(['status_code' => '404', 'status_message' => 'Transaction does not exist'], 200);
            }

            return Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => number_format((float) $attempt->gross_amount, 2, '.', ''),
                'currency' => 'IDR',
                'transaction_id' => 'TX-MQ03-ADM-LATE',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
                'settlement_time' => '2026-12-06 16:58:00',
            ], 200);
        });

        // Manual verify when Midtrans still returns 404 keeps attempt pending and voucher reserved.
        $this->actingAs($admin)
            ->post(route('admin.bookings.attempts.verify', [$booking, $attempt]))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        $this->post(route('admin.bookings.attempts.resolve', [$booking, $attempt]))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertSame(1, PaymentAttempt::needsReconciliation()->whereKey($attempt->id)->count());

        // Delivery after the deadline still honors a verified on-time payment.
        $gatewayState = 'settlement';
        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-MQ03-ADM-LATE',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'SB-Mid-server-mq03-test-key'),
        ])->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
    }

    /**
     * @return array{0: User, 1: Booking, 2: Voucher}
     */
    private function createBookingWithVoucher(string $bookingCode): array
    {
        $customer = User::create([
            'name' => 'MQ03 Customer',
            'email' => strtolower($bookingCode).'@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $destination = Destination::active()->firstOrFail();

        $sourceBooking = Booking::create([
            'booking_code' => $bookingCode.'-SRC',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->subDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $review = Review::create([
            'booking_id' => $sourceBooking->id,
            'destination_id' => $destination->id,
            'rating' => 5,
            'comment' => 'Great visit.',
            'status' => Review::STATUS_APPROVED,
        ]);

        $voucher = Voucher::create([
            'user_id' => $customer->id,
            'review_id' => $review->id,
            'source_booking_id' => $sourceBooking->id,
            'code' => 'VCH-'.substr(str_replace('-', '', $bookingCode), 0, 14),
            'discount_basis_points' => 300,
            'expires_at' => now()->addDays(7),
        ]);

        $subtotal = (int) round((float) $destination->ticket_price);
        $discount = (int) round($subtotal * 0.03);
        $total = $subtotal - $discount;

        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'voucher_id' => $voucher->id,
            'customer_name' => $customer->name,
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(2)->toDateString(),
            'ticket_quantity' => 1,
            'subtotal_amount' => $subtotal,
            'discount_amount' => $discount,
            'destination_revenue_amount' => (int) round($subtotal * 0.90),
            'commission_amount' => $subtotal - (int) round($subtotal * 0.90),
            'total_amount' => $total,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => now()->addHours(24),
        ]);

        $voucher->update([
            'current_booking_id' => $booking->id,
            'reserved_at' => now(),
        ]);

        return [$customer, $booking, $voucher];
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'MQ03 Admin',
            'username' => 'mq03admin',
            'email' => 'mq03-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }
}
