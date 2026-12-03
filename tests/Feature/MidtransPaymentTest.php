<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        $this->seed();

        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'SB-Mid-server-test-server-key',
            'midtrans.client_key' => 'SB-Mid-client-test-client-key',
            'midtrans.signature_key' => 'test-signature-key',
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
                && ($request->data()['callbacks']['finish'] ?? null)
                    === 'https://baliscenic.web.id/pesan/' . $booking->booking_code;
        });

        $this->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('src="https://app.sandbox.midtrans.com/snap/snap.js"', false)
            ->assertSee('data-client-key="SB-Mid-client-test-client-key"', false)
            ->assertSee('window.snap.pay(data.snap_token', false);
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

    public function test_sandbox_payment_page_uses_the_sandbox_snap_script_and_config_feedback(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        $this->actingAs($customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('src="https://app.sandbox.midtrans.com/snap/snap.js"', false)
            ->assertSee('data-client-key="SB-Mid-client-test-client-key"', false)
            ->assertSee('Payments are unavailable because the configured Midtrans environment does not match. Please contact support.');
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

    public function test_midtrans_api_rejection_is_recorded_as_failed_and_returns_safe_message(): void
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
        $this->assertSame('failed', $attempt->status);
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

        $this->postJson(route('midtrans.notification'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'test-signature-key'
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

        $this->postJson(route('midtrans.notification'), [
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
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'signature_key' => hash(
                'sha512',
                $orderId . '200' . $grossAmount . 'test-signature-key'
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
                $orderId . '200' . $grossAmount . 'test-signature-key'
            ),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrans-idempotent',
            'payment_type' => 'bank_transfer',
        ];

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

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
                $orderId . '201' . $grossAmount . 'test-signature-key'
            ),
            'transaction_status' => 'pending',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrans-delayed-payment',
            'payment_type' => 'bank_transfer',
        ];

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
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
            $orderId . '200' . $grossAmount . 'test-signature-key'
        );
        $payload['transaction_status'] = 'settlement';

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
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

        foreach ([
            ['deny', Booking::STATUS_CANCELLED],
            ['failure', Booking::STATUS_CANCELLED],
            ['cancel', Booking::STATUS_CANCELLED],
            ['expire', Booking::STATUS_EXPIRED],
        ] as [$transactionStatus, $expectedStatus]) {
            $booking = $this->makeBooking($customer);
            $orderId = 'BS-' . $booking->booking_code . '-' . strtoupper($transactionStatus);
            $grossAmount = number_format((float) $booking->total_amount, 2, '.', '');

            PaymentAttempt::create([
                'booking_id' => $booking->id,
                'order_id' => $orderId,
                'gross_amount' => $booking->total_amount,
                'status' => 'pending',
            ]);

            $this->postJson(route('midtrans.notification'), [
                'order_id' => $orderId,
                'status_code' => '200',
                'gross_amount' => $grossAmount,
                'signature_key' => hash(
                    'sha512',
                    $orderId . '200' . $grossAmount . 'test-signature-key'
                ),
                'transaction_status' => $transactionStatus,
                'fraud_status' => 'accept',
                'transaction_id' => 'midtrans-' . $transactionStatus,
            ])->assertOk();

            $this->actingAs($customer)
                ->getJson(route('bookings.status', $booking->booking_code))
                ->assertOk()
                ->assertExactJson([
                    'status' => $expectedStatus,
                    'payment_confirmed' => false,
                    'terminal' => true,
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
            ->assertSee('onSuccess: function () {', false)
            ->assertSee('onPending: function () {', false)
            ->assertSee('payment_confirmed', false)
            ->assertSee('confirmationTimeout', false)
            ->assertDontSee('window.location.href = bookingUrl', false);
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
