<?php

namespace Tests\Feature;

use App\Models\Article;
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

    public function test_home_page_includes_editorial_exploration_journey_and_closing_sections(): void
    {
        $this->addEligibleDestination('extra-category', 'Forest', 7);
        $response = $this->get('/')->assertOk();

        $response->assertSee('id="discover-more"', false)
            ->assertSee(__('app.hp_more_title'))
            ->assertDontSee('Explore Bali on the Map')
            ->assertDontSee('Destination coordinates are not available yet')
            ->assertSee(__('app.hp_journey_title'))
            ->assertSee(__('app.hp_journey_experience'))
            ->assertSee('id="closing-cta"', false)
            ->assertSee(__('app.hp_closing_title'));

        $this->assertSame(
            1,
            preg_match('/<section class="hp-more[^"]*" id="discover-more".*?<\/section>/s', $response->getContent(), $discoverMoreSection)
        );
        $this->assertStringNotContainsString('hp-more-number', $discoverMoreSection[0]);

        $destination = Destination::active()->available()->whereNotNull('category')->first();
        $this->assertNotNull($destination);
        $response->assertSee(route('destinations.show', $destination->slug), false)
            ->assertSee($destination->localizedCategory());
    }

    public function test_home_additions_keep_indonesian_copy(): void
    {
        $this->addEligibleDestination('extra-indonesian', 'Forest', 7);
        app()->setLocale('id');

        $this->get('/')->assertOk()
            ->assertSee(__('app.hp_more_title'))
            ->assertDontSee('Jelajahi Bali di Peta')
            ->assertDontSee('Koordinat destinasi belum tersedia')
            ->assertSee(__('app.hp_journey_title'))
            ->assertSee(__('app.hp_closing_title'));
    }

    public function test_homepage_shows_six_distinct_destinations_when_six_are_eligible(): void
    {
        $this->addEligibleDestination('extra-coast', 'Coast', 7);
        $this->addEligibleDestination('extra-river', 'River', 8);
        $this->addEligibleDestination('extra-forest', 'Forest', 9);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'data-featured-destination='));
        $this->assertSame(3, substr_count($html, 'data-discover-destination='));
        preg_match_all('/data-(?:featured|discover)-destination="(\d+)"/', $html, $matches);
        $this->assertCount(6, array_unique($matches[1]));
    }

    public function test_homepage_shows_only_unique_available_destinations_when_fewer_than_six_exist(): void
    {
        $this->addEligibleDestination('extra-coast', 'Coast', 7);
        $this->addEligibleDestination('extra-river', 'River', 8);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'data-featured-destination='));
        $this->assertSame(2, substr_count($html, 'data-discover-destination='));
        preg_match_all('/data-(?:featured|discover)-destination="(\d+)"/', $html, $matches);
        $this->assertCount(5, array_unique($matches[1]));
    }

    private function addEligibleDestination(string $slug, string $category, int $sortOrder): Destination
    {
        return Destination::create([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'description' => 'A destination description for the homepage test.',
            'location' => 'Bali',
            'category' => $category,
            'ticket_price' => 10000,
            'slug' => $slug,
            'is_active' => true,
            'availability_status' => Destination::AVAILABILITY_AVAILABLE,
            'sort_order' => $sortOrder,
        ]);
    }

    public function test_about_page_renders_with_translation_content(): void
    {
        foreach (['en', 'id'] as $locale) {
            $this->post(route('lang.switch', $locale));

            $response = $this->get('/about')
                ->assertOk()
                ->assertSee('data-hero-navigation="light"', false)
                ->assertSeeInOrder([
                    'id="about-title"',
                    'id="about-story-title"',
                    'id="about-identity-title"',
                    'id="about-perspective-title"',
                    'id="about-closing-title"',
                    '<footer',
                ], false)
                ->assertSee('assets/branding/baliscenic-dark.svg', false)
                ->assertDontSee('id="about-destinations-title"', false)
                ->assertDontSee('about-closing__shade', false)
                ->assertDontSee('css/about.css', false)
                ->assertSee(route('destinations.index'), false);

            foreach ([
                'hero_title', 'page_description', 'story_title', 'story_body', 'mission', 'vision',
                'identity_title', 'identity_name', 'identity_logo', 'perspective_title',
                'perspective_body', 'cta_h', 'hero_action', 'kelingking_caption', 'jatiluwih_caption',
                'sekumpul_caption', 'hero_caption', 'bedugul_caption',
            ] as $key) {
                $response->assertSee(__('app.about_' . $key, [], $locale));
                $response->assertDontSee('app.about_' . $key);
            }

            foreach (['kelingking-bay', 'jatiluwih-valley', 'twin-waterfalls', 'mount-batur-sunrise', 'beratan-lakeside'] as $photo) {
                $response->assertSee('images/destinations/' . $photo . '.webp', false);
            }

            foreach (range(1, 4) as $benefit) {
                $response->assertDontSee(__('app.about_why_' . $benefit . '_h', [], $locale));
                $response->assertDontSee(__('app.about_why_' . $benefit, [], $locale));
            }
        }
    }


    public function test_contact_page_renders_with_translation_content(): void
    {
        $response = $this->get('/contact');

        $response->assertOk();
        $response->assertSee('baliscenic1@gmail.com');
        $response->assertSee(__('app.contact_hero_title'));
    }

    public function test_destination_cards_separate_location_and_localized_category_with_a_middle_dot(): void
    {
        $destination = Destination::active()
            ->whereNotNull('location')
            ->whereNotNull('category')
            ->orderBy('sort_order')
            ->firstOrFail();

        foreach (['en', 'id'] as $locale) {
            app()->setLocale($locale);
            $context = $destination->displayLocation('') . ' · ' . $destination->localizedCategory();

            $this->withSession(['locale' => $locale])
                ->get('/destinations')
                ->assertOk()
                ->assertSeeText($context);
        }
    }

    public function test_destination_card_context_omits_separator_for_blank_fields(): void
    {
        $destinations = Destination::active()
            ->whereNotNull('location')
            ->whereNotNull('category')
            ->orderBy('sort_order')
            ->take(2)
            ->get();

        $this->assertCount(2, $destinations);
        $destinations[0]->update(['location' => '   ']);
        $destinations[1]->update(['category' => null]);
        app()->setLocale('en');

        foreach ($destinations as $destination) {
            $expectedContext = implode(' · ', array_filter([
                $destination->displayLocation(''),
                trim((string) $destination->localizedCategory()),
            ], fn (string $value): bool => $value !== ''));
            $response = $this->withSession(['locale' => 'en'])
                ->get(route('destinations.index', ['search' => $destination->name]))
                ->assertOk();

            $this->assertSame(
                1,
                preg_match('/<p class="(?:[^"]* )?dest-explore-context(?: [^"]*)?">\s*(.*?)\s*<\/p>/s', $response->getContent(), $matches)
            );
            $this->assertSame(
                $expectedContext,
                html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5)
            );
        }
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

    public function test_shared_navigation_drawer_is_rendered_on_every_public_page(): void
    {
        $destination = Destination::active()->available()->first();
        $urls = ['/', '/destinations', '/about', '/information', '/contact'];

        if ($destination) {
            $urls[] = route('destinations.show', $destination->slug);
        }

        foreach ($urls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="public-navigation-page', false)
                ->assertSee('id="homeNavigationBackdrop"', false)
                ->assertSee('id="homeNavigationTrigger"', false)
                ->assertSee('id="homeNavigationPanel"', false)
                ->assertSee('data-locale="en"', false)
                ->assertSee('data-locale="id"', false)
                ->assertSee(__('app.nav_signin'))
                ->assertSee(route('home'), false)
                ->assertSee(route('destinations.index'), false)
                ->assertSee(route('about'), false)
                ->assertSee(route('information.index'), false)
                ->assertSee(route('contact'), false);
        }
    }

    public function test_destination_search_is_available_only_on_selected_public_routes(): void
    {
        $destination = Destination::active()->available()->first();
        $article = Article::published()->first();
        $this->assertNotNull($destination);
        $this->assertNotNull($article);

        $allowedUrls = [
            route('home'),
            route('destinations.index'),
            route('destinations.show', $destination->slug),
            route('about'),
            route('information.index'),
            route('information.show', $article->slug),
            route('contact'),
        ];

        foreach ($allowedUrls as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-destination-sidebar-search', false)
                ->assertSee('aria-controls="destination-navigation-results"', false)
                ->assertSee('data-destination-sidebar-clear', false);
        }

        foreach (['/terms', '/privacy', '/login', '/daftar'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-destination-sidebar-search', false);
        }
    }

    public function test_sidebar_suggestions_are_limited_to_active_matches_in_listing_order(): void
    {
        $this->addEligibleDestination('preview-falls-inactive', 'Air Terjun', 0)->update(['is_active' => false]);
        foreach (range(1, 5) as $index) {
            $this->addEligibleDestination("preview-falls-{$index}", 'Air Terjun', $index);
        }
        $this->addEligibleDestination('preview-falls-mountain', 'Gunung', 0);

        $this->getJson(route('destinations.suggestions', ['search' => ' Preview falls ', 'category' => 'Air Terjun']))
            ->assertOk()
            ->assertJsonCount(4, 'results')
            ->assertJsonPath('results.0.url', '/destinations/preview-falls-1')
            ->assertJsonPath('results.3.url', '/destinations/preview-falls-4');

        foreach ([' p ', 'unknown destination here'] as $search) {
            $this->getJson(route('destinations.suggestions', ['search' => $search]))
                ->assertOk()
                ->assertExactJson(['results' => []]);
        }
    }

    public function test_sidebar_suggestions_match_both_languages_and_display_the_current_locale(): void
    {
        $destination = Destination::where('slug', 'air-terjun-sekumpul')->firstOrFail();
        $destination->update([
            'name_en' => 'Twin Cascade',
            'location' => 'Lemukih, Bali, Indonesia',
            'cover_image' => null,
        ]);

        foreach (['en' => 'Twin Cascade', 'id' => $destination->name] as $locale => $name) {
            foreach (['Twin Cascade', 'Sekumpul', 'Lemukih', 'waterfall', 'Air Terjun'] as $search) {
                $this->withSession(['locale' => $locale])
                    ->getJson(route('destinations.suggestions', ['search' => $search]))
                    ->assertOk()
                    ->assertJsonFragment([
                        'name' => $name,
                        'location' => 'Lemukih, Bali',
                        'image' => asset('images/destinations/twin-waterfalls.webp'),
                        'url' => '/destinations/air-terjun-sekumpul',
                    ]);
            }
        }
    }

    public function test_sidebar_suggestions_use_bundled_photography_if_a_cover_is_unavailable(): void
    {
        $destination = Destination::where('slug', 'gunung-batur')->firstOrFail();
        $destination->update(['cover_image' => null]);
        $destination->photos()->delete();

        $this->getJson(route('destinations.suggestions', ['search' => 'Gunung Batur']))
            ->assertOk()
            ->assertJsonPath('results.0.image', asset('images/destinations/mount-batur-sunrise.webp'));
    }
}
