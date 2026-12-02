<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SavedDestinationAndRewardTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->customer = User::create([
            'name' => 'Reward Tester',
            'email' => 'reward@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $this->destination = Destination::active()->available()->firstOrFail();
        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'SB-Mid-server-reward-test',
            'midtrans.client_key' => 'SB-Mid-client-reward-test',
            'midtrans.signature_key' => 'reward-test-signature',
        ]);
    }

    public function test_saved_destinations_require_authentication_and_are_unique_per_customer(): void
    {
        $this->postJson(route('saved-destinations.store', $this->destination))
            ->assertRedirect(route('login'));

        $this->actingAs($this->customer)
            ->postJson(route('saved-destinations.store', $this->destination))
            ->assertOk()
            ->assertJsonPath('saved', true);
        $this->postJson(route('saved-destinations.store', $this->destination))->assertOk();

        $this->assertDatabaseCount('saved_destinations', 1);
        $this->get(route('saved-destinations.index'))
            ->assertOk()
            ->assertSee($this->destination->localizedName());

        $this->deleteJson(route('saved-destinations.destroy', $this->destination))
            ->assertOk()
            ->assertJsonPath('saved', false);
        $this->assertDatabaseCount('saved_destinations', 0);
    }

    public function test_only_completed_non_refunded_visit_can_earn_one_rating_independent_reward(): void
    {
        $paid = $this->makeBooking(['booking_code' => 'BS-PAIDTEST', 'status' => Booking::STATUS_PAID]);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $paid->id,
            'rating' => 5,
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('reviews', ['booking_id' => $paid->id]);

        $completed = $this->makeBooking(['booking_code' => 'BS-REWARD1']);
        $this->post(route('reviews.store'), [
            'booking_id' => $completed->id,
            'rating' => 1,
            'comment' => 'Honest critical feedback.',
        ])->assertSessionHas('success');

        $voucher = Voucher::where('source_booking_id', $completed->id)->firstOrFail();
        $this->assertSame(300, $voucher->discount_basis_points);
        $this->assertTrue($voucher->expires_at->between(now()->addDays(29), now()->addDays(31)));

        $this->post(route('reviews.store'), [
            'booking_id' => $completed->id,
            'rating' => 4,
        ])->assertSessionHas('error');
        $this->assertSame(1, Voucher::where('source_booking_id', $completed->id)->count());
    }

    public function test_voucher_is_account_bound_reserved_atomically_and_preserves_destination_revenue(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE1']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 3,
        ]);
        $voucher = Voucher::firstOrFail();

        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id))->assertRedirect();
        $booking = Booking::where('voucher_id', $voucher->id)->latest('id')->firstOrFail();
        $subtotal = (int) round((float) $this->destination->ticket_price) * 2;

        $this->assertSame($subtotal, (int) $booking->subtotal_amount);
        $this->assertSame((int) round($subtotal * 0.03), (int) $booking->discount_amount);
        $this->assertSame((int) round($subtotal * 0.90), (int) $booking->destination_revenue_amount);
        $this->assertSame((int) $booking->total_amount - (int) $booking->destination_revenue_amount, (int) $booking->commission_amount);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        $this->from(route('bookings.create'))
            ->post(route('bookings.store'), $this->bookingPayload($voucher->id))
            ->assertRedirect(route('bookings.create'))
            ->assertSessionHasErrors('voucher_id');
        $this->assertSame(1, Booking::where('voucher_id', $voucher->id)->count());

        $this->post(route('bookings.cancel', $booking->booking_code))->assertRedirect();
        $this->assertNull($voucher->fresh()->current_booking_id);
        $this->assertTrue($voucher->fresh()->isAvailable());
    }

    public function test_verified_midtrans_payment_redeems_voucher_and_uses_discounted_total(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE2']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 4,
        ]);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->latest('id')->firstOrFail();
        Http::fake([
            '*' => Http::response([
                'token' => 'reward-snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/reward-snap-token',
            ], 201),
        ]);

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('snap_token', 'reward-snap-token');

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame((int) $booking->total_amount, (int) $attempt->gross_amount);
        $this->assertSame((int) $booking->subtotal_amount, (int) $attempt->subtotal_amount);
        $this->assertSame((int) $booking->discount_amount, (int) $attempt->discount_amount);
        $this->assertSame((int) $booking->destination_revenue_amount, (int) $attempt->destination_revenue_amount);
        $this->assertSame((int) $booking->commission_amount, (int) $attempt->commission_amount);

        Http::assertSent(fn (ClientRequest $request): bool =>
            ($request->data()['transaction_details']['gross_amount'] ?? null) === (int) $booking->total_amount
        );

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $payload = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'reward-test-signature'),
        ];

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
        $this->assertFalse($voucher->fresh()->isAvailable());
    }

    public function test_ambiguous_midtrans_error_remains_reconcilable_without_duplicate_attempts(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-AMBIGUOUS']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 5,
        ]);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();

        Http::fake([
            '*' => Http::response(['message' => 'Temporary provider failure'], 500),
        ]);

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(502);

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('pending', $attempt->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);
        $this->assertSame(1, PaymentAttempt::where('booking_id', $booking->id)->count());
        Http::assertSentCount(1);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $notification = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-AMBIGUOUS-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'reward-test-signature'),
        ];

        $this->postJson(route('midtrans.notification'), $notification)->assertOk();
        $redeemedAt = $voucher->fresh()->redeemed_at;
        $this->assertNotNull($redeemedAt);
        $this->postJson(route('midtrans.notification'), $notification)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($redeemedAt->toIso8601String(), $voucher->fresh()->redeemed_at->toIso8601String());
    }

    public function test_verified_notification_before_api_rejection_cannot_downgrade_payment(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-RECONCILE']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 5,
        ]);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();

        Http::fake(function (ClientRequest $request) use ($booking) {
            $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
            $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
            $notification = [
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => $gross,
                'transaction_status' => 'settlement',
                'transaction_id' => 'TX-REWARD-RECONCILE-1',
                'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'reward-test-signature'),
            ];

            $this->postJson(route('midtrans.notification'), $notification)->assertOk();

            return Http::response(['error' => 'Access denied'], 403);
        });

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $redeemedAt = $voucher->fresh()->redeemed_at;
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->status);
        $this->assertNotNull($attempt->notified_at);
        $this->assertNotNull($redeemedAt);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-RECONCILE-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'reward-test-signature'),
        ])->assertOk();

        $this->assertSame($redeemedAt->toIso8601String(), $voucher->fresh()->redeemed_at->toIso8601String());
    }

    public function test_expired_or_another_customers_voucher_cannot_be_applied(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE3']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 5,
        ]);
        $voucher = Voucher::firstOrFail();

        $other = User::create([
            'name' => 'Other Voucher Customer',
            'email' => 'other-voucher@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $this->actingAs($other)
            ->from(route('bookings.create'))
            ->post(route('bookings.store'), array_merge($this->bookingPayload($voucher->id), [
                'customer_name' => $other->name,
                'email' => $other->email,
            ]))
            ->assertSessionHasErrors('voucher_id');

        $voucher->update(['expires_at' => now()->subSecond()]);
        $this->actingAs($this->customer)
            ->from(route('bookings.create'))
            ->post(route('bookings.store'), $this->bookingPayload($voucher->id))
            ->assertSessionHasErrors('voucher_id');
        $this->assertDatabaseMissing('bookings', ['voucher_id' => $voucher->id]);
    }

    public function test_discounted_completed_bookings_can_earn_future_rewards(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE4']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 4,
        ]);
        $firstVoucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($firstVoucher->id));
        $discountedBooking = Booking::where('voucher_id', $firstVoucher->id)->firstOrFail();
        $discountedBooking->update([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => now()->subDay()->toDateString(),
        ]);

        $this->post(route('reviews.store'), [
            'booking_id' => $discountedBooking->id,
            'rating' => 2,
        ])->assertSessionHas('success');

        $this->assertSame(2, Voucher::where('user_id', $this->customer->id)->count());
        $this->assertDatabaseHas('vouchers', ['source_booking_id' => $discountedBooking->id]);
    }

    public function test_expired_booking_keeps_voucher_reserved_until_pending_midtrans_attempt_is_terminal(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE5']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 4,
        ]);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        $booking->update(['payment_deadline' => now()->subMinute()]);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-REWARD-EXPIRE',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $this->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('status', Booking::STATUS_EXPIRED);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $attempt->order_id,
            'status_code' => '407',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'signature_key' => hash('sha512', $attempt->order_id.'407'.$gross.'reward-test-signature'),
        ])->assertOk();

        $this->assertNull($voucher->fresh()->current_booking_id);
    }

    public function test_tokenless_pending_attempt_does_not_create_a_duplicate_midtrans_order(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-TOKENLESS']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 5,
        ]);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-REWARD-TOKENLESS',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        Http::fake();

        $this->actingAs($this->customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);

        Http::assertNothingSent();
        $this->assertSame(1, PaymentAttempt::where('booking_id', $booking->id)->count());
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
    }

    public function test_cancellation_during_token_request_keeps_voucher_reserved_until_verified_settlement(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-INFLIGHT']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 5,
        ]);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();

        Http::fake(function (ClientRequest $request) use ($booking) {
            $this->assertSame(1, PaymentAttempt::where('booking_id', $booking->id)->count());
            $this->post(route('bookings.cancel', $booking->booking_code))
                ->assertRedirect(route('profile.bookings'));

            return Http::response([
                'token' => 'inflight-reward-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/inflight-reward-token',
            ], 201);
        });

        $this->actingAs($this->customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('inflight-reward-token', $attempt->snap_token);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNull($voucher->fresh()->redeemed_at);

        $this->from(route('bookings.create'))
            ->post(route('bookings.store'), $this->bookingPayload($voucher->id))
            ->assertRedirect(route('bookings.create'))
            ->assertSessionHasErrors('voucher_id');
        $this->assertSame(1, Booking::where('voucher_id', $voucher->id)->count());

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $notification = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-INFLIGHT-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'reward-test-signature'),
        ];

        $this->postJson(route('midtrans.notification'), $notification)->assertOk();
        $redeemedAt = $voucher->fresh()->redeemed_at;
        $this->assertNotNull($redeemedAt);
        $this->postJson(route('midtrans.notification'), $notification)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertSame($redeemedAt->toIso8601String(), $voucher->fresh()->redeemed_at->toIso8601String());
    }

    public function test_customer_cancellation_keeps_pending_payment_and_voucher_reserved_until_settlement(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-CANCEL']);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $source->id,
            'rating' => 5,
        ]);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-REWARD-CANCEL-PENDING',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $this->post(route('bookings.cancel', $booking->booking_code))->assertRedirect();

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNull($voucher->fresh()->redeemed_at);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $this->postJson(route('midtrans.notification'), [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-CANCEL-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'reward-test-signature'),
        ])->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
    }

    private function makeBooking(array $overrides = []): Booking
    {
        $subtotal = (int) round((float) $this->destination->ticket_price);

        return Booking::create(array_merge([
            'booking_code' => 'BS-'.strtoupper(substr(md5((string) microtime(true)), 0, 8)),
            'user_id' => $this->customer->id,
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'phone' => '08123456789',
            'email' => $this->customer->email,
            'visit_date' => now()->subDay()->toDateString(),
            'ticket_quantity' => 1,
            'subtotal_amount' => $subtotal,
            'discount_amount' => 0,
            'destination_revenue_amount' => (int) round($subtotal * 0.90),
            'commission_amount' => $subtotal - (int) round($subtotal * 0.90),
            'total_amount' => $subtotal,
            'status' => Booking::STATUS_COMPLETED,
        ], $overrides));
    }

    private function bookingPayload(?int $voucherId): array
    {
        return [
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'phone' => '08123456789',
            'email' => $this->customer->email,
            'visit_date' => now()->addDay()->toDateString(),
            'ticket_quantity' => 2,
            'voucher_id' => $voucherId,
        ];
    }
}
