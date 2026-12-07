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
            preg_match('/<section class="hp-more" id="discover-more".*?<\/section>/s', $response->getContent(), $discoverMoreSection)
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
        $response = $this->get('/about');

        $response->assertOk();
        $response->assertSee(__('app.about_hero_title'));
        $response->assertSee(__('app.about_page_description'));
        $response->assertDontSee('app.about_page_description');
        $response->assertSee(__('app.about_mission'));
        $response->assertSee(__('app.about_vision'));
        $response->assertSee(__('app.about_perspective_eyebrow'));
        $response->assertSee(__('app.about_perspective_title'));
        $response->assertSee(__('app.about_perspective_lead'));
        $response->assertSee(__('app.about_perspective_body'));
        $response->assertSee(__('app.about_enclaves_title'));
        $response->assertSee(__('app.about_cta_h'));
        $response->assertSee('images/destinations/kelingking-bay.webp', false);
        $response->assertSee('images/destinations/jatiluwih-valley.webp', false);
        $response->assertSee('images/destinations/twin-waterfalls.webp', false);
        $response->assertSee('images/destinations/mount-batur-sunrise.webp', false);
        $response->assertSee('images/destinations/beratan-lakeside.webp', false);
        $response->assertSee('about-closing__shade', false);
        $response->assertSee('css/about.css', false);
        $response->assertSee('data-tone="ivory"', false);
        $response->assertSee(route('destinations.index'), false);
        foreach (range(1, 4) as $benefit) {
            $response->assertDontSee(__('app.about_why_' . $benefit . '_h'));
            $response->assertDontSee(__('app.about_why_' . $benefit));
        }
        $response->assertDontSee('about-journey__steps', false);
        $response->assertDontSee('about-principle__number', false);
        $response->assertDontSee('about-step', false);

        $this->post(route('lang.switch', 'id'));
        $response = $this->get('/about')
            ->assertOk()
            ->assertSee(__('app.about_hero_title'))
            ->assertSee(__('app.about_page_description'))
            ->assertDontSee('app.about_page_description')
            ->assertSee(__('app.about_mission'))
            ->assertSee(__('app.about_perspective_eyebrow'))
            ->assertSee(__('app.about_perspective_title'))
            ->assertSee(__('app.about_perspective_lead'))
            ->assertSee(__('app.about_perspective_body'))
            ->assertSee(__('app.about_enclaves_title'))
            ->assertSee(__('app.about_cta_h'))
            ->assertDontSee('about-journey__steps', false)
            ->assertDontSee('about-principle__number', false)
            ->assertDontSee('about-step', false);

        foreach (range(1, 4) as $benefit) {
            $response->assertDontSee(__('app.about_why_' . $benefit . '_h'));
            $response->assertDontSee(__('app.about_why_' . $benefit));
        }
    }

    public function test_contact_page_renders_with_translation_content(): void
    {
        $response = $this->get('/contact');

        $response->assertOk();
        $response->assertSee('baliscenic1@gmail.com');
        $response->assertSee(__('app.contact_hero_title'));
    }

    public function test_destination_cards_format_location_and_localized_category_with_a_hyphen(): void
    {
        $destination = Destination::active()
            ->whereNotNull('location')
            ->whereNotNull('category')
            ->orderBy('sort_order')
            ->firstOrFail();

        foreach (['en', 'id'] as $locale) {
            app()->setLocale($locale);
            $context = trim((string) $destination->location) . ' - ' . $destination->localizedCategory();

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
            $expectedContext = implode(' - ', array_filter([
                trim((string) $destination->location),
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
            $this->get($url)->assertOk()->assertSee('data-destination-sidebar-search', false);
        }

        foreach (['/terms', '/privacy', '/login', '/daftar'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-destination-sidebar-search', false);
        }
    }
}
