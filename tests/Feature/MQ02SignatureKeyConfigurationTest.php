<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MQ02SignatureKeyConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private function createPendingAttempt(): array
    {
        $user = User::create([
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'password' => 'password',
        ]);

        $destination = Destination::create([
            'name' => 'Test Destination',
            'slug' => 'test-destination',
            'description' => 'Test',
            'location' => 'Test Location',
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
            'order_id' => 'TEST-ORDER-' . uniqid(),
            'gross_amount' => 50000,
            'snap_token' => 'test-token',
            'status' => 'pending',
        ]);

        return compact('user', 'destination', 'booking', 'attempt');
    }

    public function test_webhook_uses_signature_secret_key_for_verification(): void
    {
        ['attempt' => $attempt] = $this->createPendingAttempt();

        // Oct 28 2026 change: Server Key for API, Signature Secret Key for webhooks
        $serverKey = 'SB-Mid-server-TestServerKey123';
        $signatureKey = 'SB-Mid-signature-TestSignatureKey456';

        Config::set('midtrans.server_key', $serverKey);
        Config::set('midtrans.signature_key', $signatureKey);

        // Correct signature using Signature Secret Key
        $signatureString = $attempt->order_id . '200' . '50000.00' . $signatureKey;
        $correctSignature = hash('sha512', $signatureString);

        Http::fake([
            '*/v2/*/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => '50000.00',
                'transaction_id' => 'test-tx-100',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
        ]);

        $response = $this->postJson('/midtrans/notification', [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => $correctSignature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'test-tx-100',
            'payment_type' => 'qris',
        ]);

        $response->assertStatus(200);
    }

    public function test_webhook_rejects_signature_signed_with_server_key_when_keys_differ(): void
    {
        ['attempt' => $attempt] = $this->createPendingAttempt();

        $serverKey = 'SB-Mid-server-TestServerKey123';
        $signatureKey = 'SB-Mid-signature-TestSignatureKey456';

        Config::set('midtrans.server_key', $serverKey);
        Config::set('midtrans.signature_key', $signatureKey);

        // Incorrect: signing with Server Key instead of Signature Secret Key
        $wrongSignatureString = $attempt->order_id . '200' . '50000.00' . $serverKey;
        $wrongSignature = hash('sha512', $wrongSignatureString);

        Http::fake([
            '*/v2/*/status' => Http::response([
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => '50000.00',
                'transaction_id' => 'test-tx-100',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
            ]),
        ]);

        $response = $this->postJson('/midtrans/notification', [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => $wrongSignature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'test-tx-100',
            'payment_type' => 'qris',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Invalid signature.']);
    }

    public function test_signature_verification_rejects_arbitrary_incorrect_signature(): void
    {
        ['attempt' => $attempt] = $this->createPendingAttempt();

        $signatureKey = 'SB-Mid-signature-TestSignatureKey123';
        Config::set('midtrans.server_key', 'server-key');
        Config::set('midtrans.signature_key', $signatureKey);

        $wrongSignature = hash('sha512', 'wrong-data');

        $response = $this->postJson('/midtrans/notification', [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => $wrongSignature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'test-tx-100',
            'payment_type' => 'qris',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['message' => 'Invalid signature.']);
    }

    public function test_missing_signature_key_returns_503(): void
    {
        ['attempt' => $attempt] = $this->createPendingAttempt();

        Config::set('midtrans.server_key', 'server-key');
        Config::set('midtrans.signature_key', null);

        $response = $this->postJson('/midtrans/notification', [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'signature_key' => 'any-signature',
            'transaction_status' => 'settlement',
        ]);

        $response->assertStatus(503);
        $response->assertJson(['message' => 'Signature configuration unavailable.']);
    }
}
