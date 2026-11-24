<?php

namespace Tests\Feature;

use App\Models\Destinasi;
use App\Models\Pemesanan;
use App\Models\RekeningPembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Destinasi $destinasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->customer = User::create([
            'nama' => 'Flow Tester',
            'email' => 'flow@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->destinasi = Destinasi::firstOrFail();
    }

    public function test_customer_pages_load(): void
    {
        $this->actingAs($this->customer);

        foreach (['/profil', '/profil/edit', '/profil/pemesanan', '/profil/ganti-password', '/notifikasi'] as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }
    }

    public function test_booking_form_loads_with_destination(): void
    {
        $this->actingAs($this->customer)
            ->get('/pesan?destinasi_id='.$this->destinasi->id)
            ->assertOk()
            ->assertSee($this->destinasi->nama_destinasi);
    }

    public function test_customer_can_create_booking(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post('/pesan', [
            'destinasi_id' => $this->destinasi->id,
            'nama_pemesan' => 'Flow Tester',
            'alamat' => 'Denpasar',
            'no_telepon' => '081234567890',
            'email' => 'flow@example.com',
            'tanggal_kunjungan' => now()->addDays(3)->toDateString(),
            'jumlah_tiket' => 2,
        ]);

        $booking = Pemesanan::firstOrFail();

        $response->assertRedirect(route('pemesanan.show', $booking->kode_booking));
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertSame($this->destinasi->id, $booking->destinasi_id);
        $this->assertSame(2, $booking->jumlah_tiket);
        $this->assertSame(Pemesanan::STATUS_MENUNGGU_PEMBAYARAN, $booking->status);

        $this->get(route('pemesanan.show', $booking->kode_booking))
            ->assertOk()
            ->assertSee($booking->kode_booking);
    }

    public function test_customer_can_upload_payment_proof(): void
    {
        Storage::fake('public');

        $booking = $this->makeBooking();

        $rekening = RekeningPembayaran::create([
            'jenis' => 'bank',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Bali Scenic',
            'is_aktif' => true,
        ]);

        $this->actingAs($this->customer)
            ->post(route('pemesanan.upload-bukti', $booking->kode_booking), [
                'rekening_id' => $rekening->id,
                'bukti_transfer' => UploadedFile::fake()->image('proof.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pembayaran', [
            'pemesanan_id' => $booking->id,
            'rekening_id' => $rekening->id,
            'status_verifikasi' => 'menunggu',
        ]);

        $this->assertSame(Pemesanan::STATUS_MENUNGGU_VERIFIKASI, $booking->fresh()->status);
    }

    public function test_customer_can_review_a_completed_booking(): void
    {
        $booking = $this->makeBooking();
        $booking->update(['status' => Pemesanan::STATUS_SELESAI]);

        $this->actingAs($this->customer)
            ->get(route('ulasan.create', ['kode_booking' => $booking->kode_booking]))
            ->assertOk()
            ->assertSee($booking->kode_booking);

        $this->post(route('ulasan.store'), [
            'id_pemesanan' => $booking->id,
            'rating' => 5,
            'komentar' => 'A beautiful destination and an easy booking process.',
        ])
            ->assertRedirect(route('profile.pemesanan'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ulasan', [
            'pemesanan_id' => $booking->id,
            'destinasi_id' => $this->destinasi->id,
            'rating' => 5,
            'status_moderasi' => 'menunggu',
        ]);
    }

    public function test_customer_can_cancel_a_waiting_booking(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->post(route('pemesanan.batalkan', $booking->kode_booking))
            ->assertRedirect(route('profile.pemesanan'));

        $this->assertSame(Pemesanan::STATUS_DIBATALKAN, $booking->fresh()->status);
    }

    private function makeBooking(): Pemesanan
    {
        return Pemesanan::create([
            'kode_booking' => Pemesanan::generateKode(),
            'user_id' => $this->customer->id,
            'destinasi_id' => $this->destinasi->id,
            'nama_pemesan' => $this->customer->nama,
            'alamat' => 'Denpasar',
            'no_telepon' => '081234567890',
            'email' => $this->customer->email,
            'tanggal_kunjungan' => now()->addDays(2)->toDateString(),
            'jumlah_tiket' => 1,
            'total_pembayaran' => $this->destinasi->harga_tiket,
            'status' => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_waktu_pembayaran' => now()->addDay(),
        ]);
    }
}
