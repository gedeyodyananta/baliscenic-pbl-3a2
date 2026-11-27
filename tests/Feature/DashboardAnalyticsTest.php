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

    private function makeBooking(
        ?Destination $destination,
        string $status,
        float $totalAmount,
        \DateTimeInterface $createdAt,
        int $ticketQuantity = 1
    ): Booking {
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
            'ticket_quantity' => $ticketQuantity,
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
        $weekCount = (int) ceil(now()->day / 7);
        $response->assertViewHas('weeklyRevenue', array_fill(0, $weekCount, 0.0));
        $response->assertViewHas('weeklyVolume', array_fill(0, $weekCount, 0));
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
        $response->assertViewHas('destAdminEarnings', [
            60000.0,
            50000.0,
            40000.0,
            30000.0,
            20000.0,
        ]);
        $response->assertSee('Revenue &amp; Admin Earnings by Destination', false)
            ->assertSee('Admin earnings (10%)', false);
    }

    public function test_monthly_velocity_and_month_over_month_revenue_delta(): void
    {
        $dest = $this->makeDestination('Nusa Penida');
        $monthStart = now()->startOfMonth();

        $this->makeBooking($dest, Booking::STATUS_PAID, 300000, $monthStart->copy()->addDays(2), 2);
        $this->makeBooking($dest, Booking::STATUS_COMPLETED, 200000, $monthStart->copy()->addDays(9));
        $this->makeBooking($dest, Booking::STATUS_AWAITING_PAYMENT, 900000, $monthStart->copy()->addDays(3), 2);

        $prevMonthDate = $monthStart->copy()->subMonthNoOverflow()->addDays(2);
        $this->makeBooking($dest, Booking::STATUS_PAID, 250000, $prevMonthDate);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard', ['month' => $monthStart->format('Y-m')]))
            ->assertOk();

        $response->assertSee('type="month"', false)
            ->assertSee('aria-label="Open month picker"', false)
            ->assertSee('aria-label="Month"', false)
            ->assertSee('value="' . $monthStart->format('Y-m') . '"', false)
            ->assertSee(route('admin.dashboard.export', ['month' => $monthStart->format('Y-m')]), false);

        $weeklyRevenue = $response->viewData('weeklyRevenue');
        $weeklyVolume = $response->viewData('weeklyVolume');
        $weeklyLabels = $response->viewData('weeklyLabels');

        $weekCount = (int) ceil(now()->day / 7);
        $this->assertCount($weekCount, $weeklyRevenue);
        $this->assertCount($weekCount, $weeklyVolume);
        $this->assertCount($weekCount, $weeklyLabels);
        $this->assertStringEndsWith(now()->format('d M'), end($weeklyLabels));
        $this->assertSame(300000.0, $weeklyRevenue[0]);
        $this->assertSame(1, $weeklyVolume[0]);
        $this->assertSame(200000.0, $weeklyRevenue[1]);
        $this->assertSame(1, $weeklyVolume[1]);
        $this->assertSame(3, $response->viewData('stats')['total_bookings']);
        $this->assertSame(3, $response->viewData('stats')['paid_ticket_count']);
        $this->assertSame(50000.0, $response->viewData('stats')['admin_earnings']);
        $this->assertSame(['Nusa Penida'], $response->viewData('destLabels'));
        $response->assertSee('Admin Earnings (10%)')
            ->assertSee('Rp 50.000');

        $this->assertSame(250000.0, $response->viewData('revenuePrevMonth'));
        $this->assertSame(500000.0, $response->viewData('revenueThisMonth'));
        $response->assertSee('vs last month');
    }

    public function test_dashboard_summary_export_downloads_csv_for_selected_month(): void
    {
        $monthStart = now()->startOfMonth();
        $month = $monthStart->format('Y-m');
        $currentDestination = $this->makeDestination('Current Month Destination');
        $previousDestination = $this->makeDestination('Previous Month Destination');

        $this->makeBooking($currentDestination, Booking::STATUS_PAID, 123456, $monthStart->copy()->addDays(2));
        $this->makeBooking(
            $previousDestination,
            Booking::STATUS_PAID,
            456789,
            $monthStart->copy()->subMonthNoOverflow()->addDays(2)
        );

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard.export', ['month' => $month]));

        $response->assertOk()
            ->assertDownload("dashboard-summary-{$month}.csv")
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = ltrim($response->streamedContent(), "\xEF\xBB\xBF");
        $rows = array_map('str_getcsv', array_filter(explode("\n", trim($content))));

        $this->assertSame(['Month', 'Section', 'Item', 'Bookings', 'Revenue (IDR)'], $rows[0]);
        $this->assertContains([$monthStart->format('F Y'), 'Summary', 'Bookings', '1', ''], $rows);
        $this->assertContains([$monthStart->format('F Y'), 'Summary', 'Revenue', '', '123456'], $rows);
        $this->assertContains(
            [$monthStart->format('F Y'), 'Summary', 'Admin earnings (10%)', '', '12345.6'],
            $rows
        );
        $this->assertContains(
            [$monthStart->format('F Y'), 'Destination', 'Current Month Destination', '', '123456'],
            $rows
        );
        $this->assertStringNotContainsString('Previous Month Destination', $content);
    }

    public function test_dashboard_rejects_invalid_month_filter(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard', ['month' => '2026-13']))
            ->assertStatus(422);
    }
}
