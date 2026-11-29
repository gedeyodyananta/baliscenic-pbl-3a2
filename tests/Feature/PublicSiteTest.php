<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            ->assertSee('images/home-hero-coastal-landscape.webp', false)
            ->assertSee('images/destinations/misty-mountain-landscape.webp', false);
    }

    public function test_home_navigation_and_hero_alt_follow_the_selected_locale(): void
    {
        $this->get('/')
            ->assertSee('data-open-label="Open navigation menu"', false)
            ->assertSee('alt="Bali coastline framed by green cliffs and open sea"', false);

        $this->post(route('lang.switch', 'id'));

        $this->get('/')
            ->assertSee('data-open-label="Buka menu navigasi"', false)
            ->assertSee('alt="Pesisir Bali dengan tebing hijau dan laut terbuka"', false);
    }

    public function test_home_featured_and_more_destinations_do_not_repeat(): void
    {
        $response = $this->get('/')->assertOk();
        preg_match_all('/data-featured-destination="([^"]+)"/', $response->getContent(), $featured);
        preg_match_all('/data-discover-destination="([^"]+)"/', $response->getContent(), $more);

        $destinationIds = array_merge($featured[1], $more[1]);
        $this->assertSame($destinationIds, array_values(array_unique($destinationIds)));
    }

    public function test_public_pages_share_the_top_nav_and_floating_dot_menu(): void
    {
        $destination = Destination::active()->firstOrFail();
        $paths = ['/', '/destinations', route('destinations.show', $destination->slug), '/about', '/information', '/contact'];

        foreach ($paths as $path) {
            $response = $this->get($path)
                ->assertOk()
                ->assertSee('id="siteHeader"', false)
                ->assertSee('id="homeNavigationTrigger"', false)
                ->assertSee('id="homeNavigationPanel"', false)
                ->assertSee('css/home-navigation.css?v=', false)
                ->assertDontSee('id="navToggle"', false)
                ->assertDontSee('class="logo-container"', false);

            if ($path === '/') {
                $response
                    ->assertDontSee('id="navMenu"', false)
                    ->assertDontSee('id="langDropdownBtn"', false)
                    ->assertDontSee('class="nav-utility-signin"', false)
                    ->assertSee('>Home</a>', false);
                continue;
            }

            $header = Str::between($response->getContent(), '<header', '</header>');
            preg_match('/<ul class="nav-menu" id="navMenu">(.*?)<\/ul>/s', $header, $navMatch);
            $visibleNav = Str::squish(strip_tags($navMatch[1] ?? ''));

            $response
                ->assertSee('id="navMenu"', false)
                ->assertSee('class="nav-signin-wrap"', false)
                ->assertSee('id="langDropdownBtn"', false);
            $this->assertSame(
                implode(' ', [
                    __('app.nav_destinations'),
                    __('app.nav_about'),
                    __('app.nav_information'),
                    __('app.nav_contact'),
                ]),
                Str::squish(strip_tags($visibleNav))
            );
        }
    }

    public function test_default_locale_is_english(): void
    {
        $this->assertSame('en', config('app.locale'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Destinations')
            ->assertDontSee('Destinasi');
    }

    public function test_destinations_and_details_share_the_same_navigation_alignment(): void
    {
        $destination = Destination::active()->firstOrFail();
        $paths = ['/destinations', route('destinations.show', $destination->slug)];

        foreach ($paths as $path) {
            $response = $this->get($path)->assertOk();
            $header = Str::between($response->getContent(), '<header', '</header>');
            preg_match('/<ul class="nav-menu" id="navMenu">(.*?)<\/ul>/s', $header, $navMatch);
            $visibleNav = Str::squish(strip_tags($navMatch[1] ?? ''));

            $response
                ->assertSee('id="homeNavigationTrigger"', false)
                ->assertSee('id="homeNavigationPanel"', false)
                ->assertDontSee('class="home-navigation-wordmark"', false)
                ->assertDontSee('class="logo-container"', false)
                ->assertSee('id="navMenu"', false)
                ->assertSee('>Destinations</a>', false)
                ->assertSee('>About</a>', false)
                ->assertSee('>Information</a>', false)
                ->assertSee('>Contact</a>', false)
                ->assertSee('id="langDropdownBtn"', false)
                ->assertSee('class="nav-utility-signin"', false);

            $this->assertStringNotContainsString('>Home</a>', $visibleNav);
            $this->assertStringNotContainsString('href="'.route('home').'"', $visibleNav);
        }
    }

    public function test_destination_listing_localizes_its_intro_and_categories(): void
    {
        $this->post(route('lang.switch', 'id'));

        $this->get('/destinations')
            ->assertOk()
            ->assertSee('Bali, lebih dari yang biasa dikenal')
            ->assertSee('Temukan tempat untuk dikunjungi di Bali')
            ->assertSee('Air Terjun')
            ->assertSee('Rp20.000');
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/destinations', '/about', '/information', '/contact', '/login', '/daftar'] as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }
    }

    public function test_destination_detail_loads(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('destination-covers/detail-test.webp', 'cover');
        Storage::disk('public')->put('destinasi/detail-first.webp', 'first');
        Storage::disk('public')->put('destinasi/detail-second.webp', 'second');

        $destination = Destination::active()->firstOrFail();
        $destination->update([
            'description_en' => 'A real destination description for this test.',
            'additional_information_en' => 'Real additional destination information.',
            'cover_image' => 'destination-covers/detail-test.webp',
        ]);
        $destination->photos()->createMany([
            ['image_path' => 'destinasi/detail-first.webp', 'sort_order' => 10],
            ['image_path' => 'destinasi/detail-second.webp', 'sort_order' => 11],
            ['image_path' => 'destinasi/detail-missing.webp', 'sort_order' => 12],
        ]);

        $response = $this->get('/destinations/'.$destination->slug)
            ->assertOk()
            ->assertSee($destination->name)
            ->assertSee('fa-location-dot', false)
            ->assertSee('dest-detail-hero', false)
            ->assertSee('destination-detail.css?v=', false)
            ->assertSee('destination-covers/detail-test.webp', false)
            ->assertSee('dest-detail-gallery__item', false)
            ->assertSee('dest-detail-story', false)
            ->assertSee('dest-detail-information', false)
            ->assertSee('dest-detail-booking', false)
            ->assertSee('A real destination description for this test.')
            ->assertSee('Real additional destination information.')
            ->assertSee('detail-first.webp', false)
            ->assertSee('detail-second.webp', false)
            ->assertDontSee('detail-missing.webp', false)
            ->assertDontSee('field-notes-chapter', false)
            ->assertSee('field-notes-divider', false);

        $this->assertTrue(
            strpos($response->getContent(), 'detail-first.webp') < strpos($response->getContent(), 'detail-second.webp')
        );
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

    public function test_destination_listing_omits_decorative_field_notes_symbols(): void
    {
        $this->get('/destinations')
            ->assertOk()
            ->assertDontSee('field-notes-chapter', false)
            ->assertDontSee('mountain-contour', false)
            ->assertDontSee('ocean-wave', false)
            ->assertDontSee('flowing-water', false)
            ->assertDontSee('dest-explore-index', false);
    }

    public function test_destination_pagination_keeps_search_and_category_filters(): void
    {
        for ($index = 1; $index <= 13; $index++) {
            Destination::create([
                'name' => "Pagination Place {$index}",
                'name_en' => "Pagination Place {$index}",
                'slug' => "pagination-place-{$index}",
                'category' => 'Forest',
                'location' => 'Bali',
                'ticket_price' => 25000,
                'is_active' => true,
            ]);
        }

        $firstPage = $this->get('/destinations?category=Forest&search=Pagination')
            ->assertOk()
            ->assertSee('Pagination Place 1')
            ->assertSee('Pagination Place 12')
            ->assertDontSee('Pagination Place 13')
            ->assertSee('page=2', false);

        $firstPage->assertSee('category=Forest', false)
            ->assertSee('search=Pagination', false);

        $this->get('/destinations?category=Forest&search=Pagination&page=2')
            ->assertOk()
            ->assertSee('Pagination Place 13')
            ->assertDontSee('Pagination Place 12');
    }

    public function test_destination_search_is_automatic_and_keeps_the_selected_category(): void
    {
        $response = $this->get('/destinations?category=Air%20Terjun&search=Sekumpul')
            ->assertOk()
            ->assertSee('data-destination-live-search', false)
            ->assertSee('aria-label="' . e(__('app.search')) . '"', false)
            ->assertSee('name="category" value="Air Terjun"', false)
            ->assertSee('value="Sekumpul"', false)
            ->assertDontSee('dest-explore-search__label', false)
            ->assertDontSee('>Search</button>', false)
            ->assertSee('dest-explore-item--lead', false);

        $response->assertSeeInOrder([
            'class="dest-explore-hero"',
            'data-destination-live-search',
            'class="dest-explore-discovery"',
            'dest-explore-item--lead',
        ], false);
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
