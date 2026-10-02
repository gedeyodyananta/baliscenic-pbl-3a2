<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_has_json_ld(): void
    {
        $response = $this->get('/');
        $response->assertSee('application/ld+json', false);
        $response->assertSee('TravelAgency', false);
        $response->assertSee('WebSite', false);
    }

    public function test_tour_page_has_json_ld(): void
    {
        $tour = Tour::published()->first();
        $this->assertNotNull($tour);

        $response = $this->get('/tours/' . $tour->slug);
        $response->assertSee('TouristTrip', false);
        $response->assertSee('BreadcrumbList', false);
    }

    public function test_sitemap_includes_legal_pages(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertSee('/privacy-policy', false);
        $response->assertSee('/terms-and-conditions', false);
    }

    /** @dataProvider publicPagesProvider */
    public function test_public_pages_load_with_seo_basics(string $path): void
    {
        $response = $this->get($path);
        $response->assertStatus(200);
        $response->assertSee('viewport', false);
        $response->assertSee('meta name="description"', false);
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('og:title', false);
        $response->assertSee('og:description', false);
        $response->assertSee('og:image', false);
        $response->assertSee('og:image:secure_url', false);
        $response->assertSee('og:image:alt', false);
        $response->assertSee('twitter:card', false);
        $response->assertSee('twitter:url', false);
        $response->assertHeader('Cache-Control');
    }

    public function test_home_preloads_lcp_image(): void
    {
        $response = $this->get('/');
        $response->assertSee('rel="preload" as="image"', false);
        $response->assertSee('fetchpriority="high"', false);
    }

    public function test_deferred_js_assets(): void
    {
        $response = $this->get('/');
        $response->assertSee('js/site.js', false);
        $response->assertSee('js/home.js', false);
        $response->assertSee(' defer', false);
    }

    public function test_sitemap_has_cache_headers(): void
    {
        $response = $this->get('/sitemap.xml');
        $cache = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cache);
        $this->assertStringContainsString('max-age=86400', $cache);
    }

    public static function publicPagesProvider(): array
    {
        return [
            ['/' ], ['/about'], ['/contact'], ['/plan'], ['/journeys'],
            ['/day-tours'], ['/destinations'], ['/experiences'], ['/blog'],
            ['/privacy-policy'], ['/terms-and-conditions'],
        ];
    }

    public function test_tour_page_loads_with_lazy_images(): void
    {
        $tour = Tour::published()->first();
        $this->assertNotNull($tour);

        $response = $this->get('/tours/' . $tour->slug);
        $response->assertStatus(200);
        $response->assertSee('loading="lazy"', false);
    }

    public function test_sitemap_is_valid_xml(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->assertStringContainsString('<urlset', $response->getContent());
        $this->assertStringContainsString(url('/'), $response->getContent());
    }

    public function test_robots_txt_allows_crawling(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $response->assertSee('User-agent: *');
        $response->assertSee('Sitemap:');
    }

    public function test_contact_form_submits_successfully(): void
    {
        $response = $this->post(route('contact.submit'), [
            'journey_type' => 'general',
            'name' => 'Audit Test User',
            'email' => 'audit@example.com',
            'phone' => '+94123456789',
            'country' => 'United Kingdom',
            'preferences' => 'Testing contact form submission.',
            'guests' => 2,
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('success');
    }

    public function test_plan_form_submits_successfully(): void
    {
        $response = $this->post('/plan', [
            'journey_type' => 'multi_day',
            'travel_date' => now()->addDays(14)->format('Y-m-d'),
            'first_name' => 'Audit',
            'last_name' => 'Tester',
            'email' => 'plan@example.com',
            'phone' => '+94123456789',
            'country' => 'Germany',
            'adults' => 2,
            'children' => 0,
        ]);

        $response->assertRedirect('/plan');
        $response->assertSessionHas('success');
    }

    public function test_newsletter_form_submits_successfully(): void
    {
        $response = $this->post('/newsletter-subscribe', [
            'email' => 'newsletter@example.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'newsletter@example.com']);
    }

    public function test_home_has_skip_link_and_aria_nav_toggle(): void
    {
        $response = $this->get('/');
        $response->assertSee('skip-link', false);
        $response->assertSee('aria-label="Open navigation menu"', false);
    }

    public function test_admin_login_has_viewport_and_form(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('viewport', false);
        $response->assertSee('type="email"', false);
        $response->assertSee('type="password"', false);
        $response->assertSee('noindex', false);
    }

    public function test_admin_dashboard_requires_auth(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_admin_pages_load_when_authenticated(): void
    {
        $user = User::where('email', 'admin@avondoratravels.com')->first();
        $this->actingAs($user);

        foreach (['/admin/dashboard', '/admin/tours', '/admin/pages', '/admin/settings', '/admin/gallery', '/admin/form-options'] as $path) {
            $this->get($path)->assertStatus(200);
        }
    }

    public function test_no_broken_internal_routes_for_core_pages(): void
    {
        $paths = ['/', '/about', '/contact', '/plan', '/journeys', '/day-tours', '/destinations', '/experiences', '/blog', '/privacy-policy', '/terms-and-conditions'];

        foreach ($paths as $path) {
            $this->get($path)->assertStatus(200);
        }

        $tour = Tour::published()->first();
        if ($tour) {
            $this->get('/tours/' . $tour->slug)->assertStatus(200);
        }
    }

    public function test_draft_tour_not_publicly_accessible(): void
    {
        $tour = Tour::query()->first();
        $tour->update(['status' => 'draft']);

        $this->get('/tours/' . $tour->slug)->assertStatus(404);
    }
}
