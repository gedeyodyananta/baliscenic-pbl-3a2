<?php

namespace Tests\Feature;

use App\Models\Destinasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_home_page_loads(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Bali Scenic')
            ->assertSee('images/home.webp', false);
    }

    public function test_default_locale_is_english(): void
    {
        $this->assertSame('en', config('app.locale'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Destinations')
            ->assertDontSee('Destinasi');
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/destinasi', '/tentang', '/informasi', '/kontak', '/login', '/daftar'] as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }
    }

    public function test_destination_detail_loads(): void
    {
        $destinasi = Destinasi::firstOrFail();

        $this->get('/destinasi/'.$destinasi->slug)
            ->assertOk()
            ->assertSee($destinasi->nama_destinasi);
    }

    public function test_unknown_destination_returns_404(): void
    {
        $this->get('/destinasi/not-a-real-place')->assertNotFound();
    }

    public function test_sitemap_lists_public_pages(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false);
        $response->assertSee(route('destinasi.index'), false);
    }

    public function test_robots_points_to_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('User-agent: *')
            ->assertSee('Disallow: /admin/')
            ->assertSee('Sitemap:');
    }

    public function test_contact_form_requires_valid_input(): void
    {
        $this->post(route('contact.submit'), [
            'nama' => 'Test',
            'email' => 'not-an-email',
            'pesan' => 'Hello',
        ])->assertSessionHasErrors('email');
    }

    public function test_contact_form_submits_successfully(): void
    {
        $this->post(route('contact.submit'), [
            'nama' => 'Test Visitor',
            'email' => 'visitor@example.com',
            'telepon' => '+62 812 0000 0000',
            'pesan' => 'I would like to ask about visiting Gunung Batur.',
        ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');
    }

    public function test_guest_is_redirected_from_customer_pages(): void
    {
        $this->get('/profil')->assertRedirect(route('login'));
        $this->get('/pesan')->assertRedirect(route('login'));
        $this->get('/ulasan/tulis')->assertRedirect(route('login'));
        $this->get('/notifikasi')->assertRedirect(route('login'));
    }

    public function test_customer_can_register_and_sign_in(): void
    {
        $this->post('/daftar', [
            'nama' => 'New Customer',
            'email' => 'new-customer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('profile.index'));

        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => 'new-customer@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('profile.index'));

        $this->assertAuthenticated();
    }

    public function test_retired_destinations_are_not_listed_or_reachable(): void
    {
        $retired = [
            'Lake Beratan Bedugul' => 'danau-beratan-bedugul',
            'Nungnung Waterfall' => 'air-terjun-nungnung',
            'Virgin Beach' => 'pantai-pasir-putih-candidasa',
            'Ngurah Rai Mangrove Forest' => 'hutan-mangrove-ngurah-rai',
            'Kelingking Beach' => 'pantai-kelingking',
        ];

        $index = $this->get('/destinasi')->assertOk();

        foreach ($retired as $name => $slug) {
            $index->assertDontSee($name);
            $this->get('/destinasi/'.$slug)->assertNotFound();
            $this->assertDatabaseMissing('destinasi', ['slug' => $slug]);
        }
    }

    public function test_destination_search_and_type_filter(): void
    {
        $this->get('/destinasi?search=Sekumpul')
            ->assertOk()
            ->assertSee('Sekumpul Waterfall')
            ->assertDontSee('Mount Batur');

        $this->get('/destinasi?jenis=Mountain')
            ->assertOk()
            ->assertSee('Mount Batur')
            ->assertDontSee('Jatiluwih Rice Terraces');

        $this->get('/destinasi?search=not-a-real-destination')
            ->assertOk()
            ->assertSee(__('app.dest_not_found'));
    }

    public function test_public_pages_do_not_leak_legacy_branding_or_em_dashes(): void
    {
        foreach (['/', '/destinasi', '/tentang', '/informasi', '/kontak', '/login', '/daftar'] as $path) {
            $response = $this->get($path)->assertOk();

            $response->assertDontSee('Avondora');
            $response->assertDontSee('—');
        }
    }
}
