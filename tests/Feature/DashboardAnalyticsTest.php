<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\RecordsReviewPayment;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;
    use RecordsReviewPayment;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function freezeAt(string $dateTime): void
    {
        $now = CarbonImmutable::parse($dateTime, 'UTC');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
    }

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
        int $ticketQuantity = 1,
        bool $verified = true,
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

        if ($verified && in_array($status, [Booking::STATUS_PAID, Booking::STATUS_COMPLETED], true)) {
            $this->recordReviewPayment($booking);
        }

        return $booking;
    }

    public function test_dashboard_handles_empty_analytics_gracefully(): void
    {
        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $response->assertViewHas('destinationRevenueRows', fn ($rows) => $rows->isEmpty());
        $dayCount = now('Asia/Makassar')->day;
        $response->assertViewHas('weeklyRevenue', array_fill(0, $dayCount, 0.0));
        $response->assertViewHas('weeklyVolume', array_fill(0, $dayCount, 0));
        $response->assertSee('Belum ada penjualan tiket terverifikasi pada periode ini.')
            ->assertDontSee('Rincian penjualan semua destinasi');
    }

    public function test_dashboard_counts_only_active_destinations(): void
    {
        $this->makeDestination('Active Destination');
        $this->makeDestination('Inactive Destination')->update(['is_active' => false]);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertSame(1, $response->viewData('stats')['active_destinations']);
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
        $this->makeBooking($d6, Booking::STATUS_PAID, 9999999, now(), verified: false);

        $discounted = $this->makeBooking($d1, Booking::STATUS_PAID, 20000, now());
        $discounted->update([
            'subtotal_amount' => 25000, 'discount_amount' => 5000,
            'destination_revenue_amount' => 22500, 'commission_amount' => -2500,
        ]);

        // Must be excluded
        $this->makeBooking($d6, Booking::STATUS_AWAITING_PAYMENT, 9999999, now());
        $this->makeBooking($d6, Booking::STATUS_CANCELLED, 9999999, now());

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $rows = $response->viewData('destinationRevenueRows');
        $this->assertSame(['Dest Alpha', 'Dest Beta', 'Dest Gamma', 'Dest Delta', 'Dest Epsilon', 'Dest Zeta'], $rows->pluck('dest_name')->all());
        $this->assertSame([625000, 500000, 400000, 300000, 200000, 100000], $rows->pluck('sales_gross')->map(fn ($amount) => (int) $amount)->all());
        $this->assertSame(620000, (int) $rows->first()->sales_paid);
        $this->assertSame(57500, (int) $rows->first()->commission);
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(5, $xpath->query('//table[@class="dash-revenue-ranking"]/tbody/tr')->length);
        $this->assertSame(6, $xpath->query('//details[contains(@class, "dash-revenue-breakdown")]//tbody/tr')->length);
        $csv = $this->get(route('admin.dashboard.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Dest Zeta",1,100000,100000,10000,90000,0', $csv);
    }

    public function test_monthly_velocity_and_month_over_month_revenue_delta(): void
    {
        $this->freezeAt('2026-12-20 12:00:00');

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

        $response->assertSee('type="month" name="month" lang="id"', false)
            ->assertSee('<span id="dashboardMonthLabel" class="dash-month-label" aria-hidden="true">Desember 2026</span>', false)
            ->assertSee('aria-label="Buka pemilih bulan"', false)
            ->assertSee('aria-label="Bulan"', false)
            ->assertSee('value="' . $monthStart->format('Y-m') . '"', false)
            ->assertSee('formaction="' . e(route('admin.dashboard.export')) . '"', false);

        $weeklyRevenue = $response->viewData('weeklyRevenue');
        $weeklyVolume = $response->viewData('weeklyVolume');
        $weeklyLabels = $response->viewData('weeklyLabels');

        $dayCount = now('Asia/Makassar')->day;
        $this->assertSame(array_replace(array_fill(0, $dayCount, 0.0), [2 => 300000.0, 9 => 200000.0]), $weeklyRevenue);
        $this->assertSame(array_replace(array_fill(0, $dayCount, 0), [2 => 1, 3 => 1, 9 => 1]), $weeklyVolume);
        $this->assertCount($dayCount, $weeklyLabels);
        $this->assertSame(now('Asia/Makassar')->locale('id')->translatedFormat('d M'), end($weeklyLabels));
        $this->assertSame(3, $response->viewData('stats')['total_bookings']);
        $this->assertSame(3, $response->viewData('stats')['paid_ticket_count']);
        $this->assertSame(50000.0, $response->viewData('stats')['website_net_income']);
        $this->assertSame(['Nusa Penida'], $response->viewData('destinationRevenueRows')->pluck('dest_name')->all());
        $response->assertSee('Komisi Bali Scenic')
            ->assertSee('Setelah potongan voucher')
            ->assertSee('Rp 50.000');

        $this->assertSame(250000.0, $response->viewData('revenuePrevMonth'));
        $this->assertSame(500000.0, $response->viewData('revenueThisMonth'));
        $response->assertSee('dibanding bulan lalu');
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
            ->assertDownload("ringkasan-dasbor-{$month}.csv")
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = ltrim($response->streamedContent(), "\xEF\xBB\xBF");
        $rows = array_map('str_getcsv', array_filter(explode("\n", trim($content))));

        $monthLabel = $monthStart->locale('id')->translatedFormat('F Y');
        $this->assertSame(['Bulan', 'Bagian', 'Item', 'Pemesanan', 'Pembayaran tiket (Rp)', 'Penjualan kotor (Rp)', 'Komisi Bali Scenic (Rp)', 'Bagian destinasi (Rp)', 'Potongan voucher (Rp)', 'Tiket'], $rows[0]);
        $this->assertContains([$monthLabel, 'Ringkasan', 'Pemesanan', '1', '', '', '', '', '', ''], $rows);
        $this->assertContains([$monthLabel, 'Ringkasan', 'Penjualan tiket terverifikasi', '', '123456', '123456', '12346', '111110', '0', '1'], $rows);
        $this->assertContains([$monthLabel, 'Destinasi', 'Current Month Destination', '1', '123456', '123456', '12346', '111110', '0', '1'], $rows);
        $this->assertContains([$monthLabel, 'Destinasi', 'Previous Month Destination', '0', '0', '0', '0', '0', '0', '0'], $rows);
        $this->assertContains([$monthLabel, 'Total destinasi', 'Total', '1', '123456', '123456', '12346', '111110', '0', '1'], $rows);
    }

    public function test_weekly_analytics_include_the_entire_historical_month(): void
    {
        $this->freezeAt('2026-12-20 12:00:00');

        $monthStart = now()->startOfMonth()->subMonthNoOverflow()->startOfMonth();
        $destination = $this->makeDestination('Historical Destination');

        $this->makeBooking($destination, Booking::STATUS_PAID, 100000, $monthStart->copy()->addDays(2));
        $this->makeBooking($destination, Booking::STATUS_COMPLETED, 200000, $monthStart->copy()->addDays(9));
        $this->makeBooking($destination, Booking::STATUS_PAID, 300000, $monthStart->copy()->addDays(28));
        $this->makeBooking($destination, Booking::STATUS_AWAITING_PAYMENT, 900000, $monthStart->copy()->addDays(28));

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard', ['month' => $monthStart->format('Y-m')]))
            ->assertOk();

        $this->assertSame(array_replace(array_fill(0, 30, 0.0), [2 => 100000.0, 9 => 200000.0, 28 => 300000.0]), $response->viewData('weeklyRevenue'));
        $this->assertSame(array_replace(array_fill(0, 30, 0), [2 => 1, 9 => 1, 28 => 2]), $response->viewData('weeklyVolume'));
        $labels = $response->viewData('weeklyLabels');
        $this->assertSame('30 Nov', $labels[array_key_last($labels)]);
    }

    public function test_current_month_weekly_analytics_exclude_future_created_bookings(): void
    {
        $this->freezeAt('2026-12-15 12:00:00');

        $monthStart = now()->startOfMonth();
        $destination = $this->makeDestination('Current Month Destination');

        $this->makeBooking($destination, Booking::STATUS_PAID, 100000, $monthStart->copy()->addDays(2));
        $this->makeBooking($destination, Booking::STATUS_COMPLETED, 200000, $monthStart->copy()->addDays(9));
        $this->makeBooking($destination, Booking::STATUS_AWAITING_PAYMENT, 900000, $monthStart->copy()->addDays(13));
        $this->makeBooking($destination, Booking::STATUS_PAID, 300000, $monthStart->copy()->addDays(14));
        $this->makeBooking($destination, Booking::STATUS_PAID, 400000, $monthStart->copy()->addDays(15));

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard', ['month' => $monthStart->format('Y-m')]))
            ->assertOk();

        $this->assertSame(array_replace(array_fill(0, 15, 0.0), [2 => 100000.0, 9 => 200000.0, 14 => 300000.0]), $response->viewData('weeklyRevenue'));
        $this->assertSame(array_replace(array_fill(0, 15, 0), [2 => 1, 9 => 1, 13 => 1, 14 => 1]), $response->viewData('weeklyVolume'));
        $labels = $response->viewData('weeklyLabels');
        $this->assertSame(15, count($labels));
        $this->assertStringEndsWith('15 Des', $labels[array_key_last($labels)]);
    }

    public function test_dashboard_filters_booking_analytics_and_export(): void
    {
        $this->freezeAt('2026-12-20 12:00:00');

        $monthStart = now()->startOfMonth();
        $month = $monthStart->format('Y-m');
        $selectedDestination = $this->makeDestination('Selected Destination');
        $otherDestination = $this->makeDestination('Other Destination');

        $this->makeBooking(
            $selectedDestination,
            Booking::STATUS_PAID,
            300000,
            $monthStart->copy()->addDays(2),
            2
        );
        $this->makeBooking(
            $selectedDestination,
            Booking::STATUS_AWAITING_PAYMENT,
            900000,
            $monthStart->copy()->addDays(3)
        );
        $this->makeBooking(
            $otherDestination,
            Booking::STATUS_PAID,
            500000,
            $monthStart->copy()->addDays(4)
        );
        $this->makeBooking(
            $selectedDestination,
            Booking::STATUS_PAID,
            100000,
            $monthStart->copy()->subMonthNoOverflow()->addDays(2)
        );
        $this->makeBooking(
            $otherDestination,
            Booking::STATUS_PAID,
            400000,
            $monthStart->copy()->subMonthNoOverflow()->addDays(2)
        );

        $filters = [
            'month' => $month,
            'destination_id' => $selectedDestination->id,
            'status' => Booking::STATUS_PAID,
        ];

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard', $filters))
            ->assertOk()
            ->assertSee('name="destination_id"', false)
            ->assertSee('name="status"', false)
            ->assertSee('value="' . $selectedDestination->id . '" selected', false)
            ->assertSee('value="' . Booking::STATUS_PAID . '" selected', false)
            ->assertSee('formaction="' . e(route('admin.dashboard.export')) . '"', false);

        $stats = $response->viewData('stats');
        $this->assertSame(1, $stats['total_bookings']);
        $this->assertSame(300000.0, $stats['total_revenue']);
        $this->assertSame(30000.0, $stats['website_net_income']);
        $this->assertSame(2, $stats['paid_ticket_count']);
        $this->assertSame(100000.0, $response->viewData('revenuePrevMonth'));
        $this->assertSame(['Selected Destination'], $response->viewData('destinationRevenueRows')->pluck('dest_name')->all());
        $this->assertCount(0, $response->viewData('recentBookings'));

        $pendingResponse = $this->get(route('admin.dashboard', [
            'month' => $month,
            'destination_id' => $selectedDestination->id,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
        ]))->assertOk();

        $this->assertSame(0, $pendingResponse->viewData('destinationSalesBreakdown')->sole()->ticket_count);
        $this->assertSame(1, $pendingResponse->viewData('stats')['total_bookings']);
        $this->assertSame(1, array_sum($pendingResponse->viewData('weeklyVolume')));
        $this->assertSame(0.0, array_sum($pendingResponse->viewData('weeklyRevenue')));

        $export = $this->get(route('admin.dashboard.export', $filters))
            ->assertOk()
            ->assertDownload("ringkasan-dasbor-{$month}.csv");
        $content = ltrim($export->streamedContent(), "\xEF\xBB\xBF");

        $this->assertStringContainsString('Selected Destination', $content);
        $this->assertStringNotContainsString('Other Destination', $content);
        $this->assertStringNotContainsString('900000', $content);
    }

    public function test_recent_bookings_match_the_operational_list_across_revenue_filters(): void
    {
        $this->freezeAt('2026-12-20 12:00:00');
        $destination = $this->makeDestination('Recent destination');
        $recent = $this->makeBooking($destination, Booking::STATUS_AWAITING_PAYMENT, 100000, now()->subDay());
        $older = $this->makeBooking($destination, Booking::STATUS_PAID, 100000, now()->subDays(8));

        $this->actingAs($this->adminUser())->get(route('admin.dashboard', ['month' => '2026-11', 'status' => Booking::STATUS_PAID]))
            ->assertViewHas('recentBookingCount', 1)
            ->assertViewHas('recentBookings', fn ($bookings) => $bookings->pluck('id')->all() === [$recent->id]);
        $this->get(route('admin.bookings.index', ['recent' => 1]))
            ->assertSee($recent->booking_code)
            ->assertDontSee($older->booking_code);
    }

    public function test_dashboard_rejects_invalid_destination_and_status_filters(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard', ['destination_id' => 999]))
            ->assertRedirect()
            ->assertSessionHasErrors('destination_id');

        $this->get(route('admin.dashboard', ['status' => 'unknown']))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
    }

    public function test_dashboard_rejects_invalid_month_filter(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard', ['month' => '2026-13']))
            ->assertStatus(422);
    }
}
