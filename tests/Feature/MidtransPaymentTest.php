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
            'midtrans.server_key' => 'SB-test-server-key',
            'midtrans.client_key' => 'Mid-client-test-client-key',
            'midtrans.signature_key' => 'test-signature-key',
        ]);
    }

    public function test_customer_can_create_a_server_side_snap_attempt(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        config(['app.url' => 'https://tunnel.example']);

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
            return ($request->data()['callbacks']['finish'] ?? null)
                === 'https://tunnel.example/pesan/' . $booking->booking_code;
        });
    }

    public function test_booking_status_endpoint_is_limited_to_the_booking_owner(): void
    {
        $owner = $this->makeCustomer();
        $otherCustomer = $this->makeCustomer('other-midtrans@example.com');
        $booking = $this->makeBooking($owner);

        $this->actingAs($owner)
            ->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertExactJson(['status' => Booking::STATUS_AWAITING_PAYMENT]);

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
            ->assertExactJson(['status' => Booking::STATUS_EXPIRED]);

        $this->assertSame(
            Booking::STATUS_AWAITING_PAYMENT,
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
            ->assertSee('bk-eticket');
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
