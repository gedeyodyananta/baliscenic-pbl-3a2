<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\DayTour;
use App\Models\Booking;
use App\Models\User;
use App\Models\Blog;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_loads_successfully()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Bali SCENIC');
    }

    public function test_multi_day_tour_page_loads_successfully()
    {
        $tour = Tour::first();
        $response = $this->get('/tours/' . $tour->slug);
        $response->assertStatus(200);
        $response->assertSee($tour->title);
    }

    public function test_day_tours_listing_loads_successfully()
    {
        $response = $this->get('/day-tours');
        $response->assertStatus(200);
        $response->assertSee('Sigiriya Day Tour');
    }

    public function test_client_can_submit_multi_day_tour_enquiry()
    {
        $tour = Tour::first();

        $response = $this->post('/enquire', [
            'tour_id' => $tour->id,
            'customer_name' => 'Test Client',
            'customer_email' => 'client@example.com',
            'customer_phone' => '+123456789',
            'travel_date' => '2026-10-15',
            'guests_count' => 3,
            'special_requirements' => 'Need vegetarian meals and a German speaking guide.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'booking_type' => 'enquiry',
            'tour_id' => $tour->id,
            'customer_name' => 'Test Client',
        ]);
    }

    public function test_client_can_book_day_tour()
    {
        $dayTour = DayTour::first();

        $response = $this->post('/book-day-tour', [
            'day_tour_id' => $dayTour->id,
            'customer_name' => 'Day Tour Traveler',
            'customer_email' => 'traveler@example.com',
            'customer_phone' => '+987654321',
            'travel_date' => '2026-11-20',
            'guests_count' => 2,
            'special_requirements' => 'Pick up from Grand Kandyan Hotel.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_admin_login_page_loads()
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('Admin Sign In');
        $response->assertSee('Bali SCENIC');
    }

    public function test_admin_can_login_with_credentials()
    {
        $user = User::where('email', 'admin@baliscenic.com')->first();

        $response = $this->post('/admin/login', [
            'email' => $user->email,
            'password' => config('services.admin_default_password'),
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_dashboard_requires_auth()
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect('/admin/login');
    }

    public function test_public_informations_page_and_admin_crud()
    {
        $this->get('/informations')->assertOk()->assertSee('Berita & Informasi Wisata');

        $admin = User::where('email', 'admin@baliscenic.com')->first();

        $this->actingAs($admin)
            ->post(route('admin.blogs.store'), [
                'title' => 'Informasi Wisata QA',
                'excerpt' => 'Ringkasan informasi wisata untuk pengujian.',
                'content' => 'Isi lengkap informasi wisata.',
                'category' => 'Tips Wisata',
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.blogs.index'));

        $this->assertDatabaseHas('blogs', [
            'title' => 'Informasi Wisata QA',
            'status' => 'published',
        ]);

        $blog = Blog::where('title', 'Informasi Wisata QA')->first();
        $this->get('/informations/' . $blog->slug)
            ->assertOk()
            ->assertSee('Informasi Wisata QA');
    }

    public function test_admin_can_approve_review_with_post()
    {
        $admin = User::where('email', 'admin@baliscenic.com')->first();
        $review = Review::create([
            'customer_name' => 'Review QA',
            'customer_country' => 'Indonesia',
            'rating' => 5,
            'content' => 'Ulasan untuk pengujian approval admin.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.reviews.approve', $review))
            ->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'status' => 'approved',
        ]);
    }
}
