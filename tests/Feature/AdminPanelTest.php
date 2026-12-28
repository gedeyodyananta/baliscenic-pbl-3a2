<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use \Tests\Concerns\RecordsReviewPayment;
    use RefreshDatabase;

    private User $admin;
    private string $adminPassword;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->adminPassword = Str::random(32);
        $this->admin = $this->createAdmin(['username' => 'admin', 'password' => $this->adminPassword]);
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
            ->assertSee('<html lang="id">', false)
            ->assertSee('Masuk Admin')
            ->assertSee('name="username"', false)
            ->assertSee('noindex', false);
    }

    public function test_admin_locale_is_indonesian_without_overwriting_public_locale(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get('/admin/login')
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('Masuk Admin')
            ->assertDontSee('Admin Sign In');

        $this->withSession(['locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertSee('<html lang="en">', false);

        $this->actingAs($this->admin);
        foreach ([
            '/admin/dashboard',
            '/admin/destinasi',
            '/admin/pemesanan',
            '/admin/ulasan',
            '/admin/review-reports',
            '/admin/review-audit',
            '/admin/review-moderation',
            '/admin/system-feedback',
            '/admin/articles',
            '/admin/users',
        ] as $path) {
            $this->withSession(['locale' => 'en'])
                ->get($path)
                ->assertOk()
                ->assertSee('<html lang="id">', false);
        }

        $this->get('/admin/system-feedback')
            ->assertOk()
            ->assertSeeText('Masukan Situs')
            ->assertDontSeeText('Masukan Sistem')
            ->assertSee('name="month"', false)
            ->assertSeeText(__('review.feedback_period', [], 'id'));
    }

    public function test_payment_attempt_labels_are_indonesian(): void
    {
        $this->assertSame('Berhasil', PaymentAttempt::adminStatusLabel('settlement'));
        $this->assertSame('Menunggu pembayaran', PaymentAttempt::adminStatusLabel('pending'));
        $this->assertSame('Transfer bank', PaymentAttempt::adminPaymentMethodLabel('bank_transfer'));
        $this->assertSame('Metode lainnya (provider_code)', PaymentAttempt::adminPaymentMethodLabel('provider_code'));
    }

    public function test_admin_can_sign_in_with_username(): void
    {
        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => $this->adminPassword,
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_admin_pages_load(): void
    {
        $this->actingAs($this->admin);

        $paths = [
            '/admin/dashboard' => 'Ringkasan Dasbor',
            '/admin/destinasi' => 'Destinasi',
            '/admin/destinasi/tambah' => 'Tambah Destinasi',
            '/admin/pemesanan' => 'Kelola Pemesanan',
            '/admin/ulasan' => 'Moderasi Ulasan',
            '/admin/articles' => 'Kelola Artikel',
            '/admin/users' => 'Pengelolaan Pelanggan',
        ];

        foreach ($paths as $path => $title) {
            $response = $this->get($path)->assertOk("Failed to load {$path}");
            $response->assertSee('<h1 class="adm-topbar-title">'.$title.'</h1>', false);
            $this->assertSame(1, substr_count($response->getContent(), '<h1'), $path);
        }
    }

    public function test_admin_filter_controls_have_accessible_names(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/pemesanan')
            ->assertOk()
            ->assertSee('aria-label="Cari pemesanan"', false)
            ->assertSee('aria-label="Filter pemesanan berdasarkan status"', false)
            ->assertSee('class="bk-filter-btn" aria-label="Cari pemesanan">Cari</button>', false);

        $this->get('/admin/articles')
            ->assertOk()
            ->assertSee('aria-label="Cari artikel"', false)
            ->assertSee('aria-label="Filter artikel berdasarkan status"', false)
            ->assertSee('class="bk-filter-btn" aria-label="Cari artikel">Cari</button>', false);

        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('aria-label="Cari berdasarkan nama atau email"', false)
            ->assertSee('aria-label="Cari akun"', false);

        $this->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('for="reviewDestination"', false)
            ->assertSee('id="reviewDestination"', false)
            ->assertSeeTextInOrder(['Destinasi', 'Semua Destinasi', 'Tidak ada ulasan.']);
    }

    public function test_destination_upload_and_status_controls_have_accessible_names(): void
    {
        $destination = Destination::active()->firstOrFail();

        $this->actingAs($this->admin)
            ->get('/admin/destinasi/tambah')
            ->assertOk()
            ->assertSee('for="new_photos"', false)
            ->assertSee('id="new_photos" class="adm-visually-hidden-input"', false);

        $this->get('/admin/destinasi')
            ->assertOk()
            ->assertSee('aria-label="Sembunyikan ' . e($destination->name) . '"', false);
    }

    public function test_dashboard_shows_destination_ticket_booking_metrics(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-03-31 16:00:00', 'UTC'));
        $customer = User::create([
            'name' => 'Dashboard Customer',
            'email' => 'dashboard-customer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $destination = Destination::firstOrFail();
        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Dashboard Customer',
            'phone' => '081234567890',
            'email' => 'dashboard-customer@example.com',
            'visit_date' => now()->addDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_COMPLETED,
        ]);
        $this->recordReviewPayment($booking);

        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertViewHas('selectedMonth', '2026-04')
            ->assertViewHas('weeklyVolume', [1])
            ->assertSee($booking->booking_code)
            ->assertSee($destination->name)
            ->assertSee('Rp ' . number_format($destination->ticket_price, 0, ',', '.'))
            ->assertDontSee('Day Tours')
            ->assertDontSee('Latest Inquiries');
    }

    public function test_admin_can_manage_destination_availability_and_rejects_invalid_values(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/destinasi', [
                'name' => 'Availability Test Beach',
                'ticket_price' => 50000,
                'is_active' => 1,
                'availability_status' => Destination::AVAILABILITY_AVAILABLE,
            ])
            ->assertRedirect('/admin/destinasi');

        $destination = Destination::where('name', 'Availability Test Beach')->firstOrFail();
        $this->assertSame(Destination::AVAILABILITY_AVAILABLE, $destination->availability_status);

        $this->actingAs($this->admin)
            ->put('/admin/destinasi/' . $destination->id, [
                'name' => 'Availability Test Beach',
                'ticket_price' => 50000,
                'is_active' => 1,
                'availability_status' => Destination::AVAILABILITY_TEMPORARILY_CLOSED,
            ])
            ->assertRedirect('/admin/destinasi');

        $this->assertSame(Destination::AVAILABILITY_TEMPORARILY_CLOSED, $destination->fresh()->availability_status);

        $this->actingAs($this->admin)
            ->put('/admin/destinasi/' . $destination->id, [
                'name' => 'Availability Test Beach',
                'ticket_price' => 50000,
                'is_active' => 1,
                'availability_status' => 'sold_out',
            ])
            ->assertSessionHasErrors('availability_status');
    }

    public function test_admin_can_create_destination(): void
    {
        $nextOrder = (int) Destination::max('sort_order') + 1;
        $this->actingAs($this->admin)
            ->post('/admin/destinasi', [
                'name' => 'Test Hidden Beach',
                'description' => 'A test destination.',
                'location' => 'Bali',
                'category' => 'Beach',
                'additional_information' => 'Test information.',
                'ticket_price' => 25000,
                'is_active' => 1,
                'sort_order' => 99,
            ])
            ->assertRedirect(route('admin.destinations.index'));

        $destination = Destination::where('name', 'Test Hidden Beach')->firstOrFail();
        $this->assertSame($nextOrder, $destination->sort_order);
        $this->get(route('admin.destinations.edit', $destination))->assertDontSee('name="sort_order"', false);
        $this->put(route('admin.destinations.update', $destination), [
            'name' => $destination->name, 'ticket_price' => 25000, 'is_active' => 1,
            'availability_status' => 'temporarily_closed', 'sort_order' => 0,
        ])->assertRedirect(route('admin.destinations.index'));
        $this->assertSame($nextOrder, $destination->fresh()->sort_order);
        $this->assertTrue($destination->fresh()->isTemporarilyClosed());
        $this->get(route('destinations.show', $destination->slug))->assertOk();
    }

    public function test_destination_empty_state_spans_all_table_columns(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.destinations.index', ['search' => 'no-matching-destination']))
            ->assertOk()
            ->assertSee('colspan="8"', false)
            ->assertSee('Tidak ada destinasi yang ditemukan.');
    }

    public function test_payment_account_routes_are_retired(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/rekening')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->post('/admin/rekening', [
                'type' => 'bank',
                'bank_name' => 'Mandiri',
                'account_number' => '9876543210',
                'account_holder' => 'Bali Scenic',
                'is_active' => 1,
            ])
            ->assertNotFound();
    }

    public function test_web_admin_provisioning_is_disabled(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/users', [
                'name' => 'Second Admin',
                'username' => 'second-admin',
                'email' => 'second-admin@example.com',
                'role' => 'admin',
                'is_active' => 1,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertMethodNotAllowed();

        $this->get('/admin/users/tambah')->assertNotFound();
        $this->get('/admin/users/administrators')->assertNotFound();
        $this->assertDatabaseMissing('users', ['username' => 'second-admin']);
    }

    public function test_customer_details_are_read_only_and_separate_from_administrator_management(): void
    {
        $customer = User::create([
            'name' => 'Existing Customer',
            'email' => 'existing-customer@example.com',
            'username' => 'retired-customer-handle',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => User::ROLE_ADMIN]))
            ->assertOk()->assertSeeText('Lihat detail')->assertSeeText($customer->email)
            ->assertDontSeeText($customer->username)
            ->assertDontSee('/admin/users/administrators', false)
            ->assertDontSee('/admin/users/tambah', false);
        $this->get(route('admin.users.index', ['search' => $customer->username]))->assertOk()
            ->assertDontSeeText($customer->email);
        $this->withSession(['locale' => 'id'])->get(route('admin.users.details', $customer))
            ->assertOk()
            ->assertSeeText('Detail Pelanggan')->assertSeeText($customer->email)
            ->assertDontSeeText($customer->username)
            ->assertSeeText('Riwayat perubahan status akun')
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertDontSee('name="email"', false)->assertDontSee('name="password"', false)->assertDontSee('name="role"', false);

        $this->put('/admin/users/'.$customer->id, [
            'name' => $customer->name,
            'email' => $customer->email,
            'role' => User::ROLE_ADMIN,
            'is_active' => 1,
        ])->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function test_admin_cannot_change_own_role_or_deactivate_self(): void
    {
        $this->actingAs($this->admin)
            ->put('/admin/users/'.$this->admin->id, [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => User::ROLE_CUSTOMER,
                'is_active' => 0,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_booking_status(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $destination = Destination::firstOrFail();

        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Customer',
            'phone' => '081234567890',
            'email' => 'customer@example.com',
            'visit_date' => now()->addDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => now()->addDay(),
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/pemesanan/'.$booking->id)
            ->assertOk()
            ->assertSee('pembayaran terverifikasi')
            ->assertDontSee('value="completed"', false);

        $this->post('/admin/pemesanan/'.$booking->id.'/status', [
            'status' => Booking::STATUS_COMPLETED,
        ])->assertRedirect()
            ->assertSessionHas('error', 'Pemesanan hanya dapat diselesaikan setelah pembayaran terverifikasi.');

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);

        $booking->update(['status' => Booking::STATUS_PAID]);
        $this->post('/admin/pemesanan/'.$booking->id.'/status', [
            'status' => Booking::STATUS_COMPLETED,
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->recordReviewPayment($booking);
        $this->post('/admin/pemesanan/'.$booking->id.'/status', [
            'status' => Booking::STATUS_COMPLETED,
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
    }

    public function test_admin_cancellation_keeps_an_in_flight_midtrans_attempt_pending(): void
    {
        $customer = User::create([
            'name' => 'Pending Payment Customer',
            'email' => 'pending-payment@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $destination = Destination::firstOrFail();
        $booking = Booking::create([
            'booking_code' => 'BS-CANCEL-PENDING',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => now()->addDay(),
        ]);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-ADMIN-CANCEL-PENDING-1',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.status', $booking), [
                'status' => Booking::STATUS_CANCELLED,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
        $this->assertSame('pending', $attempt->fresh()->status);
    }

    public function test_booking_export_applies_list_search_and_status_filters(): void
    {
        $customer = User::create([
            'name' => 'Export Customer',
            'email' => 'export-customer@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $destination = Destination::firstOrFail();
        $createBooking = function (string $name, string $status) use ($customer, $destination): Booking {
            return Booking::create([
                'booking_code' => Booking::generateCode(),
                'user_id' => $customer->id,
                'destination_id' => $destination->id,
                'customer_name' => $name,
                'phone' => '081234567890',
                'email' => $customer->email,
                'visit_date' => now()->addDay()->toDateString(),
                'ticket_quantity' => 1,
                'total_amount' => $destination->ticket_price,
                'status' => $status,
            ]);
        };

        $matchingCancelled = $createBooking('Matching Visitor', Booking::STATUS_CANCELLED);
        $matchingPaid = $createBooking('Matching Visitor', Booking::STATUS_PAID);
        $otherCancelled = $createBooking('Other Visitor', Booking::STATUS_CANCELLED);
        $filters = [
            'search' => 'Matching',
            'status' => Booking::STATUS_CANCELLED,
        ];

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.index', $filters))
            ->assertOk()
            ->assertSee(e(route('admin.bookings.export', $filters)), false);

        $response = $this->get(route('admin.bookings.export', $filters))
            ->assertOk()
            ->assertDownload('pemesanan-' . now()->format('Y-m-d') . '.csv');
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        [$header, $row] = explode("\r\n", substr($csv, 3));
        $this->assertContains('Tanggal dibuat (WITA)', str_getcsv($header, escape: ''));
        $fields = str_getcsv($row, escape: '');
        $this->assertSame("'081234567890", $fields[3]);
        $this->assertSame($matchingCancelled->visit_date->toDateString(), $fields[5]);
        $this->assertSame((float) $matchingCancelled->total_amount, (float) $fields[11]);
        $content = substr($csv, 3);

        $this->assertStringContainsString($matchingCancelled->booking_code, $content);
        $this->assertStringNotContainsString($matchingPaid->booking_code, $content);
        $this->assertStringNotContainsString($otherCancelled->booking_code, $content);

        // MQ-06: Neutralize spreadsheet formula payloads in booking CSV export
        $formulaBooking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => '=CMD("calc")',
            'phone' => '+628123456789',
            'email' => '@evil.example.com',
            'visit_date' => now()->addDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_CANCELLED,
        ]);
        $formulaCsv = ltrim($this->get(route('admin.bookings.export'))->assertOk()->streamedContent(), "\xEF\xBB\xBF");
        $this->assertStringContainsString("'=CMD(\"\"calc\"\")", $formulaCsv);
        $this->assertStringContainsString("'+628123456789", $formulaCsv);
        $this->assertStringContainsString("'@evil.example.com", $formulaCsv);
        $this->assertStringContainsString($formulaBooking->booking_code, $formulaCsv);
    }

    public function test_admin_can_record_manual_refund_when_cancelling_paid_booking(): void
    {
        $customer = User::create([
            'name' => 'Refund Customer',
            'email' => 'refund-customer@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $destination = Destination::firstOrFail();
        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(3)->toDateString(),
            'ticket_quantity' => 2,
            'total_amount' => $destination->ticket_price * 2,
            'status' => Booking::STATUS_PAID,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Pengembalian dana diproses secara manual melalui Midtrans')
            ->assertDontSee('value="awaiting_payment"', false);

        $this->post(route('admin.bookings.status', $booking), [
            'status' => Booking::STATUS_AWAITING_PAYMENT,
        ])->assertRedirect()
            ->assertSessionHas('error', 'Transisi status pemesanan tidak valid.');

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);

        $this->post(route('admin.bookings.status', $booking), [
            'status' => Booking::STATUS_CANCELLED,
            'reason' => 'Cuaca ekstrem',
            'refund_issued' => 1,
        ])->assertRedirect()
            ->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->status);
        $this->assertTrue($booking->refund_issued);
        $this->assertNotNull($booking->refunded_at);

        $this->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Dana dikembalikan');

        $this->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Status pengembalian dana:')
            ->assertSee('Sudah diproses');
    }

    public function test_admin_can_approve_and_unpublish_review(): void
    {
        $customer = User::create([
            'name' => 'Reviewer',
            'email' => 'reviewer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $destination = Destination::firstOrFail();

        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Reviewer',
            'phone' => '081234567890',
            'email' => 'reviewer@example.com',
            'visit_date' => now()->subDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $this->recordReviewPayment($booking);
        $review = Review::create([
            'booking_id' => $booking->id,
            'destination_id' => $destination->id,
            'rating' => 4,
            'comment' => 'A pleasant visit.',
            'status' => Review::STATUS_PENDING,
        ]);

        $pendingReviewsUrl = route('admin.reviews.index', ['status' => Review::STATUS_PENDING]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('href="'.$pendingReviewsUrl.'" class="dash-attn-cta"', false)
            ->assertSee('href="'.$pendingReviewsUrl.'" class="dash-data-panel__link"', false);

        $this->get(route('admin.reviews.index', ['destination_id' => $destination->id, 'status' => Review::STATUS_PENDING]))
            ->assertOk()
            ->assertSee('for="reviewDestination"', false)
            ->assertSee('value="'.$destination->id.'" selected', false)
            ->assertSee('class="adm-badge adm-badge-pending"', false)
            ->assertSee('class="rv-btn rv-btn--approve"', false)
            ->assertSee(route('admin.reviews.approve', $review), false)
            ->assertSee(route('admin.reviews.reject', $review), false)
            ->assertDontSee(route('admin.reviews.unpublish', $review), false);

        $this->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSeeText('Menunggu');

        $this->post(route('admin.reviews.approve', $review))->assertRedirect();

        $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);
        $this->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSeeText('Disetujui');

        $this->get(route('admin.reviews.index', ['status' => Review::STATUS_APPROVED]))
            ->assertOk()
            ->assertSee('class="adm-badge adm-badge-approved"', false)
            ->assertSee('class="rv-btn rv-btn--unpublish"', false)
            ->assertSee(route('admin.reviews.unpublish', $review), false)
            ->assertDontSee(route('admin.reviews.approve', $review), false);

        $this->post(route('admin.reviews.unpublish', $review))->assertRedirect();
        $this->assertSame(Review::STATUS_PENDING, $review->fresh()->status);
        $this->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSeeText('Disembunyikan');
    }

    public function test_only_admin_can_delete_review(): void
    {
        $customer = User::create([
            'name' => 'Protected Reviewer',
            'email' => 'protected-reviewer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $destination = Destination::active()->firstOrFail();

        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => 'Protected Reviewer',
            'phone' => '081234567890',
            'email' => 'protected-reviewer@example.com',
            'visit_date' => now()->subDay()->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_COMPLETED,
        ]);

        $review = Review::create([
            'booking_id' => $booking->id,
            'destination_id' => $destination->id,
            'rating' => 5,
            'comment' => 'Protected review record.',
            'status' => Review::STATUS_APPROVED,
        ]);

        $url = route('admin.reviews.destroy', $review);
        $this->actingAs($customer)->delete($url)->assertForbidden();

        $this->assertDatabaseHas('reviews', ['id' => $review->id]);

        $this->actingAs($this->admin)
            ->from(route('admin.reviews.index'))
            ->delete($url)
            ->assertRedirect(route('admin.reviews.index'));

        $this->assertSoftDeleted($review);
    }
}
