<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_renders_with_translation_content(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Bali Scenic');
        $response->assertSee(__('app.hero_subtitle'));
    }

    public function test_about_page_renders_with_translation_content(): void
    {
        $response = $this->get('/about');

        $response->assertOk();
        $response->assertSee(__('app.about_hero_title'));
    }

    public function test_contact_page_renders_with_translation_content(): void
    {
        $response = $this->get('/contact');

        $response->assertOk();
        $response->assertSee('baliscenic1@gmail.com');
        $response->assertSee(__('app.contact_hero_title'));
    }

    public function test_destinations_page_renders_with_translation_content(): void
    {
        $response = $this->get('/destinations');

        $response->assertOk();
        $response->assertSee(__('app.dest_hero_title'));
    }

    public function test_admin_pages_route_is_not_accessible(): void
    {
        // /admin/pages must not be an operational route
        $response = $this->get('/admin/pages');

        $response->assertNotFound();
    }

    public function test_admin_pages_edit_route_is_not_accessible(): void
    {
        $response = $this->get('/admin/pages/home/edit');

        $response->assertStatus(404);
    }

    public function test_home_page_does_not_reference_cms_variable(): void
    {
        // Public pages must render without $cms being injected
        // If view needs $cms and it is missing, this would throw an error
        $response = $this->get('/');
        $response->assertOk();
    }

    public function test_all_public_pages_load_without_cms(): void
    {
        $this->get('/')->assertOk();
        $this->get('/about')->assertOk();
        $this->get('/contact')->assertOk();
        $this->get('/destinations')->assertOk();
    }
}
