<?php

namespace Tests\Feature;

use App\Models\Destinasi;
use App\Models\Pemesanan;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('username', 'admin')->firstOrFail();
    }

    public function test_guest_is_redirected_from_admin_panel(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/pemesanan')->assertRedirect('/admin/login');
    }

    public function test_admin_login_page_uses_username(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Bali Scenic')
            ->assertSee('name="username"', false)
            ->assertSee('noindex', false);
    }

    public function test_admin_can_sign_in_with_username(): void
    {
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'BaliScenic@2026',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_admin_pages_load(): void
    {
        $this->actingAs($this->admin);

        $paths = [
            '/admin/dashboard',
            '/admin/destinasi',
            '/admin/destinasi/tambah',
            '/admin/pemesanan',
            '/admin/ulasan',
            '/admin/rekening',
            '/admin/rekening/tambah',
            '/admin/users',
            '/admin/users/tambah',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }
    }

    public function test_admin_can_create_destination(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/destinasi', [
                'nama_destinasi' => 'Test Hidden Beach',
                'deskripsi' => 'A test destination.',
                'lokasi' => 'Bali',
                'jenis_wisata_alam' => 'Beach',
                'informasi_lainnya' => 'Test information.',
                'harga_tiket' => 25000,
                'is_aktif' => 1,
                'urutan' => 99,
            ])
            ->assertRedirect(route('admin.destinasi.index'));

        $this->assertDatabaseHas('destinasi', ['nama_destinasi' => 'Test Hidden Beach']);
    }

    public function test_admin_can_create_payment_account(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/rekening', [
                'jenis' => 'bank',
                'nama_bank' => 'Mandiri',
                'nomor_rekening' => '9876543210',
                'atas_nama' => 'Bali Scenic',
                'is_aktif' => 1,
            ])
            ->assertRedirect(route('admin.rekening.index'));

        $this->assertDatabaseHas('rekening_pembayaran', ['nomor_rekening' => '9876543210']);
    }

    public function test_admin_can_create_user(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users', [
                'nama' => 'Second Admin',
                'username' => 'second-admin',
                'email' => 'second-admin@example.com',
                'role' => 'admin',
                'is_active' => 1,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['username' => 'second-admin', 'role' => 'admin']);
    }

    public function test_admin_can_update_booking_status(): void
    {
        $customer = User::create([
            'nama' => 'Customer',
            'email' => 'customer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $destinasi = Destinasi::firstOrFail();

        $booking = Pemesanan::create([
            'kode_booking' => Pemesanan::generateKode(),
            'user_id' => $customer->id,
            'destinasi_id' => $destinasi->id,
            'nama_pemesan' => 'Customer',
            'no_telepon' => '081234567890',
            'email' => 'customer@example.com',
            'tanggal_kunjungan' => now()->addDay()->toDateString(),
            'jumlah_tiket' => 1,
            'total_pembayaran' => $destinasi->harga_tiket,
            'status' => Pemesanan::STATUS_MENUNGGU_PEMBAYARAN,
            'batas_waktu_pembayaran' => now()->addDay(),
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/pemesanan/'.$booking->id)->assertOk();

        $this->post('/admin/pemesanan/'.$booking->id.'/status', [
            'status' => Pemesanan::STATUS_SELESAI,
        ])->assertRedirect();

        $this->assertSame(Pemesanan::STATUS_SELESAI, $booking->fresh()->status);
    }

    public function test_admin_can_approve_review(): void
    {
        $customer = User::create([
            'nama' => 'Reviewer',
            'email' => 'reviewer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $destinasi = Destinasi::firstOrFail();

        $booking = Pemesanan::create([
            'kode_booking' => Pemesanan::generateKode(),
            'user_id' => $customer->id,
            'destinasi_id' => $destinasi->id,
            'nama_pemesan' => 'Reviewer',
            'no_telepon' => '081234567890',
            'email' => 'reviewer@example.com',
            'tanggal_kunjungan' => now()->subDay()->toDateString(),
            'jumlah_tiket' => 1,
            'total_pembayaran' => $destinasi->harga_tiket,
            'status' => Pemesanan::STATUS_SELESAI,
        ]);

        $review = Ulasan::create([
            'pemesanan_id' => $booking->id,
            'destinasi_id' => $destinasi->id,
            'rating' => 4,
            'komentar' => 'A pleasant visit.',
            'status_moderasi' => Ulasan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/ulasan/'.$review->id.'/approve')
            ->assertRedirect();

        $this->assertSame(Ulasan::STATUS_DISETUJUI, $review->fresh()->status_moderasi);
    }
}
