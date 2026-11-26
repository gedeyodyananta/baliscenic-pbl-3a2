<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::create([
            'name' => 'Admin User',
            'username' => 'admin_dash',
            'email' => 'admin.dash@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function makeDestination(string $name): Destination
    {
        return Destination::create([
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name) . '-' . uniqid(),
            'ticket_price' => 50000,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    private function makeBooking(?Destination $destination, string $status, float $totalAmount, \DateTimeInterface $createdAt): Booking
    {
        $user = User::firstOrCreate(
            ['username' => 'cust_dash'],
            [
                'name' => 'Customer Dash',
                'email' => 'cust.dash@example.com',
                'password' => bcrypt('password123'),
                'role' => 'customer',
                'is_active' => true,
            ]
        );

        $booking = Booking::create([
            'booking_code' => 'BS-' . strtoupper(uniqid()),
            'user_id' => $user->id,
            'destination_id' => $destination?->id,
            'customer_name' => 'Test Guest',
            'phone' => '081234567890',
            'email' => 'guest@example.com',
            'visit_date' => now()->addDays(5)->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $totalAmount,
            'status' => $status,
        ]);

        $booking->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->saveQuietly();

        return $booking;
    }

    public function test_dashboard_handles_empty_analytics_gracefully(): void
    {
        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $response->assertViewHas('destLabels', []);
        $response->assertViewHas('destRevenue', []);
        $response->assertViewHas('weeklyRevenue', [0.0, 0.0, 0.0, 0.0]);
        $response->assertViewHas('weeklyVolume', [0, 0, 0, 0]);
        $response->assertSee('Paid &amp; completed bookings', false);
    }

    public function test_destination_revenue_filters_paid_completed_ranks_top_five_and_excludes_pending_cancelled(): void
    {
        $d1 = $this->makeDestination('Dest Alpha');
        $d2 = $this->makeDestination('Dest Beta');
        $d3 = $this->makeDestination('Dest Gamma');
        $d4 = $this->makeDestination('Dest Delta');
        $d5 = $this->makeDestination('Dest Epsilon');
        $d6 = $this->makeDestination('Dest Zeta');

        $this->makeBooking($d1, Booking::STATUS_PAID, 600000, now());
        $this->makeBooking($d2, Booking::STATUS_COMPLETED, 500000, now());
        $this->makeBooking($d3, Booking::STATUS_PAID, 400000, now());
        $this->makeBooking($d4, Booking::STATUS_COMPLETED, 300000, now());
        $this->makeBooking($d5, Booking::STATUS_PAID, 200000, now());
        $this->makeBooking($d6, Booking::STATUS_PAID, 100000, now());

        // Must be excluded
        $this->makeBooking($d6, Booking::STATUS_AWAITING_PAYMENT, 9999999, now());
        $this->makeBooking($d6, Booking::STATUS_CANCELLED, 9999999, now());

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $response->assertViewHas('destLabels', [
            'Dest Alpha',
            'Dest Beta',
            'Dest Gamma',
            'Dest Delta',
            'Dest Epsilon',
        ]);
        $response->assertViewHas('destRevenue', [
            600000.0,
            500000.0,
            400000.0,
            300000.0,
            200000.0,
        ]);
    }

    public function test_four_week_velocity_and_month_over_month_revenue_delta(): void
    {
        $dest = $this->makeDestination('Nusa Penida');

        // Current week (index 3)
        $this->makeBooking($dest, Booking::STATUS_PAID, 300000, now()->startOfWeek()->addHours(2));
        // Previous week (index 2)
        $this->makeBooking($dest, Booking::STATUS_COMPLETED, 200000, now()->startOfWeek()->subWeek()->addHours(2));
        // Pending booking in current week must be excluded
        $this->makeBooking($dest, Booking::STATUS_AWAITING_PAYMENT, 900000, now()->startOfWeek()->addHours(3));

        // Previous month booking for MoM delta
        $prevMonthDate = now()->subMonthNoOverflow()->startOfMonth()->addDays(2);
        $this->makeBooking($dest, Booking::STATUS_PAID, 250000, $prevMonthDate);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $weeklyRevenue = $response->viewData('weeklyRevenue');
        $weeklyVolume = $response->viewData('weeklyVolume');

        $this->assertCount(4, $weeklyRevenue);
        $this->assertCount(4, $weeklyVolume);
        $this->assertSame(300000.0, $weeklyRevenue[3]);
        $this->assertSame(1, $weeklyVolume[3]);
        $this->assertSame(200000.0, $weeklyRevenue[2]);
        $this->assertSame(1, $weeklyVolume[2]);

        $this->assertSame(250000.0, $response->viewData('revenuePrevMonth'));
        $this->assertGreaterThan(0, $response->viewData('revenueThisMonth'));
        $response->assertSee('vs last month');
    }
}
