<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_all_destination_detail_pages_load(): void
    {
        $destinations = Destination::where('is_active', true)->get();
        $this->assertNotEmpty($destinations);

        foreach ($destinations as $destination) {
            $this->get('/destinations/' . $destination->slug)->assertStatus(200);
        }
    }

    public function test_admin_login_hides_password_toggle(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertDontSee('id="togglePass"', false);
    }

    public function test_contact_form_rejects_invalid_email(): void
    {
        $response = $this->from(route('contact'))->post(route('contact.submit'), [
            'nama'  => 'Test User',
            'email' => 'not-an-email',
            'pesan' => 'Testing validation.',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHasErrors('email');
    }

    public function test_robots_blocks_admin_crawling(): void
    {
        $response = $this->get('/robots.txt');
        $response->assertStatus(200);
        $response->assertSee('Disallow: /admin/');
    }
}
