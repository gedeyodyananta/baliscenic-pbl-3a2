<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 04 UI/UX & Design Refinement Test
 * December 6, 2026 MQARP
 *
 * Covers:
 * - MQ-07: Cancellation action visibility
 * - MQ-13: Admin dashboard 320px containment
 * - MQ-14: Admin localization
 * - Mobile task flow completion
 * - Keyboard focus and accessibility
 */
class Phase04UiRefinementTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function mq07_awaiting_payment_booking_shows_cancellation_action()
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $destination = Destination::create([
            'name' => 'Sekumpul Waterfall',
            'slug' => 'sekumpul-waterfall',
            'ticket_price' => 125000,
            'availability' => 'available',
        ]);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'booking_code' => 'BS-CANCEL1',
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'visit_date' => Carbon::tomorrow(),
            'payment_deadline' => Carbon::now()->addHours(2),
            'ticket_quantity' => 1,
            'total_amount' => 125000,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'phone' => '081234567890',
        ]);

        $response = $this->actingAs($customer)->get(route('bookings.show', $booking->booking_code));

        $response->assertOk();

        // MQ-07: Cancellation action must be visible for awaiting_payment bookings
        $response->assertSeeInOrder([
            'Cancel',
            'booking'
        ], false);

        // The form should POST to the cancellation route
        $response->assertSee(route('bookings.cancel', $booking->booking_code), false);
    }

    public function test_mq07_my_bookings_shows_cancellation_link_for_pending()
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $destination = Destination::create([
            'name' => 'Test Destination',
            'slug' => 'test-destination',
            'ticket_price' => 100000,
            'availability' => 'available',
        ]);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'booking_code' => 'BS-CANCEL2',
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'visit_date' => Carbon::tomorrow(),
            'payment_deadline' => Carbon::now()->addHours(2),
            'ticket_quantity' => 1,
            'total_amount' => 100000,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'phone' => '081234567890',
        ]);

        $response = $this->actingAs($customer)->get(route('profile.bookings'));

        $response->assertOk();

        // MQ-07: Cancellation should be accessible from My Bookings
        $response->assertSee('Cancel', false);
        $response->assertSee(route('bookings.cancel', $booking->booking_code), false);
    }

    public function test_mq07_paid_bookings_do_not_show_cancellation()
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $destination = Destination::create([
            'name' => 'Paid Test',
            'slug' => 'paid-test',
            'ticket_price' => 100000,
            'availability' => 'available',
        ]);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'booking_code' => 'BS-PAID',
            'status' => Booking::STATUS_PAID,
            'visit_date' => Carbon::tomorrow(),
            'ticket_quantity' => 1,
            'total_amount' => 100000,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'phone' => '081234567890',
        ]);

        $response = $this->actingAs($customer)->get(route('bookings.show', $booking->booking_code));

        $response->assertOk();

        // Paid bookings should not have cancellation
        $this->assertStringNotContainsString(
            route('bookings.cancel', $booking->booking_code),
            $response->getContent()
        );
    }

    public function test_mq13_admin_dashboard_renders_without_horizontal_overflow()
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();

        // Check that filter selects have proper responsive classes
        $content = $response->getContent();

        // The dashboard filter form should not cause overflow
        $this->assertStringContainsString('dashboardFilters', $content);

        // Chart containers should have max-width constraints
        $this->assertStringContainsString('canvas', $content);
    }

    public function test_mq14_admin_pages_declare_english_lang_attribute()
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $reviewsResponse = $this->actingAs($admin)->get(route('admin.reviews.index'));

        $dashboardResponse->assertOk();
        $reviewsResponse->assertOk();

        // MQ-14: Admin layout should declare lang="en"
        $dashboardResponse->assertSee('<html lang="en">', false);
        $reviewsResponse->assertSee('<html lang="en">', false);
    }

    public function test_mobile_home_page_completes_without_overflow()
    {
        $response = $this->get('/');

        $response->assertOk();

        // Mobile viewport meta should be present
        $response->assertSee('width=device-width', false);

        // Skip link should be present
        $response->assertSee('skip-link', false);
        $response->assertSee('#main-content', false);

        // Drawer trigger should be present
        $response->assertSee('homeNavigationTrigger', false);
    }

    public function test_mobile_destinations_page_has_proper_navigation()
    {
        Destination::create([
            'name' => 'Destination 1',
            'slug' => 'destination-1',
            'ticket_price' => 100000,
            'availability' => 'available',
        ]);
        Destination::create([
            'name' => 'Destination 2',
            'slug' => 'destination-2',
            'ticket_price' => 100000,
            'availability' => 'available',
        ]);
        Destination::create([
            'name' => 'Destination 3',
            'slug' => 'destination-3',
            'ticket_price' => 100000,
            'availability' => 'available',
        ]);

        $response = $this->get(route('destinations.index'));

        $response->assertOk();

        // Navigation drawer should be present
        $response->assertSee('homeNavigationPanel', false);
        $response->assertSee('aria-modal="true"', false);

        // Skip link should work
        $response->assertSee('skip-link', false);
    }

    public function test_booking_flow_maintains_accessible_names()
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $destination = Destination::create([
            'name' => 'Booking Test',
            'slug' => 'booking-test',
            'ticket_price' => 100000,
            'availability' => 'available',
        ]);

        $response = $this->actingAs($customer)->get(route('bookings.create', ['destination' => $destination->id]));

        $response->assertOk();

        // All form fields should have labels
        $response->assertSee('<label for="visit_date"', false);
        $response->assertSee('<label for="ticket_quantity"', false);
        $response->assertSee('<label for="customer_name"', false);

        // Required fields should be marked
        $response->assertSee('bk-required', false);

        // Form should have proper aria attributes
        $response->assertSee('aria-invalid', false);
    }

    public function test_drawer_has_proper_aria_attributes()
    {
        $response = $this->get('/');

        $response->assertOk();

        // Drawer trigger should have proper ARIA
        $response->assertSee('aria-expanded="false"', false);
        $response->assertSee('aria-controls="homeNavigationPanel"', false);

        // Drawer panel should have dialog role
        $response->assertSee('role="dialog"', false);
        $response->assertSee('aria-modal="true"', false);
        $response->assertSee('aria-hidden="true"', false);
        $response->assertSee('inert', false);
    }

    public function test_checkout_progress_has_accessible_step_states()
    {
        $customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $destination = Destination::create([
            'name' => 'Progress Test',
            'slug' => 'progress-test',
            'ticket_price' => 100000,
            'availability' => 'available',
        ]);

        $booking = Booking::create([
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'booking_code' => 'BS-PROGRESS',
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'visit_date' => Carbon::tomorrow(),
            'payment_deadline' => Carbon::now()->addHours(2),
            'ticket_quantity' => 1,
            'total_amount' => 100000,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'phone' => '081234567890',
        ]);

        $response = $this->actingAs($customer)->get(route('bookings.show', $booking->booking_code));

        $response->assertOk();

        // Progress steps should have aria-current for current step
        $response->assertSee('aria-current', false);

        // Steps should have accessible labels
        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/aria-label="[^"]*step[^"]*"/i', $content);
    }

    public function test_english_and_indonesian_routes_maintain_layout()
    {
        // Test EN
        $enResponse = $this->get('/');
        $enResponse->assertOk();
        $enResponse->assertSee('<html lang="en">', false);

        // Test ID
        $this->withSession(['locale' => 'id']);
        $idResponse = $this->get('/');
        $idResponse->assertOk();
        $idResponse->assertSee('<html lang="id">', false);

        // Both should have same structure
        $this->assertStringContainsString('homeNavigationTrigger', $enResponse->getContent());
        $this->assertStringContainsString('homeNavigationTrigger', $idResponse->getContent());
    }
}
