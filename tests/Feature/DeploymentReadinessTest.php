<?php

namespace Tests\Feature;

use App\Models\DayTour;
use App\Models\Tour;
use App\Models\User;
use App\Support\Destinations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_all_published_tour_pages_load(): void
    {
        foreach (Tour::published()->get() as $tour) {
            $this->get('/tours/' . $tour->slug)->assertStatus(200);
        }
    }

    public function test_all_day_tour_pages_load(): void
    {
        foreach (DayTour::query()->where('status', 'published')->get() as $dayTour) {
            $this->get('/day-tours/' . $dayTour->slug)->assertStatus(200);
        }
    }

    public function test_all_destination_detail_pages_load(): void
    {
        foreach (array_keys(Destinations::places()) as $slug) {
            $this->get('/destinations/' . $slug)->assertStatus(200);
        }
    }

    public function test_all_experience_detail_pages_load(): void
    {
        $items = config('experiences.items', []);

        foreach (array_keys($items) as $slug) {
            $this->get('/experiences/' . $slug)->assertStatus(200);
        }
    }

    public function test_category_images_referenced_in_config_exist(): void
    {
        $paths = $this->collectImagePathsFromConfig();
        $missing = [];

        foreach ($paths as $path) {
            if (! File::exists(public_path($path))) {
                $missing[] = $path;
            }
        }

        $this->assertEmpty(
            $missing,
            'Missing image files: ' . implode(', ', array_slice($missing, 0, 10)) . (count($missing) > 10 ? '...' : '')
        );
    }

    public function test_homepage_renders_new_category_images(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        foreach ([
            'images/homepage/adventure/ella-train-adventure.png',
            'images/homepage/wellness/beachside-yoga-pavilion.png',
            'images/homepage/luxury/mountain-dining-luxury.png',
            'images/homepage/maldives/overwater-villas-sunset.png',
        ] as $img) {
            $response->assertSee($img, false);
        }

        $this->get('/experiences/honeymoon')
            ->assertStatus(200)
            ->assertSee('images/homepage/honeymoon/beach-coconut-romance.png', false);
    }

    public function test_plan_form_accepts_high_traveller_counts(): void
    {
        $response = $this->post('/plan', [
            'journey_type' => 'multi_day',
            'travel_date' => now()->addDays(30)->format('Y-m-d'),
            'first_name' => 'Large',
            'last_name' => 'Group',
            'email' => 'largegroup@example.com',
            'phone' => '+94123456789',
            'country' => 'Australia',
            'adults' => 99,
            'children' => 50,
            'infants' => 10,
        ]);

        $response->assertRedirect('/plan');
        $response->assertSessionHas('success');
    }

    public function test_admin_login_hides_password_toggle(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertDontSee('toggle-password', false);
        $response->assertDontSee('fa-eye', false);
    }

    public function test_admin_gallery_and_form_options_accessible(): void
    {
        $user = User::where('email', 'admin@avondoratravels.com')->first();
        $this->actingAs($user);

        $this->get('/admin/gallery')->assertStatus(200);
        $this->get('/admin/form-options')->assertStatus(200);
    }

    public function test_contact_form_rejects_invalid_country(): void
    {
        $response = $this->post(route('contact.submit'), [
            'journey_type' => 'general',
            'name' => 'Test',
            'email' => 'test@example.com',
            'phone' => '+94123456789',
            'country' => 'InvalidCountryXYZ',
            'preferences' => 'Test',
            'guests' => 2,
        ]);

        $response->assertSessionHasErrors('country');
    }

    public function test_robots_blocks_admin_crawling(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertSee('Disallow: /admin');
    }

    /**
     * @return list<string>
     */
    private function collectImagePathsFromConfig(): array
    {
        $configs = ['home', 'destinations', 'experiences', 'journeys', 'tour_media'];
        $paths = [];

        foreach ($configs as $name) {
            $this->walkForImages(config($name, []), $paths);
        }

        return array_values(array_unique($paths));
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
