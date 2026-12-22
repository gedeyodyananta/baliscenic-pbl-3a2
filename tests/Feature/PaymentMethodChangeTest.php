<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CloseMidtransPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentMethodChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        Http::preventStrayRequests();
        config(['midtrans.is_production' => false, 'midtrans.server_key' => 'SB-Mid-server-tests',
            'midtrans.client_key' => 'SB-Mid-client-tests', 'midtrans.signature_key' => 'webhook-secret',
            'midtrans.order_status_covers_enabled_channels' => false]);
    }

    public function test_confirmed_bca_closure_allows_exactly_one_linked_order_and_preserves_the_booking_and_voucher(): void
    {
        [$booking, $original, $voucher] = $this->fixture(withVoucher: true);
        $before = $booking->only(['booking_code', 'ticket_quantity', 'subtotal_amount', 'discount_amount', 'total_amount', 'voucher_id', 'payment_deadline']);
        $closed = false;
        $created = 0;
        Http::fake(function (Request $request) use ($booking, $original, &$closed, &$created) {
            if ($request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions') {
                $created++;
                $this->assertTrue($closed);
                $this->assertNotNull($original->fresh()->closed_at);
                $this->assertSame((int) $booking->total_amount, $request['transaction_details']['gross_amount']);

                // Another tab arriving while the Snap request is in flight must see the reserved successor.
                $this->postJson($this->tokenUrl($booking))->assertConflict();

                return Http::response(['token' => 'replacement-token'], 201);
            }
            if (str_ends_with($request->url(), '/old-transaction/cancel')) {
                $closed = true;

                return Http::response(['transaction_status' => 'cancel']);
            }
            if (str_ends_with($request->url(), '/old-token/cancel')) {
                $this->assertNotNull($original->fresh()->replacement_requested_at);
                $this->postJson($this->tokenUrl($booking))->assertConflict();
                $this->postJson($this->replaceUrl($booking, $original))->assertAccepted();

                return Http::response(['canceled_at' => now()->toIso8601String()]);
            }

            if (str_ends_with($request->url(), '/BS-PREVIOUS/status') || str_ends_with($request->url(), '/old-transaction/status')) {
                return Http::response($this->providerStatus($original, $closed ? 'cancel' : 'pending'));
            }

            return null;
        });

        $this->postJson($this->replaceUrl($booking, $original))->assertOk()->assertJsonPath('method_change.state', 'ready');
        $this->postJson($this->replaceUrl($booking, $original))->assertOk()->assertJsonPath('method_change.state', 'ready');
        $this->assertSame(1, $booking->paymentAttempts()->count());
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNull($voucher->fresh()->redeemed_at);

        $this->postJson($this->tokenUrl($booking))->assertOk()->assertJsonPath('snap_token', 'replacement-token');
        $this->postJson($this->tokenUrl($booking))->assertOk()->assertJsonPath('snap_token', 'replacement-token');
        $this->postJson($this->replaceUrl($booking, $original))->assertConflict();
        $this->assertSame(1, $created);
        $this->assertEquals($before, $booking->fresh()->only(array_keys($before)));
        $successor = $booking->paymentAttempts()->where('replaces_attempt_id', $original->id)->sole();
        $this->assertNotSame($original->order_id, $successor->order_id);
        $this->assertSame($original->gross_amount, $successor->gross_amount);

        Http::fake(['*/replacement-transaction/status' => Http::response($this->providerStatus($successor, 'settlement', 'replacement-transaction'))]);
        $this->notifySettlement($successor, 'replacement-transaction');
        $this->notifySettlement($successor, 'replacement-transaction');
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame(1, $booking->userNotifications()->count());
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
    }

    public function test_snap_closure_and_an_order_lookup_404_keep_the_intent_blocked_across_reload(): void
    {
        [$booking, $original] = $this->fixture();
        Http::fake([
            '*/old-token/cancel' => Http::response(['canceled_at' => now()->toIso8601String()]),
            '*/status' => Http::response(['status_code' => '404']),
        ]);

        $show = route('bookings.show', $booking->booking_code);
        $body = $this->withSession(['locale' => 'en'])->get($show)->assertOk()->getContent();
        $page = new \DOMDocument;
        @$page->loadHTML($body);
        $control = (new \DOMXPath($page))->query('//button[@data-payment-method-change and not(@hidden)]')->item(0);
        $this->assertNotNull($control);
        $this->assertSame('Change payment method', trim($control->textContent));
        $this->postJson($this->replaceUrl($booking, $original))->assertAccepted()->assertJsonPath('method_change.state', 'pending');
        $this->withSession(['locale' => 'en'])->get($show)->assertSee(__('app.booking_payment_change_pending', [], 'en'));
        $this->postJson($this->tokenUrl($booking))->assertConflict()->assertJsonPath('message', __('app.booking_payment_change_pending'));
        app(CloseMidtransPayment::class)->reconcileOpenOrders();
        $this->assertNull($original->fresh()->closed_at);
        $this->assertNotNull($original->fresh()->snap_closed_at);
        $this->assertSame(1, $booking->paymentAttempts()->count());
    }

    #[DataProvider('unverifiedChannels')]
    public function test_unverified_channels_wait_for_terminal_status_and_scheduler_recovers_the_request(string $method, ?string $bank, string $initialStatus, bool $requiresTransactionId): void
    {
        [$booking, $original] = $this->fixture();
        $state = $initialStatus;
        Http::fake(function (Request $request) use ($original, $method, $bank, $requiresTransactionId, &$state) {
            if (str_ends_with($request->url(), '/old-token/cancel')) {
                return Http::response(['canceled_at' => now()->toIso8601String()]);
            }
            $this->assertSame('GET', $request->method());
            if ($requiresTransactionId && str_ends_with($request->url(), '/BS-PREVIOUS/status')) {
                return Http::response(['status_code' => '404']);
            }

            return Http::response(array_replace($this->providerStatus($original, $state), [
                'payment_type' => $method,
                'va_numbers' => $bank === null ? [] : [['bank' => $bank]],
            ]));
        });

        if ($requiresTransactionId) {
            $payload = $this->providerStatus($original, $state);
            $this->postJson(route('midtrans.notification'), $payload + [
                'signature_key' => hash('sha512', $original->order_id.$payload['status_code'].$original->gross_amount.'webhook-secret'),
            ])->assertOk();
        }

        $this->postJson($this->replaceUrl($booking, $original))->assertAccepted();
        $this->postJson($this->tokenUrl($booking))->assertConflict();
        $this->assertNull($original->fresh()->closed_at);
        $requests = count(Http::recorded());
        $this->getJson(route('bookings.status', ['code' => $booking->booking_code, 'payment_method' => 1]))
            ->assertJsonPath('method_change.state', 'pending');
        Http::assertSentCount($requests);

        $state = 'expire';
        app(CloseMidtransPayment::class)->reconcileOpenOrders();
        $this->getJson(route('bookings.status', ['code' => $booking->booking_code, 'payment_method' => 1]))
            ->assertJsonPath('method_change.state', 'ready')->assertJsonPath('status', Booking::STATUS_AWAITING_PAYMENT);
        $this->assertSame(1, $booking->paymentAttempts()->count());
    }

    public function test_qris_replacement_falls_back_to_expire_when_cancel_fails_and_verifies_authoritative_status(): void
    {
        [$booking, $original, $voucher] = $this->fixture(withVoucher: true);
        $before = $booking->only(['booking_code', 'ticket_quantity', 'subtotal_amount', 'discount_amount', 'total_amount', 'voucher_id', 'payment_deadline']);
        $qrisState = 'pending';

        Http::fake(function (Request $request) use ($original, &$qrisState) {
            if (str_ends_with($request->url(), '/old-token/cancel')) {
                return Http::response(['canceled_at' => now()->toIso8601String()]);
            }
            if (str_ends_with($request->url(), '/old-transaction/cancel')) {
                // Midtrans Sandbox returns HTTP 500 on /cancel for QRIS.
                return Http::response(['status_code' => '500', 'status_message' => 'Sorry. Our system is recovering from unexpected issues.'], 500);
            }
            if (str_ends_with($request->url(), '/old-transaction/expire')) {
                $qrisState = 'expire';

                return Http::response([
                    'status_code' => '407',
                    'transaction_id' => 'old-transaction',
                    'order_id' => $original->order_id,
                    'transaction_status' => 'expire',
                    'payment_type' => 'qris',
                ]);
            }
            if (str_ends_with($request->url(), '/BS-PREVIOUS/status') || str_ends_with($request->url(), '/old-transaction/status')) {
                return Http::response(array_replace($this->providerStatus($original, $qrisState), [
                    'payment_type' => 'qris',
                    'va_numbers' => [],
                ]));
            }
            if ($request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions') {
                return Http::response(['token' => 'qris-replacement-token'], 201);
            }

            return null;
        });

        $this->postJson($this->replaceUrl($booking, $original))
            ->assertOk()
            ->assertJsonPath('method_change.state', 'ready');

        $this->assertSame('cancelled', $original->fresh()->status);
        $this->assertNotNull($original->fresh()->closed_at);
        $this->assertEquals($before, $booking->fresh()->only(array_keys($before)));
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        $this->postJson($this->tokenUrl($booking))
            ->assertOk()
            ->assertJsonPath('snap_token', 'qris-replacement-token');

        $this->assertSame(2, $booking->paymentAttempts()->count());
        $this->assertSame($original->id, $booking->paymentAttempts()->latest('id')->first()->replaces_attempt_id);
    }

    public function test_qris_replacement_stays_pending_when_authoritative_status_remains_pending(): void
    {
        [$booking, $original] = $this->fixture();

        Http::fake(function (Request $request) use ($original) {
            if (str_ends_with($request->url(), '/old-token/cancel')) {
                return Http::response(['canceled_at' => now()->toIso8601String()]);
            }
            if (str_ends_with($request->url(), '/old-transaction/cancel') || str_ends_with($request->url(), '/old-transaction/expire')) {
                return Http::response(['status_code' => '500'], 500);
            }
            if (str_ends_with($request->url(), '/BS-PREVIOUS/status') || str_ends_with($request->url(), '/old-transaction/status')) {
                return Http::response(array_replace($this->providerStatus($original, 'pending'), [
                    'payment_type' => 'qris',
                    'va_numbers' => [],
                ]));
            }

            return null;
        });

        $this->postJson($this->replaceUrl($booking, $original))
            ->assertAccepted()
            ->assertJsonPath('method_change.state', 'pending');

        $this->postJson($this->tokenUrl($booking))->assertConflict();
        $this->assertNull($original->fresh()->closed_at);
    }

    public function test_payment_button_states_reflect_pending_and_ready_reconciliation_in_en_and_id(): void
    {
        [$booking, $original] = $this->fixture();
        $original->update([
            'replacement_requested_at' => now(),
            'snap_closed_at' => now(),
        ]);

        foreach (['en', 'id'] as $locale) {
            app()->setLocale($locale);
            $this->withSession(['locale' => $locale])
                ->actingAs($booking->user)
                ->get(route('bookings.show', $booking->booking_code))
                ->assertOk()
                ->assertSee(__('app.booking_payment_waiting_closure', [], $locale))
                ->assertSee(__('app.booking_payment_change_check', [], $locale));
        }

        $original->update(['closed_at' => now(), 'status' => 'expired']);

        foreach (['en', 'id'] as $locale) {
            app()->setLocale($locale);
            $this->withSession(['locale' => $locale])
                ->actingAs($booking->user)
                ->get(route('bookings.show', $booking->booking_code))
                ->assertOk()
                ->assertSee(__('app.booking_payment_choose_new_method', [], $locale))
                ->assertSee(__('app.booking_payment_change_ready', [], $locale));
        }
    }

    public static function unverifiedChannels(): array
    {
        return [
            'card authorization' => ['credit_card', null, 'authorize', false],
            'DANA by transaction ID' => ['dana', null, 'pending', true],
            'BNI virtual account' => ['bank_transfer', 'bni', 'pending', false],
            'bank transfer without a verified bank' => ['bank_transfer', null, 'pending', false],
        ];
    }

    public function test_gateway_status_outage_keeps_replacement_and_voucher_on_hold(): void
    {
        [$booking, $original, $voucher] = $this->fixture(withVoucher: true);
        Http::fake([
            '*/old-token/cancel' => Http::response(['canceled_at' => now()->toIso8601String()]),
            '*/status' => Http::response([], 503),
        ]);

        $this->postJson($this->replaceUrl($booking, $original))->assertAccepted();
        $this->postJson($this->replaceUrl($booking, $original))->assertAccepted();
        $this->postJson($this->tokenUrl($booking))->assertConflict();
        $this->assertNotNull($original->fresh()->snap_closed_at);
        $this->assertNull($original->fresh()->closed_at);
        $this->assertSame(1, $booking->paymentAttempts()->count());
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNull($voucher->fresh()->redeemed_at);
    }

    public function test_an_old_payment_confirmed_during_closure_stops_replacement(): void
    {
        [$booking, $original] = $this->fixture();
        Http::fake([
            '*/old-token/cancel' => Http::response(['canceled_at' => now()->toIso8601String()]),
            '*/status' => Http::response($this->providerStatus($original, 'settlement')),
        ]);
        $this->postJson($this->replaceUrl($booking, $original))->assertOk()->assertJsonPath('payment_confirmed', true);
        $this->postJson($this->tokenUrl($booking))->assertUnprocessable();
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame(1, $booking->paymentAttempts()->count());
        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/old-transaction/cancel'));
    }

    public function test_failed_replacement_token_request_keeps_the_reserved_order_and_cannot_fork(): void
    {
        [$booking, $original] = $this->fixture();
        $original->update(['replacement_requested_at' => now(), 'closed_at' => now(), 'snap_closed_at' => now(), 'status' => 'cancelled']);
        Http::fake(['*/snap/v1/transactions' => Http::failedConnection()]);

        $this->postJson($this->tokenUrl($booking))->assertStatus(502);
        $this->postJson($this->tokenUrl($booking))->assertConflict();
        $this->postJson($this->replaceUrl($booking, $original))->assertConflict();
        Http::assertSentCount(1);
        $this->assertNull($booking->paymentAttempts()->where('replaces_attempt_id', $original->id)->sole()->snap_token);
    }

    public function test_late_delivery_of_old_settlement_during_snap_creation_withholds_the_new_token(): void
    {
        [$booking, $original] = $this->fixture();
        $original->update(['replacement_requested_at' => now(), 'closed_at' => now(), 'snap_closed_at' => now(), 'status' => 'cancelled']);
        Http::fake(function (Request $request) use ($original) {
            if (str_ends_with($request->url(), '/snap/v1/transactions')) {
                $this->notifySettlement($original, 'old-transaction');

                return Http::response(['token' => 'unexposed-token'], 201);
            }

            return Http::response($this->providerStatus($original, 'settlement'));
        });

        $this->postJson($this->tokenUrl($booking))->assertConflict()->assertJsonMissingPath('snap_token');
        $this->postJson($this->tokenUrl($booking))->assertUnprocessable();
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('unexposed-token', $booking->paymentAttempts()->where('replaces_attempt_id', $original->id)->sole()->snap_token);
        $this->assertSame(1, $booking->userNotifications()->count());
    }

    public function test_replacement_is_owner_scoped_and_checks_the_deadline_before_closing(): void
    {
        [$booking, $original] = $this->fixture();
        $this->actingAs(User::factory()->create())->postJson($this->replaceUrl($booking, $original))->assertNotFound();
        $booking->update(['payment_deadline' => now()->addMinutes(4)]);
        $this->actingAs($booking->user)->postJson($this->replaceUrl($booking, $original))->assertUnprocessable();
        $this->assertNull($original->fresh()->replacement_requested_at);
        Http::assertNothingSent();
    }

    private function fixture(bool $withVoucher = false): array
    {
        $customer = User::factory()->create();
        $destination = Destination::create(['name' => 'Test Destination', 'slug' => 'payment-method-test', 'description' => 'Description',
            'location' => 'Bali', 'category' => 'waterfall', 'ticket_price' => 50_000, 'is_active' => true]);
        $booking = Booking::create(['booking_code' => Booking::generateCode(), 'user_id' => $customer->id, 'destination_id' => $destination->id,
            'customer_name' => $customer->name, 'email' => $customer->email, 'phone' => '081234567890', 'visit_date' => now()->addDays(2)->toDateString(),
            'ticket_quantity' => 2, 'status' => Booking::STATUS_AWAITING_PAYMENT, 'subtotal_amount' => 100_000,
            'discount_amount' => $withVoucher ? 3_000 : 0, 'total_amount' => $withVoucher ? 97_000 : 100_000,
            'destination_revenue_amount' => 90_000, 'commission_amount' => $withVoucher ? 7_000 : 10_000, 'payment_deadline' => now()->addHours(2)]);
        $voucher = null;
        if ($withVoucher) {
            $source = $booking->replicate();
            $source->fill(['booking_code' => Booking::generateCode(), 'status' => Booking::STATUS_COMPLETED])->save();
            $review = Review::create(['booking_id' => $source->id, 'destination_id' => $destination->id, 'rating' => 5,
                'comment' => 'Great visit', 'status' => Review::STATUS_APPROVED]);
            $voucher = Voucher::create(['user_id' => $customer->id, 'source_booking_id' => $source->id, 'review_id' => $review->id,
                'code' => 'VCH-PAYMENT-TEST', 'discount_basis_points' => 300, 'expires_at' => now()->addDay(),
                'current_booking_id' => $booking->id, 'reserved_at' => now()]);
            $booking->update(['voucher_id' => $voucher->id]);
        }
        $attempt = $booking->paymentAttempts()->create(['order_id' => 'BS-PREVIOUS', 'gross_amount' => $booking->total_amount,
            'status' => 'pending', 'snap_token' => 'old-token']);
        $this->actingAs($customer);

        return [$booking, $attempt, $voucher];
    }

    private function providerStatus(PaymentAttempt $attempt, string $status, string $id = 'old-transaction'): array
    {
        return ['order_id' => $attempt->order_id, 'transaction_id' => $id, 'gross_amount' => $attempt->gross_amount,
            'status_code' => $status === 'pending' ? '201' : '200', 'transaction_status' => $status,
            'currency' => 'IDR', 'fraud_status' => 'accept', 'payment_type' => 'bank_transfer', 'va_numbers' => [['bank' => 'bca']]];
    }

    private function notifySettlement(PaymentAttempt $attempt, string $id): void
    {
        $payload = $this->providerStatus($attempt, 'settlement', $id);
        $this->postJson(route('midtrans.notification'), $payload + [
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$attempt->gross_amount.'webhook-secret'),
        ])->assertOk();
    }

    private function replaceUrl(Booking $booking, PaymentAttempt $attempt): string
    {
        return route('bookings.payment.replace', ['code' => $booking->booking_code, 'attempt' => $attempt->id]);
    }

    private function tokenUrl(Booking $booking): string
    {
        return route('bookings.payment.token', $booking->booking_code);
    }
}
