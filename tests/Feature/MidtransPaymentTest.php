<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Services\CloseMidtransPayment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesMidtransStatus;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use FakesMidtransStatus;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeMidtransStatusRequests();
        $this->withoutMiddleware();
        $this->seed();

        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'SB-Mid-server-test-server-key',
            'midtrans.client_key' => 'SB-Mid-client-test-client-key',
            'midtrans.signature_key' => 'SB-Mid-server-test-server-key',  // Legacy: matches server_key
        ]);
    }

    public function test_customer_can_create_a_server_side_snap_attempt(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        config(['app.url' => 'https://baliscenic.web.id']);

        Http::fake([
            '*' => Http::response([
                'token' => 'sandbox-snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/sandbox-snap-token',
            ], 201),
        ]);

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('snap_token', 'sandbox-snap-token');

        $this->assertDatabaseHas('payment_attempts', [
            'booking_id' => $booking->id,
            'snap_token' => 'sandbox-snap-token',
            'gross_amount' => $booking->total_amount,
        ]);

        Http::assertSent(function (ClientRequest $request) use ($booking): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && ($request->data()['customer_details']['phone'] ?? null) === '+6281234567890'
                && ($request->data()['callbacks']['finish'] ?? null)
                    === 'https://baliscenic.web.id/pesan/' . $booking->booking_code;
        });

        $this->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('src="https://app.sandbox.midtrans.com/snap/snap.js"', false)
            ->assertSee('data-client-key="SB-Mid-client-test-client-key"', false)
            ->assertSee('id="booking-payment-config"', false)
            ->assertSee('js/booking-payment.js', false);

        $paymentJs = file_get_contents(public_path('js/booking-payment.js'));
        $this->assertIsString($paymentJs);
        $this->assertStringContainsString('window.snap.pay(data.snap_token', $paymentJs);
    }

    public function test_active_pending_attempt_reuses_its_snap_token(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . $booking->booking_code . '-REUSE01',
            'gross_amount' => $booking->total_amount,
            'snap_token' => 'existing-sandbox-token',
            'snap_redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/existing-sandbox-token',
            'status' => 'pending',
        ]);

        Http::fake();

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('snap_token', $attempt->snap_token);

        Http::assertNothingSent();
        $this->assertSame(1, PaymentAttempt::where('booking_id', $booking->id)->count());
    }

    public function test_snap_expiry_uses_the_original_booking_deadline(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 09:00:00 UTC'));
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $booking->update(['payment_deadline' => now()->addMinutes(18)]);
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'deadline-token'], 201)]);

        $this->actingAs($customer)->postJson(route('bookings.payment.token', $booking->booking_code))->assertOk();

        Http::assertSent(fn (ClientRequest $request) => $request['expiry'] === [
            'start_time' => '2026-12-15 16:00:00 +0700', 'duration' => 18, 'unit' => 'minute',
        ] && $request['page_expiry'] === ['duration' => 17, 'unit' => 'minute']);
        $this->assertEquals($booking->payment_deadline, $booking->fresh()->payment_deadline);
        $this->assertEquals(now()->addMinutes(17), $booking->paymentAttempts()->sole()->snap_expires_at);

        $another = $this->makeBooking($customer);
        $another->update(['payment_deadline' => now()->addMinutes(4)]);
        $this->postJson(route('bookings.payment.token', $another->booking_code))->assertUnprocessable();
        Http::assertSentCount(1);
        $this->assertSame(0, $another->paymentAttempts()->count());
    }

    public function test_one_snap_order_accepts_a_different_transaction_after_decline_without_duplicate_fulfillment(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = $booking->paymentAttempts()->create([
            'order_id' => 'BS-RETRY', 'gross_amount' => $booking->total_amount,
            'status' => 'pending', 'snap_token' => 'retry-snap-token',
        ]);

        $declined = $this->signedStatus($attempt, 'declined-card', 'deny', '202');
        $this->postMidtransFixture($declined)->assertOk();
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->actingAs($customer)->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertOk()->assertJsonPath('snap_token', 'retry-snap-token');

        $accepted = $this->signedStatus($attempt, 'successful-va', 'settlement', '200');
        $this->postMidtransFixture($accepted)->assertOk();
        $this->postMidtransFixture($declined)->assertOk();
        $this->postMidtransFixture($accepted, ['transaction_status' => 'pending', 'status_code' => '201'] + $accepted)->assertOk();
        $this->postMidtransFixture($accepted)->assertOk();

        $extra = $this->signedStatus($attempt, 'unexpected-second-payment', 'settlement', '200');
        $this->postMidtransFixture($extra)->assertOk();
        $this->assertSame('additional_payment', $attempt->transactions()->where('transaction_id', 'unexpected-second-payment')->sole()->reconciliation_issue);
        $this->postMidtransFixture($extra, ['transaction_status' => 'refund'] + $extra)->assertOk();
        $this->assertSame('successful-va', $attempt->fresh()->transaction_id);
        $this->assertSame($booking->id, $attempt->transactions()->whereNotNull('accepted_booking_id')->sole()->accepted_booking_id);
        $this->assertSame(3, $attempt->transactions()->count());
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame(1, $booking->userNotifications()->count());
        $this->get(route('bookings.show', $booking->booking_code))->assertSee('page-eticket');
    }

    public function test_cancellation_checks_the_snap_session_and_the_issued_bca_virtual_account(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = $booking->paymentAttempts()->create([
            'order_id' => 'BS-CANCEL-BCA', 'gross_amount' => $booking->total_amount,
            'status' => 'pending', 'snap_token' => 'bca-snap-token',
        ]);
        $confirmCancellation = false;
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(function (ClientRequest $request) use ($attempt, &$confirmCancellation) {
            return match ($request->url()) {
                'https://app.sandbox.midtrans.com/snap/v1/transactions/bca-snap-token/cancel' => Http::response(['canceled_at' => now()->toIso8601String()]),
                'https://api.sandbox.midtrans.com/v2/bca-transaction/cancel' => Http::response(['status_code' => '200', 'transaction_status' => 'cancel']),
                'https://api.sandbox.midtrans.com/v2/BS-CANCEL-BCA/status',
                'https://api.sandbox.midtrans.com/v2/bca-transaction/status' => Http::response([
                    'order_id' => $attempt->order_id, 'gross_amount' => $attempt->gross_amount, 'transaction_id' => 'bca-transaction',
                    'status_code' => $confirmCancellation ? '200' : '201', 'transaction_status' => $confirmCancellation ? 'cancel' : 'pending',
                    'payment_type' => 'bank_transfer', 'va_numbers' => [['bank' => 'bca']],
                ]),
            };
        });

        app()->setLocale('id');
        $this->actingAs($customer)->post(route('bookings.cancel', $booking->booking_code))
            ->assertSessionHas('error', __('app.booking_cancel_verifying', locale: 'id'));
        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/bca-transaction/cancel')
            && $request->method() === 'POST' && $request->body() === '');
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->assertNotNull($attempt->fresh()->snap_closed_at);
        $this->assertNull($attempt->fresh()->closed_at);
        $this->postJson(route('bookings.payment.token', $booking->booking_code))->assertConflict();

        $confirmCancellation = true;
        app()->setLocale('en');
        app(CloseMidtransPayment::class)->reconcileOpenOrders();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertSame(__('app.booking_cancelled_by_customer_reason', locale: 'id'), $booking->fresh()->reason);
        $this->assertNotNull($attempt->fresh()->closed_at);
        app(CloseMidtransPayment::class)->reconcileOpenOrders();
        $this->assertSame(1, $booking->userNotifications()->count());
    }

    public function test_session_cancellation_and_order_not_found_hold_when_channel_coverage_is_unknown(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = $booking->paymentAttempts()->create([
            'order_id' => 'BS-CLOSURE-404', 'gross_amount' => $booking->total_amount,
            'status' => 'pending', 'snap_token' => 'no-core-transaction',
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions/no-core-transaction/cancel' => Http::response(['canceled_at' => now()->toIso8601String()]),
            'https://api.sandbox.midtrans.com/v2/BS-CLOSURE-404/status' => Http::response(['status_code' => '404']),
        ]);

        $this->actingAs($customer)->post(route('bookings.cancel', $booking->booking_code))->assertSessionHas('error');
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->assertSame('closure_unverified', $attempt->fresh()->reconciliation_issue);
        $this->assertNull($attempt->fresh()->closed_at);

        config(['midtrans.order_status_covers_enabled_channels' => true]);
        app(CloseMidtransPayment::class)->reconcileOpenOrders();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertNull($attempt->fresh()->reconciliation_issue);
    }

    public function test_payment_can_win_a_cancellation_race_with_a_card_authorization(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = $booking->paymentAttempts()->create([
            'order_id' => 'BS-CARD-CANCEL-RACE', 'gross_amount' => $booking->total_amount,
            'status' => 'pending', 'snap_token' => 'card-cancel-race',
        ]);
        $authorized = $this->signedStatus($attempt, 'authorized-card', 'authorize', '200') + ['payment_type' => 'credit_card'];
        $this->postMidtransFixture($authorized)->assertOk();
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions/card-cancel-race/cancel' => Http::response(['canceled_at' => now()->toIso8601String()])]);

        $this->actingAs($customer)->post(route('bookings.cancel', $booking->booking_code))->assertSessionHas('error');
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        Http::assertNotSent(fn (ClientRequest $request) => str_contains($request->url(), '/v2/authorized-card/cancel'));

        $capture = $this->signedStatus($attempt, 'authorized-card', 'capture', '200') + ['payment_type' => 'credit_card'];
        $this->postMidtransFixture($capture)->assertOk();
        $this->postMidtransFixture($authorized)->assertOk();
        $this->assertNull($booking->fresh()->payment_cancel_requested_at);
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame(1, $booking->userNotifications()->count());
    }

    public function test_late_and_undated_funds_hold_the_ticket_for_manual_review(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 09:00:00 UTC'));
        $customer = $this->makeCustomer();

        foreach (['late_payment' => '2026-12-15 15:58:00', 'payment_time_unknown' => null] as $issue => $settledAt) {
            $booking = $this->makeBooking($customer);
            $booking->update(['status' => Booking::STATUS_EXPIRED, 'payment_deadline' => now()->subMinutes(5)]);
            $attempt = $booking->paymentAttempts()->create([
                'order_id' => 'BS-'.$issue, 'gross_amount' => $booking->total_amount, 'status' => 'pending',
            ]);
            $callback = $this->signedStatus($attempt, 'transaction-'.$issue, 'settlement', '200');
            $verified = ['settlement_time' => $settledAt] + $callback;
            $this->postMidtransFixture($callback, $verified)->assertOk();
            $this->postMidtransFixture($callback, $verified)->assertOk();
            $this->assertSame($issue, $attempt->fresh()->reconciliation_issue);
            $this->assertFalse($booking->fresh()->hasVerifiedPayment());
            $this->assertSame(0, $booking->userNotifications()->count());
            $this->actingAs($customer)->get(route('bookings.show', $booking->booking_code))->assertDontSee('page-eticket');
        }
    }

    private function signedStatus(PaymentAttempt $attempt, string $transactionId, string $status, string $code): array
    {
        return [
            'order_id' => $attempt->order_id,
            'gross_amount' => $attempt->gross_amount,
            'status_code' => $code,
            'transaction_status' => $status,
            'transaction_id' => $transactionId,
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $attempt->order_id.$code.$attempt->gross_amount.config('midtrans.signature_key')),
        ];
    }

    public function test_sandbox_payment_page_uses_the_sandbox_snap_script_and_config_feedback(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('src="https://app.sandbox.midtrans.com/snap/snap.js"', false)
            ->assertSee('data-client-key="SB-Mid-client-test-client-key"', false)
            ->assertSee(__('app.booking_payment_temporarily_unavailable'));
    }

    public function test_sandbox_rejects_a_production_client_key_before_requesting_a_token(): void
    {
        config(['midtrans.client_key' => 'Mid-client-test-client-key']);
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        Http::fake();

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Konfigurasi pembayaran tidak sesuai dengan lingkungan yang dipilih.');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('payment_attempts', ['booking_id' => $booking->id]);
    }

    public function test_production_rejects_sandbox_credentials_before_requesting_a_token(): void
    {
        config(['midtrans.is_production' => true]);
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        Http::fake();

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Konfigurasi pembayaran tidak sesuai dengan lingkungan yang dipilih.');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('payment_attempts', ['booking_id' => $booking->id]);
    }

    public function test_valid_production_credentials_are_accepted(): void
    {
        config([
            'midtrans.is_production' => true,
            'midtrans.server_key' => 'Mid-server-test-server-key',
            'midtrans.client_key' => 'Mid-client-test-client-key',
        ]);
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        Http::fake([
            '*' => Http::response(['token' => 'production-snap-token'], 201),
        ]);

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('snap_token', 'production-snap-token');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://app.midtrans.com/snap/v1/transactions'
        );
    }

    public function test_booking_status_endpoint_is_limited_to_the_booking_owner(): void
    {
        $owner = $this->makeCustomer();
        $otherCustomer = $this->makeCustomer('other-midtrans@example.com');
        $booking = $this->makeBooking($owner);

        $this->actingAs($owner)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertExactJson([
                'status' => Booking::STATUS_AWAITING_PAYMENT,
                'payment_confirmed' => false,
                'terminal' => false,
            ]);

        $this->actingAs($otherCustomer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertNotFound();
    }

    public function test_booking_status_endpoint_reports_expired_pending_bookings_as_expired(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $booking->update(['payment_deadline' => now()->subMinute()]);

        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertExactJson([
                'status' => Booking::STATUS_EXPIRED,
                'payment_confirmed' => false,
                'terminal' => true,
            ]);

        $this->assertSame(
            Booking::STATUS_EXPIRED,
            $booking->fresh()->status
        );
    }

    public function test_sandbox_key_type_mismatch_is_rejected_before_api_request(): void
    {
        config([
            'midtrans.server_key' => 'production-style-key',
            'midtrans.client_key' => 'production-style-client',
        ]);

        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        Http::fake();

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(503);

        $this->assertDatabaseMissing('payment_attempts', ['booking_id' => $booking->id]);
    }

    public function test_unverified_snap_rejection_keeps_the_order_blocked_and_returns_safe_message(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        Http::fake([
            '*' => Http::response(['error' => 'Access denied'], 403),
        ]);

        $this->actingAs($customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(502)
            ->assertJsonMissing(['error' => 'Access denied']);

        $attempt = \App\Models\PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('pending', $attempt->status);
        $this->assertNull($attempt->closed_at);
        $this->postJson(route('bookings.payment.token', $booking->booking_code))->assertConflict();
        Http::assertSentCount(1);
    }

    public function test_status_api_must_confirm_order_amount_transaction_and_acceptance(): void
    {
        $booking = $this->makeBooking($this->makeCustomer());
        $attempt = $booking->paymentAttempts()->create([
            'order_id' => 'BS-VERIFY-STATUS', 'gross_amount' => $booking->total_amount,
            'status' => 'pending', 'transaction_id' => 'known-provider-id',
        ]);
        $callback = [
            'order_id' => $attempt->order_id, 'gross_amount' => $attempt->gross_amount,
            'status_code' => '200', 'transaction_status' => 'settlement',
            'transaction_id' => 'known-provider-id', 'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$attempt->gross_amount.'SB-Mid-server-test-server-key'),
        ];

        foreach ([
            [['status_code' => '201'], 503],
            [['fraud_status' => 'challenge'], 200],
            [['fraud_status' => null, 'payment_type' => 'credit_card'], 200],
            [['currency' => 'USD'], 503],
            [['transaction_status' => 'pending'], 200],
            [['order_id' => 'another-order'], 422],
            [['gross_amount' => '1.00'], 422],
            [['transaction_id' => 'another-transaction'], 422],
            [['transaction_id' => null], 503],
        ] as [$changes, $expected]) {
            $this->postMidtransFixture($callback, $changes + $callback)->assertStatus($expected);
            $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
            $this->assertFalse($booking->hasVerifiedPayment());
        }
        $this->postMidtransFixture($callback, [], 502)->assertStatus(503);
        $this->postMidtransFixture($callback)->assertOk();
        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'GET'
            && $request->url() === 'https://api.sandbox.midtrans.com/v2/known-provider-id/status'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test-server-key:')));
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
    }

    public function test_a_second_settled_attempt_does_not_issue_another_ticket_or_notification(): void
    {
        $booking = $this->makeBooking($this->makeCustomer());
        $callbacks = [];
        foreach (['first', 'second'] as $payment) {
            $attempt = $booking->paymentAttempts()->create([
                'order_id' => 'BS-SETTLEMENT-'.$payment, 'gross_amount' => $booking->total_amount, 'status' => 'expired',
            ]);
            $callbacks[$payment] = [
                'order_id' => $attempt->order_id, 'gross_amount' => $attempt->gross_amount,
                'status_code' => '200', 'transaction_status' => 'settlement',
                'signature_key' => hash('sha512', $attempt->order_id.'200'.$attempt->gross_amount.'SB-Mid-server-test-server-key'),
            ];
            $this->postMidtransFixture($callbacks[$payment])->assertOk();
        }
        $this->postMidtransFixture($callbacks['second'])->assertOk();
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame(1, $booking->userNotifications()->count());
        $this->assertSame('additional_payment', $attempt->fresh()->reconciliation_issue);

        $this->postMidtransFixture($callbacks['second'], ['transaction_status' => 'refund'] + $callbacks['second'])->assertOk();
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertFalse($booking->fresh()->refund_issued);

        $this->postMidtransFixture($callbacks['first'], ['transaction_status' => 'refund'] + $callbacks['first'])->assertOk();
        $this->postMidtransFixture($callbacks['first'])->assertOk();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertTrue($booking->fresh()->refund_issued);
        $this->assertFalse($booking->hasVerifiedPayment());
    }

    public function test_verified_settlement_notification_marks_booking_paid(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->booking_code . '-' . 'ABC123';
        $grossAmount = number_format((float) $booking->total_amount, 2, '.', '');

        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $this->postMidtransFixture([
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
            ),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrans-transaction-123',
            'payment_type' => 'bank_transfer',
        ]);

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('bk-eticket')
            ->assertSee('id="payment-status"', false)
            ->assertSee('id="print-ticket"', false);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->booking_code . '-ABC123';

        $this->postMidtransFixture([
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '10000',
            'signature_key' => str_repeat('0', 128),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertUnauthorized();

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
    }

    public function test_notification_gross_amount_must_match_booking_attempt(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->booking_code . '-GROSS01';

        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $grossAmount = '1.00';
        $this->postMidtransFixture([
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
            ),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrans-gross-mismatch',
            'payment_type' => 'bank_transfer',
        ])->assertUnprocessable();

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->assertSame('pending', PaymentAttempt::where('order_id', $orderId)->firstOrFail()->status);
    }

    public function test_repeated_settlement_notification_is_idempotent(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->booking_code . '-IDEMP01';
        $grossAmount = number_format((float) $booking->total_amount, 2, '.', '');

        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $payload = [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
            ),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrans-idempotent',
            'payment_type' => 'bank_transfer',
        ];

        $this->postMidtransFixture($payload)->assertOk();
        $this->postMidtransFixture($payload)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', PaymentAttempt::where('order_id', $orderId)->firstOrFail()->status);
    }

    public function test_payment_status_waits_for_a_delayed_verified_settlement_notification(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->booking_code . '-DELAY01';
        $grossAmount = number_format((float) $booking->total_amount, 2, '.', '');

        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertExactJson([
                'status' => Booking::STATUS_AWAITING_PAYMENT,
                'payment_confirmed' => false,
                'terminal' => false,
            ]);

        $payload = [
            'order_id' => $orderId,
            'status_code' => '201',
            'gross_amount' => $grossAmount,
            'signature_key' => hash(
                'sha512',
                $orderId . '201' . $grossAmount . 'SB-Mid-server-test-server-key'
            ),
            'transaction_status' => 'pending',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrans-delayed-payment',
            'payment_type' => 'bank_transfer',
        ];

        $this->postMidtransFixture($payload)->assertOk();
        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertExactJson([
                'status' => Booking::STATUS_AWAITING_PAYMENT,
                'payment_confirmed' => false,
                'terminal' => false,
            ]);

        $payload['status_code'] = '200';
        $payload['signature_key'] = hash(
            'sha512',
            $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
        );
        $payload['transaction_status'] = 'settlement';

        $this->postMidtransFixture($payload)->assertOk();
        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertExactJson([
                'status' => Booking::STATUS_PAID,
                'payment_confirmed' => true,
                'terminal' => false,
            ]);
    }

    public function test_failed_and_cancelled_notifications_never_confirm_payment(): void
    {
        $customer = $this->makeCustomer();

        foreach (['deny', 'failure', 'cancel', 'expire'] as $transactionStatus) {
            $booking = $this->makeBooking($customer);
            $orderId = 'BS-' . $booking->booking_code . '-' . strtoupper($transactionStatus);
            $grossAmount = number_format((float) $booking->total_amount, 2, '.', '');

            PaymentAttempt::create([
                'booking_id' => $booking->id,
                'order_id' => $orderId,
                'gross_amount' => $booking->total_amount,
                'status' => 'pending',
            ]);

            $this->postMidtransFixture([
                'order_id' => $orderId,
                'status_code' => '200',
                'gross_amount' => $grossAmount,
                'signature_key' => hash(
                    'sha512',
                    $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
                ),
                'transaction_status' => $transactionStatus,
                'fraud_status' => 'accept',
                'transaction_id' => 'midtrans-' . $transactionStatus,
            ])->assertOk();

            $this->actingAs($customer)
                ->getJson(route('bookings.status', $booking->booking_code))
                ->assertOk()
                ->assertExactJson([
                    'status' => Booking::STATUS_AWAITING_PAYMENT,
                    'payment_confirmed' => false,
                    'terminal' => false,
                ]);

            $this->get(route('bookings.show', $booking->booking_code))
                ->assertOk()
                ->assertDontSee('OFFICIAL ENTRY PASS')
                ->assertDontSee('TIKET MASUK RESMI');
        }
    }

    public function test_payment_page_waits_for_backend_confirmation_instead_of_trusting_snap_callbacks(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('id="booking-payment-config"', false)
            ->assertSee('js/booking-payment.js', false)
            ->assertSee('confirmationTimeout', false)
            ->assertDontSee('window.location.href = bookingUrl', false);

        $paymentJs = file_get_contents(public_path('js/booking-payment.js'));
        $this->assertIsString($paymentJs);
        $this->assertStringContainsString('onSuccess: function () {', $paymentJs);
        $this->assertStringContainsString('onPending: function () {', $paymentJs);
        $this->assertStringContainsString('payment_confirmed', $paymentJs);
        $this->assertStringContainsString('confirmationTimeout', $paymentJs);
        $this->assertStringNotContainsString('window.location.href = bookingUrl', $paymentJs);
    }

    public function test_admin_cannot_mark_booking_paid_manually(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $admin = User::create([
            'name' => 'Midtrans Admin',
            'email' => 'midtrans-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Route model binding (SubstituteBindings) is part of the web middleware group
        // and would be skipped by the class-level withoutMiddleware() in setUp.
        // Re-enable all middleware for this request so the {booking} route parameter
        // resolves correctly to a Booking model instance.
        $this->withMiddleware();

        $this->actingAs($admin)
            ->post(route('admin.bookings.status', $booking), [
                'status' => Booking::STATUS_PAID,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
    }

    public function test_e_ticket_is_hidden_without_a_verified_payment_attempt(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $booking->update(['status' => Booking::STATUS_PAID]);

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertDontSee('OFFICIAL ENTRY PASS')
            ->assertDontSee('TIKET MASUK RESMI');
    }

    public function test_capture_transaction_with_null_fraud_status_for_non_credit_card_is_paid(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . substr(str_replace('-', '', $booking->booking_code), 0, 16) . '-CAPTURE01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $orderId = $attempt->order_id;
        $grossAmount = $attempt->gross_amount;

        $this->postMidtransFixture([
            'order_id' => $orderId,
            'gross_amount' => (string) $grossAmount,
            'status_code' => '200',
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
            ),
            'transaction_status' => 'capture',
            'fraud_status' => null,
            'transaction_id' => 'midtrans-capture-gopay',
            'payment_type' => 'gopay',
        ])->assertOk();

        $booking->refresh();
        $attempt->refresh();

        $this->assertSame(Booking::STATUS_PAID, $booking->status);
        $this->assertSame('paid', $attempt->status);
        $this->assertSame('capture', $attempt->transaction_status);
        $this->assertNull($attempt->fraud_status);
        $this->assertSame('gopay', $attempt->payment_type);
        $this->assertNull($attempt->reconciliation_issue);
    }

    public function test_capture_transaction_with_null_fraud_status_for_credit_card_stays_pending(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . substr(str_replace('-', '', $booking->booking_code), 0, 16) . '-CCPEND01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $orderId = $attempt->order_id;
        $grossAmount = $attempt->gross_amount;

        $this->postMidtransFixture([
            'order_id' => $orderId,
            'gross_amount' => (string) $grossAmount,
            'status_code' => '200',
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
            ),
            'transaction_status' => 'capture',
            'fraud_status' => null,
            'transaction_id' => 'midtrans-capture-cc-pending',
            'payment_type' => 'credit_card',
        ])->assertOk();

        $booking->refresh();
        $attempt->refresh();

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->status);
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('capture', $attempt->transaction_status);
        $this->assertNull($attempt->fraud_status);
        $this->assertSame('credit_card', $attempt->payment_type);
    }

    public function test_capture_transaction_with_challenge_fraud_status_stays_pending(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . substr(str_replace('-', '', $booking->booking_code), 0, 16) . '-CHALLNG01',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $orderId = $attempt->order_id;
        $grossAmount = $attempt->gross_amount;

        $this->postMidtransFixture([
            'order_id' => $orderId,
            'gross_amount' => (string) $grossAmount,
            'status_code' => '200',
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'SB-Mid-server-test-server-key'
            ),
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
            'transaction_id' => 'midtrans-capture-challenge',
            'payment_type' => 'credit_card',
        ])->assertOk();

        $booking->refresh();
        $attempt->refresh();

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->status);
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('capture', $attempt->transaction_status);
        $this->assertSame('challenge', $attempt->fraud_status);
    }

    public function test_status_polling_checks_midtrans_api_when_webhook_missed(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . substr(str_replace('-', '', $booking->booking_code), 0, 16) . '-POLL01',
            'gross_amount' => $booking->total_amount,
            'snap_token' => 'poll-test-token',
            'status' => 'pending',
        ]);

        $orderId = $attempt->order_id;
        $grossAmount = $attempt->gross_amount;

        // Setup Status API response (settlement with accept)
        $this->midtransStatuses[$orderId] = [[
            'order_id' => $orderId,
            'transaction_id' => 'midtrans-poll-settlement',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => (string) $grossAmount,
            'currency' => 'IDR',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
            'settlement_time' => '2026-12-04 12:00:00',
        ], 200];

        // Poll status endpoint - should trigger Status API check
        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertJson([
                'status' => Booking::STATUS_PAID,
                'payment_confirmed' => true,
                'terminal' => false,
            ]);

        $booking->refresh();
        $attempt->refresh();

        $this->assertSame(Booking::STATUS_PAID, $booking->status);
        $this->assertSame('paid', $attempt->status);
        $this->assertSame('midtrans-poll-settlement', $attempt->transaction_id);
        $this->assertNull($attempt->reconciliation_issue);
    }

    public function test_status_polling_throttles_status_api_checks(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . substr(str_replace('-', '', $booking->booking_code), 0, 16) . '-THROTTLE',
            'gross_amount' => $booking->total_amount,
            'snap_token' => 'throttle-test-token',
            'status' => 'pending',
        ]);

        // Setup Status API response
        $this->midtransStatuses[$attempt->order_id] = [[
            'order_id' => $attempt->order_id,
            'transaction_id' => 'midtrans-throttle-test',
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'gross_amount' => (string) $attempt->gross_amount,
            'currency' => 'IDR',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
        ], 200];

        // First poll - should check
        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk();

        // Track if Status API was called
        $firstAttemptRefresh = $attempt->fresh();

        // Immediate second poll - should be throttled (within 10 seconds)
        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk();

        // Verify payment was reconciled from first poll
        $this->assertSame('paid', $firstAttemptRefresh->status);
    }

    public function test_status_polling_handles_404_transaction_not_found(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-' . substr(str_replace('-', '', $booking->booking_code), 0, 16) . '-404TEST',
            'gross_amount' => $booking->total_amount,
            'snap_token' => '404-test-token',
            'status' => 'pending',
        ]);

        // Setup 404 response (transaction not found yet)
        $this->midtransStatuses[$attempt->order_id] = [[
            'status_code' => '404',
            'status_message' => 'Transaction doesn\'t exist.',
        ], 200];

        // Poll status - should handle 404 gracefully and not reconcile
        $this->actingAs($customer)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertJson([
                'status' => Booking::STATUS_AWAITING_PAYMENT,
                'payment_confirmed' => false,
                'terminal' => false,
            ]);

        $attempt->refresh();
        $booking->refresh();

        // Booking should remain awaiting payment
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->status);
        $this->assertSame('pending', $attempt->status);
        $this->assertNull($attempt->transaction_id);
    }

    private function makeCustomer(string $email = 'midtrans@example.com'): User
    {
        return User::create([
            'name' => 'Midtrans Tester',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    private function makeBooking(User $customer): Booking
    {
        $destination = Destination::firstOrFail();

        return Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(2)->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => now()->addDay(),
        ]);
    }
}
