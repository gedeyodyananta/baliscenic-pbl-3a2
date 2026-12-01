<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $response->assertStatus(200);
        $response->assertSee('application/ld+json', false);
    }

    public function test_sitemap_includes_public_pages(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $response->assertSee('/destinations', false);
        $response->assertSee('/about', false);
        $response->assertSee('/contact', false);
    }

    #[DataProvider('publicPagesProvider')]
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
        $response->assertSee('twitter:card', false);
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
        $response->assertSee(' defer', false);
    }

    public function test_sitemap_has_cache_headers(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $cache = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('public', $cache);
        $this->assertStringContainsString('max-age=86400', $cache);
    }

    public static function publicPagesProvider(): array
    {
        return [
            ['/'],
            ['/destinations'],
            ['/about'],
            ['/information'],
            ['/contact'],
        ];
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
            'nama'    => 'Audit Test User',
            'email'   => 'audit@example.com',
            'telepon' => '+628123456789',
            'pesan'   => 'Testing contact form submission.',
            'persetujuan' => '1',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('success');
    }

    public function test_home_has_skip_link_and_accessible_dot_navigation_trigger(): void
    {
        $response = $this->get('/');
        $response->assertSee('skip-link', false);
        $response->assertSee('class="home-navigation-trigger"', false);
        $response->assertSee('aria-label="Open navigation menu"', false);
        $response->assertSee('aria-controls="homeNavigationPanel"', false);
    }

    public function test_admin_login_has_viewport_and_form(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('viewport', false);
        $response->assertSee('type="password"', false);
        $response->assertSee('noindex', false);
    }

    public function test_admin_dashboard_requires_auth(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_no_broken_internal_routes_for_core_pages(): void
    {
        $paths = ['/', '/destinations', '/about', '/information', '/contact'];

        foreach ($paths as $path) {
            $this->get($path)->assertStatus(200);
        }

        $destination = Destination::where('is_active', true)->first();
        if ($destination) {
            $this->get('/destinations/' . $destination->slug)->assertStatus(200);
        }
    }
}
