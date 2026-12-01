<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleQaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_module_home_page_loads_with_branding(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Bali Scenic');
    }

    public function test_module_core_static_pages_load(): void
    {
        foreach (['/', '/destinations', '/about', '/information', '/contact'] as $path) {
            $this->get($path)->assertStatus(200);
        }
    }

    public function test_module_destinations_index_loads(): void
    {
        $this->get('/destinations')->assertStatus(200);
    }

    public function test_module_all_destination_detail_pages_load(): void
    {
        foreach (Destination::where('is_active', true)->get() as $destination) {
            $this->get('/destinations/' . $destination->slug)->assertStatus(200);
        }
    }

    public function test_module_blog_index_loads(): void
    {
        $this->get('/information')->assertStatus(200);
    }

    public function test_module_contact_form_valid_submission(): void
    {
        $response = $this->post(route('contact.submit'), [
            'nama'    => 'QA Tester',
            'email'   => 'qa@example.com',
            'telepon' => '+628123456789',
            'pesan'   => 'Automated module QA contact submission.',
            'persetujuan' => '1',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('success');
    }

    public function test_module_contact_form_rejects_invalid_email(): void
    {
        $response = $this->from(route('contact'))->post(route('contact.submit'), [
            'nama'  => 'QA Tester',
            'email' => 'invalid-email',
            'pesan' => 'Automated module QA invalid email test.',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHasErrors('email');
    }

    public function test_module_seo_meta_tags_on_public_pages(): void
    {
        foreach (['/', '/destinations', '/about', '/information', '/contact'] as $path) {
            $response = $this->get($path);
            $response->assertStatus(200);
            $response->assertSee('meta name="description"', false);
            $response->assertSee('rel="canonical"', false);
            $response->assertSee('og:title', false);
            $response->assertSee('twitter:card', false);
        }
    }

    public function test_module_json_ld_structured_data(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('application/ld+json', false);
    }

    public function test_module_sitemap_and_robots(): void
    {
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $sitemap->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $sitemap->assertSee('<urlset', false);

        $robots = $this->get('/robots.txt');
        $robots->assertStatus(200);
        $robots->assertSee('Disallow: /admin/');
        $robots->assertSee('Sitemap:');
    }

    public function test_module_home_performance_hints(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('rel="preload" as="image"', false);
        $home->assertSee('fetchpriority="high"', false);
    }

    public function test_module_admin_login_page(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('noindex', false);
        $response->assertDontSee('id="togglePass"', false);
    }

    public function test_module_admin_routes_require_authentication(): void
    {
        foreach (['/admin/dashboard', '/admin/destinasi', '/admin/pemesanan', '/admin/ulasan', '/admin/users'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
    }
}
