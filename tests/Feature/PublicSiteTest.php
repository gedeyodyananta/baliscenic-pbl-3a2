<?php

namespace Tests\Feature;

use App\Models\Destination;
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
            ->assertSee('images/home-hero-coastal-landscape.webp', false);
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
        foreach (['/', '/destinations', '/about', '/information', '/contact', '/login', '/daftar'] as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }
    }

    public function test_destination_detail_loads(): void
    {
        $destination = Destination::active()->firstOrFail();

        $this->get('/destinations/'.$destination->slug)
            ->assertOk()
            ->assertSee($destination->name);
    }

    public function test_unknown_destination_returns_404(): void
    {
        $this->get('/destinations/not-a-real-place')->assertNotFound();
    }

    public function test_sitemap_lists_public_pages(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false);
        $response->assertSee(route('destinations.index'), false);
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

    public function test_contact_success_message_is_shown_once_above_the_contact_form(): void
    {
        $message = 'Pesan Anda telah kami terima. Kami akan menghubungi Anda segera.';
        $response = $this->withSession(['success' => $message])->get(route('contact'));

        $response->assertOk()
            ->assertSeeInOrder([
                __('app.contact_hero_title'),
                $message,
                __('app.contact_form_title'),
            ]);
        $this->assertSame(1, substr_count($response->getContent(), $message));
    }

    public function test_layout_success_message_remains_visible_on_other_pages(): void
    {
        $message = 'The action completed successfully.';
        $response = $this->withSession(['success' => $message])->get('/');

        $response->assertOk()
            ->assertSee($message);
        $this->assertSame(1, substr_count($response->getContent(), $message));
    }

    public function test_guest_is_redirected_from_customer_pages(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
        $this->get('/pesan')->assertRedirect(route('login'));
        $this->get('/ulasan/tulis')->assertRedirect(route('login'));
        $this->get('/notifications')->assertRedirect(route('login'));
    }

    public function test_customer_profile_displays_account_data_and_preserves_edit_validation(): void
    {
        $this->post('/daftar', [
            'name' => 'Profile Owner',
            'email' => 'profile-owner@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('profile.index'));

        $accountDetailsLabel = app()->getLocale() === 'id' ? 'Informasi Akun' : 'Account Details';

        $profilePage = $this->get(route('profile.index'));
        $profilePage
            ->assertOk()
            ->assertSee('Profile Owner')
            ->assertSee($accountDetailsLabel)
            ->assertSee('aria-current="page"', false)
            ->assertSee('href="' . route('profile.edit') . '"', false);
        $this->assertSame(1, substr_count($profilePage->getContent(), 'Registration successful!'));

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('action="' . route('profile.update') . '"', false);

        $this->from(route('profile.edit'))
            ->post(route('profile.update'), ['name' => str_repeat('N', 101)])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('name');

        $this->post(route('profile.update'), ['name' => 'Updated Profile Owner'])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHas('success');

        $this->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Updated Profile Owner');
    }

    public function test_customer_can_register_and_sign_in(): void
    {
        $this->post('/daftar', [
            'name' => 'New Customer',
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

        $index = $this->get('/destinations')->assertOk();

        foreach ($retired as $name => $slug) {
            $index->assertDontSee($name);
            $this->get('/destinations/'.$slug)->assertNotFound();
            $this->assertDatabaseHas('destinations', ['slug' => $slug, 'is_active' => false]);
        }
    }

    public function test_destination_search_and_type_filter(): void
    {
        $this->get('/destinations?search=Sekumpul')
            ->assertOk()
            ->assertSee('Air Terjun Sekumpul')
            ->assertDontSee('Gunung Batur');

        $this->get('/destinations?category=Gunung')
            ->assertOk()
            ->assertSee('Gunung Batur')
            ->assertDontSee('Sawah Terasering Jatiluwih');

        $this->get('/destinations?search=not-a-real-destination')
            ->assertOk()
            ->assertSee(__('app.dest_not_found'));
    }

    public function test_public_pages_do_not_leak_legacy_branding_or_em_dashes(): void
    {
        foreach (['/', '/destinations', '/about', '/information', '/contact', '/login', '/daftar'] as $path) {
            $response = $this->get($path)->assertOk();

            $response->assertDontSee('Avondora');
            $response->assertDontSee('—');
        }
    }
}
