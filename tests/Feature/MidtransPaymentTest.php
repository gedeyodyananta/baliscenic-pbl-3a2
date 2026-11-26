<?php

namespace Tests\Feature;

use App\Models\Destinasi;
use App\Models\Pemesanan;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
        $this->artisan('db:seed', ['--force' => true])->assertExitCode(0);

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
            ->postJson(route('pemesanan.payment.token', $booking->kode_booking))
            ->assertOk()
            ->assertJsonPath('snap_token', 'sandbox-snap-token');

        $this->assertDatabaseHas('payment_attempts', [
            'pemesanan_id' => $booking->id,
            'snap_token' => 'sandbox-snap-token',
            'gross_amount' => $booking->total_pembayaran,
        ]);

        Http::assertSent(function (ClientRequest $request) use ($booking): bool {
            return ($request->data()['callbacks']['finish'] ?? null)
                === 'https://tunnel.example/pesan/' . $booking->kode_booking;
        });
    }

    public function test_booking_status_endpoint_is_limited_to_the_booking_owner(): void
    {
        $owner = $this->makeCustomer();
        $otherCustomer = $this->makeCustomer('other-midtrans@example.com');
        $booking = $this->makeBooking($owner);

        $this->actingAs($owner)
            ->getJson(route('pemesanan.status', $booking->kode_booking))
            ->assertOk()
            ->assertExactJson(['status' => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN]);

        $this->actingAs($otherCustomer)
            ->getJson(route('pemesanan.status', $booking->kode_booking))
            ->assertNotFound();
    }

    public function test_booking_status_endpoint_reports_expired_pending_bookings_as_expired(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $booking->update(['batas_waktu_pembayaran' => now()->subMinute()]);

        $this->actingAs($customer)
            ->getJson(route('pemesanan.status', $booking->kode_booking))
            ->assertOk()
            ->assertExactJson(['status' => Pemesanan::STATUS_KEDALUWARSA]);

        $this->assertSame(
            Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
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
            ->postJson(route('pemesanan.payment.token', $booking->kode_booking))
            ->assertStatus(503);

        $this->assertDatabaseMissing('payment_attempts', ['pemesanan_id' => $booking->id]);
    }

    public function test_midtrans_api_rejection_is_recorded_as_failed_and_returns_safe_message(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);

        Http::fake([
            '*' => Http::response(['error' => 'Access denied'], 403),
        ]);

        $this->actingAs($customer)
            ->postJson(route('pemesanan.payment.token', $booking->kode_booking))
            ->assertStatus(502)
            ->assertJsonMissing(['error' => 'Access denied']);

        $attempt = \App\Models\PaymentAttempt::where('pemesanan_id', $booking->id)->firstOrFail();
        $this->assertSame('failed', $attempt->status);
    }

    public function test_verified_settlement_notification_marks_booking_paid(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->kode_booking . '-' . 'ABC123';
        $grossAmount = number_format((float) $booking->total_pembayaran, 2, '.', '');

        PaymentAttempt::create([
            'pemesanan_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $booking->total_pembayaran,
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

        $this->assertSame(Pemesanan::STATUS_DIBAYAR, $booking->fresh()->status);

        $this->actingAs($customer)
            ->get(route('pemesanan.show', $booking->kode_booking))
            ->assertOk()
            ->assertSee('bk-eticket');
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->kode_booking . '-ABC123';

        $this->postJson(route('midtrans.notification'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '10000',
            'signature_key' => str_repeat('0', 128),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertUnauthorized();

        $this->assertSame(Pemesanan::STATUS_MENUNGGU_PEMBAYARAN, $booking->fresh()->status);
    }

    public function test_notification_gross_amount_must_match_booking_attempt(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->kode_booking . '-GROSS01';

        PaymentAttempt::create([
            'pemesanan_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $booking->total_pembayaran,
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

        $this->assertSame(Pemesanan::STATUS_MENUNGGU_PEMBAYARAN, $booking->fresh()->status);
        $this->assertSame('pending', PaymentAttempt::where('order_id', $orderId)->firstOrFail()->status);
    }

    public function test_repeated_settlement_notification_is_idempotent(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $orderId = 'BS-' . $booking->kode_booking . '-IDEMP01';
        $grossAmount = number_format((float) $booking->total_pembayaran, 2, '.', '');

        PaymentAttempt::create([
            'pemesanan_id' => $booking->id,
            'order_id' => $orderId,
            'gross_amount' => $booking->total_pembayaran,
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

        $this->assertSame(Pemesanan::STATUS_DIBAYAR, $booking->fresh()->status);
        $this->assertSame('paid', PaymentAttempt::where('order_id', $orderId)->firstOrFail()->status);
    }

    public function test_admin_cannot_mark_booking_paid_manually(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $admin = User::create([
            'nama' => 'Midtrans Admin',
            'email' => 'midtrans-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pemesanan.status', $booking), [
                'status' => Pemesanan::STATUS_DIBAYAR,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Pemesanan::STATUS_MENUNGGU_PEMBAYARAN, $booking->fresh()->status);
    }

    public function test_e_ticket_is_hidden_without_a_verified_payment_attempt(): void
    {
        $customer = $this->makeCustomer();
        $booking = $this->makeBooking($customer);
        $booking->update(['status' => Pemesanan::STATUS_DIBAYAR]);

        $this->actingAs($customer)
            ->get(route('pemesanan.show', $booking->kode_booking))
            ->assertOk()
            ->assertDontSee('OFFICIAL ENTRY PASS')
            ->assertDontSee('TIKET MASUK RESMI');
    }

    private function makeCustomer(string $email = 'midtrans@example.com'): User
    {
        return User::create([
            'nama' => 'Midtrans Tester',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    private function makeBooking(User $customer): Pemesanan
    {
        $destinasi = Destinasi::firstOrFail();

        return Pemesanan::create([
            'kode_booking' => Pemesanan::generateKode(),
            'user_id' => $customer->id,
            'destinasi_id' => $destinasi->id,
            'nama_pemesan' => $customer->nama,
            'alamat' => 'Denpasar',
            'no_telepon' => '081234567890',
            'email' => $customer->email,
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
            'jumlah_tiket' => 1,
            'total_pembayaran' => $destinasi->harga_tiket,
            'status' => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_waktu_pembayaran' => now()->addDay(),
        ]);
    }
}
