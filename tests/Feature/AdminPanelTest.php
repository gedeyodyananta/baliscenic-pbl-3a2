<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Models\Review;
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
            '/admin/dashboard' => 'Dashboard Overview',
            '/admin/destinasi' => 'Destinations',
            '/admin/destinasi/tambah' => 'Add Destination',
            '/admin/pemesanan' => 'Bookings Management',
            '/admin/ulasan' => 'Review Moderation',
            '/admin/articles' => 'Article Management',
            '/admin/users' => 'User Management',
            '/admin/users/tambah' => 'Add User',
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
            ->assertSee('aria-label="Search bookings"', false)
            ->assertSee('aria-label="Filter bookings by status"', false)
            ->assertSee('aria-label="Apply booking filters"', false);

        $this->get('/admin/articles')
            ->assertOk()
            ->assertSee('aria-label="Search articles"', false)
            ->assertSee('aria-label="Filter articles by status"', false)
            ->assertSee('aria-label="Apply article filters"', false);

        $this->get('/admin/users')
            ->assertOk()
            ->assertSee('aria-label="Search users"', false)
            ->assertSee('aria-label="Filter users by role"', false)
            ->assertSee('aria-label="Apply user filters"', false);

        $this->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('for="reviewDestination"', false)
            ->assertSee('id="reviewDestination"', false)
            ->assertSeeTextInOrder(['Destination', 'All Destinations', 'No reviews yet.']);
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
            ->assertSee('aria-label="Deactivate ' . e($destination->name) . '"', false);
    }

    public function test_dashboard_shows_destination_ticket_booking_metrics(): void
    {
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

        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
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

        $this->assertDatabaseHas('destinations', ['name' => 'Test Hidden Beach']);
    }

    public function test_destination_empty_state_spans_all_table_columns(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.destinations.index', ['search' => 'no-matching-destination']))
            ->assertOk()
            ->assertSee('colspan="10"', false)
            ->assertSee('No destinations found.');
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

    public function test_admin_can_create_user(): void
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
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['username' => 'second-admin', 'role' => 'admin']);
    }

    public function test_user_form_only_offers_supported_roles_and_keeps_customer_role(): void
    {
        $customer = User::create([
            'name' => 'Existing Customer',
            'email' => 'existing-customer@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('value="customer" selected', false);

        $this->actingAs($this->admin)
            ->get(route('admin.users.edit', $customer))
            ->assertOk()
            ->assertSee('value="customer" selected', false)
            ->assertDontSee('value="editor"', false)
            ->assertDontSee('value="super_admin"', false);

        $this->put(route('admin.users.update', $customer), [
            'name' => $customer->name,
            'email' => $customer->email,
            'role' => User::ROLE_CUSTOMER,
            'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function test_admin_cannot_change_own_role_or_deactivate_self(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'role' => User::ROLE_CUSTOMER,
                'is_active' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Tidak bisa mengubah role atau menonaktifkan akun sendiri.');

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
            ->assertSee('payment is verified')
            ->assertDontSee('value="completed"', false);

        $this->post('/admin/pemesanan/'.$booking->id.'/status', [
            'status' => Booking::STATUS_COMPLETED,
        ])->assertRedirect()
            ->assertSessionHas('error', 'Pemesanan hanya dapat diselesaikan setelah pembayaran terverifikasi.');

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);

        $booking->update(['status' => Booking::STATUS_PAID]);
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
            'booking_code' => 'BS-ADMIN-CANCEL-PENDING',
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
            ->assertDownload('bookings-' . now()->format('Y-m-d') . '.csv');
        $content = ltrim($response->streamedContent(), "\xEF\xBB\xBF");

        $this->assertStringContainsString($matchingCancelled->booking_code, $content);
        $this->assertStringNotContainsString($matchingPaid->booking_code, $content);
        $this->assertStringNotContainsString($otherCancelled->booking_code, $content);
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
            ->assertSee('Refund issued manually via Midtrans')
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
            ->assertSee('Refunded');

        $this->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Refund Status:')
            ->assertSee('Issued');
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

        $review = Review::create([
            'booking_id' => $booking->id,
            'destination_id' => $destination->id,
            'rating' => 4,
            'comment' => 'A pleasant visit.',
            'status' => Review::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.reviews.index', ['destination_id' => $destination->id, 'status' => Review::STATUS_PENDING]))
            ->assertOk()
            ->assertSee('for="reviewDestination"', false)
            ->assertSee('value="'.$destination->id.'" selected', false)
            ->assertSee('adm-badge-pending">Pending</span>', false)
            ->assertSee('adm-btn-primary">Approve</button>', false)
            ->assertSee(route('admin.reviews.approve', $review), false)
            ->assertDontSee(route('admin.reviews.reject', $review), false);

        $this->post(route('admin.reviews.approve', $review))->assertRedirect();

        $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);

        $this->get(route('admin.reviews.index', ['status' => Review::STATUS_APPROVED]))
            ->assertOk()
            ->assertSee('adm-badge-approved">Approved</span>', false)
            ->assertSee('adm-btn-outline">Unpublish</button>', false)
            ->assertSee(route('admin.reviews.reject', $review), false)
            ->assertDontSee(route('admin.reviews.approve', $review), false);

        $this->post(route('admin.reviews.reject', $review))->assertRedirect();
        $this->assertSame(Review::STATUS_PENDING, $review->fresh()->status);
    }

    public function test_admin_cannot_delete_review(): void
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

        $this->actingAs($this->admin)
            ->delete('/admin/ulasan/'.$review->id)
            ->assertNotFound();

        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }
}
