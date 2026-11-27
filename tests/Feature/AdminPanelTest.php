<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Booking;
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
            '/admin/dashboard',
            '/admin/destinasi',
            '/admin/destinasi/tambah',
            '/admin/pemesanan',
            '/admin/ulasan',
            '/admin/users',
            '/admin/users/tambah',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }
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
            ->get('/admin/pemesanan/'.$booking->id)->assertOk();

        $this->post('/admin/pemesanan/'.$booking->id.'/status', [
            'status' => Booking::STATUS_COMPLETED,
        ])->assertRedirect();

        $this->assertSame(Booking::STATUS_COMPLETED, $booking->fresh()->status);
    }

    public function test_admin_can_approve_review(): void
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
            ->post('/admin/ulasan/'.$review->id.'/approve')
            ->assertRedirect();

        $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);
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
