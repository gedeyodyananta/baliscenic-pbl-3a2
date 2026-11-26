<?php

namespace Tests\Feature;

use App\Models\DayTour;
use App\Models\Tour;
use App\Models\User;
use App\Support\Destinations;
use App\Support\FormOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Module-wise QA test suite for pre-deployment verification.
 */
class ModuleQaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // ─── Module 1: Home & Core Pages ───────────────────────────────────────

    public function test_module_home_page_loads_with_branding(): void
    {
        $this->get('/')->assertOk()->assertSee('Bali SCENIC');
    }

    public function test_module_core_static_pages_load(): void
    {
        foreach (['/about', '/contact', '/plan', '/journeys', '/privacy-policy', '/terms-and-conditions'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    // ─── Module 2: Journeys & Multi-Day Tours ────────────────────────────────

    public function test_module_journeys_listing_loads(): void
    {
        $this->get('/journeys')->assertOk();
    }

    public function test_module_all_published_tour_detail_pages_load(): void
    {
        $tours = Tour::published()->get();
        $this->assertGreaterThan(0, $tours->count());

        foreach ($tours as $tour) {
            $this->get('/tours/' . $tour->slug)->assertOk()->assertSee($tour->title);
        }
    }

    public function test_module_tour_enquiry_submission(): void
    {
        $tour = Tour::published()->first();
        $this->assertNotNull($tour);

        $this->post('/enquire', [
            'tour_id' => $tour->id,
            'customer_name' => 'QA Tester',
            'customer_email' => 'qa@example.com',
            'customer_phone' => '+94111222333',
            'travel_date' => now()->addDays(21)->format('Y-m-d'),
            'guests_count' => 2,
            'special_requirements' => 'Module QA test enquiry.',
        ])->assertRedirect()->assertSessionHas('success');
    }

    public function test_module_draft_tour_returns_404(): void
    {
        $tour = Tour::query()->first();
        $tour->update(['status' => 'draft']);

        $this->get('/tours/' . $tour->slug)->assertNotFound();
    }

    // ─── Module 3: Day Tours ─────────────────────────────────────────────────

    public function test_module_day_tours_listing_loads(): void
    {
        $this->get('/day-tours')->assertOk()->assertSee('Sigiriya Day Tour');
    }

    public function test_module_all_published_day_tour_pages_load(): void
    {
        $dayTours = DayTour::query()->where('status', 'published')->get();
        $this->assertGreaterThan(0, $dayTours->count());

        foreach ($dayTours as $dayTour) {
            $this->get('/day-tours/' . $dayTour->slug)->assertOk();
        }
    }

    public function test_module_day_tour_booking_submission(): void
    {
        $dayTour = DayTour::first();
        $this->assertNotNull($dayTour);

        $this->post('/book-day-tour', [
            'day_tour_id' => $dayTour->id,
            'customer_name' => 'Day Tour QA',
            'customer_email' => 'daytour@example.com',
            'customer_phone' => '+94777888999',
            'travel_date' => now()->addDays(14)->format('Y-m-d'),
            'guests_count' => 3,
            'special_requirements' => 'Module QA day tour booking.',
        ])->assertRedirect()->assertSessionHas('success');
    }

    // ─── Module 4: Destinations ──────────────────────────────────────────────

    public function test_module_destinations_index_loads(): void
    {
        $this->get('/destinations')->assertOk();
    }

    public function test_module_all_destination_detail_pages_load(): void
    {
        foreach (array_keys(Destinations::places()) as $slug) {
            $this->get('/destinations/' . $slug)->assertOk();
        }
    }

    public function test_module_new_beach_destination_images_render(): void
    {
        $checks = [
            '/destinations/bentota' => 'images/homepage/bentota/golden-shore-palms.png',
            '/destinations/mirissa' => 'images/homepage/mirissa/secret-beach-aerial.png',
            '/destinations/tangalle' => 'images/homepage/tangalle/palm-coast-aerial.png',
        ];

        foreach ($checks as $path => $img) {
            $this->get($path)->assertOk()->assertSee($img, false);
        }
    }

    // ─── Module 5: Experiences ───────────────────────────────────────────────

    public function test_module_experiences_index_loads(): void
    {
        $this->get('/experiences')->assertOk();
    }

    public function test_module_all_experience_detail_pages_load(): void
    {
        foreach (array_keys(config('experiences.items', [])) as $slug) {
            $this->get('/experiences/' . $slug)->assertOk();
        }
    }

    // ─── Module 6: Blog ──────────────────────────────────────────────────────

    public function test_module_blog_index_loads(): void
    {
        $this->get('/blog')->assertOk();
    }

    // ─── Module 7: Forms & Validation ────────────────────────────────────────

    public function test_module_contact_form_valid_submission(): void
    {
        $this->post(route('contact.submit'), [
            'journey_type' => 'general',
            'name' => 'QA Contact',
            'email' => 'contact-qa@example.com',
            'phone' => '+94123456789',
            'country' => 'United Kingdom',
            'preferences' => 'Module QA contact test.',
            'guests' => 2,
        ])->assertRedirect(route('contact'))->assertSessionHas('success');
    }

    public function test_module_contact_form_rejects_invalid_country(): void
    {
        $this->post(route('contact.submit'), [
            'journey_type' => 'general',
            'name' => 'QA',
            'email' => 'qa@example.com',
            'phone' => '+94123456789',
            'country' => 'NotARealCountry',
            'preferences' => 'Test',
            'guests' => 2,
        ])->assertSessionHasErrors('country');
    }

    public function test_module_plan_form_valid_submission(): void
    {
        $this->post('/plan', [
            'journey_type' => 'multi_day',
            'travel_date' => now()->addDays(30)->format('Y-m-d'),
            'first_name' => 'Plan',
            'last_name' => 'QA',
            'email' => 'plan-qa@example.com',
            'phone' => '+94123456789',
            'country' => 'Germany',
            'adults' => 2,
            'children' => 1,
            'infants' => 0,
        ])->assertRedirect('/plan')->assertSessionHas('success');
    }

    public function test_module_plan_form_accepts_high_traveller_counts(): void
    {
        $this->post('/plan', [
            'journey_type' => 'multi_day',
            'travel_date' => now()->addDays(45)->format('Y-m-d'),
            'first_name' => 'Large',
            'last_name' => 'Group',
            'email' => 'large@example.com',
            'phone' => '+94123456789',
            'country' => 'Australia',
            'adults' => 99,
            'children' => 50,
            'infants' => 10,
        ])->assertRedirect('/plan')->assertSessionHas('success');
    }

    public function test_module_newsletter_subscription(): void
    {
        $this->post('/newsletter-subscribe', [
            'email' => 'newsletter-qa@example.com',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'newsletter-qa@example.com']);
    }

    public function test_module_form_options_have_required_keys(): void
    {
        foreach (['journey_types', 'countries', 'budget_ranges', 'interests'] as $key) {
            $this->assertNotEmpty(FormOptions::get($key), "Form option key missing: {$key}");
        }
    }

    // ─── Module 8: SEO & Performance ─────────────────────────────────────────

    public function test_module_seo_meta_tags_on_public_pages(): void
    {
        foreach (['/', '/about', '/contact', '/journeys', '/destinations', '/experiences'] as $path) {
            $response = $this->get($path);
            $response->assertOk();
            $response->assertSee('viewport', false);
            $response->assertSee('meta name="description"', false);
            $response->assertSee('rel="canonical"', false);
            $response->assertSee('og:title', false);
            $response->assertSee('twitter:card', false);
        }
    }

    public function test_module_json_ld_structured_data(): void
    {
        $this->get('/')->assertSee('application/ld+json', false)->assertSee('TravelAgency', false);

        $tour = Tour::published()->first();
        $this->get('/tours/' . $tour->slug)
            ->assertSee('TouristTrip', false)
            ->assertSee('BreadcrumbList', false);
    }

    public function test_module_sitemap_and_robots(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/privacy-policy', false)
            ->assertSee('/terms-and-conditions', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('User-agent: *')
            ->assertSee('Disallow: /admin')
            ->assertSee('Sitemap:');
    }

    public function test_module_home_performance_hints(): void
    {
        $response = $this->get('/');
        $response->assertSee('rel="preload" as="image"', false);
        $response->assertSee('fetchpriority="high"', false);
        $response->assertSee(' defer', false);
        $response->assertSee('skip-link', false);
    }

    // ─── Module 9: Images & Media ────────────────────────────────────────────

    public function test_module_config_image_paths_exist_on_disk(): void
    {
        $paths = [];
        foreach (['home', 'destinations', 'experiences', 'journeys', 'tour_media', 'day_tours'] as $name) {
            $this->walkForImages(config($name, []), $paths);
        }

        $missing = array_filter($paths, fn ($p) => ! File::exists(public_path($p)));

        $this->assertEmpty(
            $missing,
            'Missing images: ' . implode(', ', array_slice($missing, 0, 5))
        );
    }

    public function test_module_category_photo_folders_exist(): void
    {
        foreach (['honeymoon', 'adventure', 'wellness', 'luxury', 'maldives', 'bentota', 'mirissa', 'tangalle'] as $folder) {
            $this->assertTrue(
                File::isDirectory(public_path("images/homepage/{$folder}")),
                "Missing folder: images/homepage/{$folder}"
            );
        }
    }

    // ─── Module 10: Admin Authentication ─────────────────────────────────────

    public function test_module_admin_login_page(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Bali SCENIC Admin')
            ->assertSee('noindex', false)
            ->assertDontSee('toggle-password', false);
    }

    public function test_module_admin_login_with_valid_credentials(): void
    {
        $user = User::where('email', 'admin@baliscenic.com')->first();

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => config('services.admin_default_password'),
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_module_admin_routes_require_authentication(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/tours')->assertRedirect('/admin/login');
        $this->get('/admin/gallery')->assertRedirect('/admin/login');
        $this->get('/admin/form-options')->assertRedirect('/admin/login');
    }

    // ─── Module 11: Admin Panel Modules ──────────────────────────────────────

    public function test_module_admin_core_pages_load(): void
    {
        $user = User::where('email', 'admin@baliscenic.com')->first();
        $this->actingAs($user);

        foreach ([
            '/admin/dashboard',
            '/admin/tours',
            '/admin/day-tours',
            '/admin/bookings',
            '/admin/inquiries',
            '/admin/destinations',
            '/admin/gallery',
            '/admin/reviews',
            '/admin/blogs',
            '/admin/pages',
            '/admin/settings',
            '/admin/form-options',
            '/admin/users',
        ] as $path) {
            $this->get($path)->assertOk("Failed: {$path}");
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $paths
     */
    private function walkForImages(array $data, array &$paths): void
    {
        foreach ($data as $value) {
            if (is_string($value) && str_starts_with($value, 'images/')) {
                $paths[] = $value;
            } elseif (is_array($value)) {
                $this->walkForImages($value, $paths);
            }
        }
    }
}
