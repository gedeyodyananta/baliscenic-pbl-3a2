<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\TestCase;

class BrowserBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_and_auth_pages_use_short_branded_tab_titles(): void
    {
        $pages = [
            '/' => 'Bali Scenic',
            '/destinations' => 'Destinations | Bali Scenic',
            '/about' => 'About | Bali Scenic',
            '/information' => 'Travel Information | Bali Scenic',
            '/contact' => 'Contact | Bali Scenic',
            '/login' => 'Sign In to Your Account | Bali Scenic',
            '/daftar' => 'Create New Account | Bali Scenic',
        ];

        foreach ($pages as $path => $title) {
            $response = $this->get($path)->assertOk();
            $this->assertBranding($response, $title);
            $response->assertDontSee('class="home-navigation-wordmark"', false);
        }

        $this->get('/')
            ->assertSee('property="og:title"', false)
            ->assertSee('Bali Scenic | ' . __('app.hero_subtitle'));

        $this->get('/about')->assertSee(
            '<meta property="og:title" content="' . e(__('app.about_title') . ' | Bali Scenic') . '">',
            false
        );
    }

    public function test_password_recovery_pages_use_the_login_brand_treatment(): void
    {
        $brandClasses = 'auth-brand auth-brand-prominent';

        $this->get('/login')
            ->assertOk()
            ->assertSee($brandClasses, false);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee($brandClasses, false);

        $this->get(route('password.reset', [
            'token' => 'test-token',
            'email' => 'branding@example.test',
        ]))
            ->assertOk()
            ->assertSee($brandClasses, false);
    }

    public function test_customer_and_transaction_pages_use_short_branded_tab_titles(): void
    {
        $customer = User::create([
            'name' => 'Branding Tester',
            'email' => 'branding@example.test',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $destination = Destination::active()->firstOrFail();
        $this->actingAs($customer);

        $pages = [
            '/profile' => __('app.nav_profile') . ' | Bali Scenic',
            '/profile/edit' => __('app.edit') . ' ' . __('app.nav_profile') . ' | Bali Scenic',
            '/profile/bookings' => __('app.my_bookings_title') . ' | Bali Scenic',
            '/profile/change-password' => __('app.account_password') . ' | Bali Scenic',
            '/notifications' => __('app.nav_notifications') . ' | Bali Scenic',
            '/pesan?destination_id=' . $destination->id => __('app.booking_create_title') . ' | Bali Scenic',
        ];

        foreach ($pages as $path => $title) {
            $response = $this->get($path)->assertOk();
            $this->assertBranding($response, $title);
            $response->assertDontSee('class="home-navigation-wordmark"', false);
        }

        $this->get('/profile/change-password')
            ->assertSee('home-navigation-panel-password', false);

        $this->get('/profile')
            ->assertDontSee('home-navigation-panel-password', false);

        $booking = Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $customer->email,
            'visit_date' => now()->addDays(2)->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $destination->ticket_price,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => now()->addDay(),
        ]);

        $this->assertBranding(
            $this->get(route('bookings.show', $booking->booking_code))->assertOk(),
            __('app.booking_title') . ' | Bali Scenic'
        );
    }

    public function test_admin_pages_use_branded_titles_and_the_shared_favicon_links(): void
    {
        $login = $this->get('/admin/login')->assertOk();
        $this->assertBranding($login, 'Admin Sign In | Bali Scenic');

        $admin = User::where('username', 'admin')->firstOrFail();
        $dashboard = $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->assertBranding($dashboard, 'Dashboard | Bali Scenic');
    }

    public function test_supplied_brand_assets_are_grouped_under_the_branding_directory(): void
    {
        foreach ([
            'baliscenic-primary.svg',
            'baliscenic-dark.svg',
            'baliscenic-horizontal.svg',
            'baliscenic-symbol.svg',
            'favicon.svg',
            'baliscenic-intro.lottie',
            'baliscenic-intro-single.lottie',
            'animation/baliscenic-intro.lottie',
        ] as $asset) {
            $path = public_path('assets/branding/' . $asset);
            $this->assertFileExists($path, $asset . ' must be available under public/assets/branding/');
            $this->assertGreaterThan(0, filesize($path), $asset . ' must not be empty');
        }

        foreach ([
            'baliscenic-primary.svg',
            'baliscenic-dark.svg',
            'baliscenic-horizontal.svg',
            'baliscenic-symbol.svg',
            'favicon.svg',
        ] as $asset) {
            $svg = file_get_contents(public_path('assets/branding/' . $asset));
            $this->assertStringNotContainsString('<rect', $svg, $asset . ' must keep a transparent background');
            $this->assertStringNotContainsString('#C59B27', strtoupper($svg), $asset . ' must not introduce gold');
        }

        $manifest = json_decode(
            file_get_contents(public_path('site.webmanifest')),
            true,
            flags: JSON_THROW_ON_ERROR
        );
        $this->assertSame('#123C24', $manifest['theme_color']);
        $this->assertSame('#F0EBE3', $manifest['background_color']);
        $this->assertSame(['/assets/branding/favicon.svg'], array_column($manifest['icons'], 'src'));
        $this->assertSame('image/svg+xml', $manifest['icons'][0]['type']);
    }

    #[RequiresPhpExtension('zip')]
    public function test_welcome_lottie_has_one_wordmark_and_one_emblem_sequence(): void
    {
        $archive = new \ZipArchive();
        $this->assertSame(true, $archive->open(public_path('assets/branding/baliscenic-intro-single.lottie')));
        $animationSource = $archive->getFromName('animations/animation.json');
        $archive->close();

        $this->assertIsString($animationSource);
        $animation = json_decode($animationSource, true, flags: JSON_THROW_ON_ERROR);
        $layers = $animation['layers'];
        $wordmarkLayers = array_filter($layers, static fn (array $layer): bool =>
            ($layer['nm'] ?? null) === 'Group 1'
            && in_array('07 · Wordmark / reveal', array_column($layer['shapes'] ?? [], 'nm'), true)
        );
        $emblemPieces = array_filter($layers, static fn (array $layer): bool =>
            preg_match('/^0[1-6] · /u', $layer['nm'] ?? '') === 1
        );

        $this->assertCount(9, $layers);
        $this->assertCount(1, $wordmarkLayers);
        $this->assertCount(6, $emblemPieces);
        $this->assertCount(0, array_filter($layers, static fn (array $layer): bool => ($layer['ty'] ?? null) === 5));
    }

    public function test_homepage_plays_the_welcome_lottie_over_a_solid_background_without_a_static_hero_logo(): void
    {
        $response = $this->get('/')->assertOk();
        $content = $response->getContent();
        $introPosition = strpos($content, 'data-welcome-intro');
        $heroPosition = strpos($content, '<section class="hp-hero"');
        $introEndPosition = strpos($content, '</div>', $introPosition);
        $heroEndPosition = strpos($content, '</section>', $heroPosition);
        $introMarkup = substr($content, $introPosition, $introEndPosition - $introPosition);
        $heroMarkup = substr($content, $heroPosition, $heroEndPosition - $heroPosition);

        $this->assertNotFalse($introPosition);
        $this->assertNotFalse($heroPosition);
        $this->assertNotFalse($introEndPosition);
        $this->assertNotFalse($heroEndPosition);
        $this->assertLessThan($heroPosition, $introPosition);
        $this->assertStringContainsString('data-welcome-intro-canvas', $introMarkup);
        $this->assertStringContainsString('data-src="' . asset('assets/branding/baliscenic-intro-single.lottie') . '"', $introMarkup);
        $this->assertStringNotContainsString('welcome-intro-background', $introMarkup);
        $homeCss = file_get_contents(public_path('css/home.css'));
        $this->assertStringContainsString('--bs-intro-surface: #17452F;', $homeCss);
        $this->assertStringContainsString('background: var(--bs-intro-surface);', $homeCss);
        $this->assertStringNotContainsString('welcome-intro__static', $introMarkup);
        $this->assertStringContainsString('class="welcome-intro__logo"', $introMarkup);
        $this->assertStringContainsString('src="' . asset('assets/branding/baliscenic-dark.svg') . '"', $introMarkup);
        $this->assertStringContainsString('html.welcome-intro-playing .welcome-intro__logo { visibility: hidden; }', $homeCss);
        $this->assertStringNotContainsString('data-homepage-brand', $heroMarkup);
        $this->assertStringNotContainsString('baliscenic-dark.svg', $heroMarkup);
        $this->assertStringContainsString(asset('images/home-hero-coastal-landscape.webp'), $heroMarkup);
        $this->assertStringContainsString('id="home-title"', $heroMarkup);
        $this->assertStringContainsString('class="hp-hero-content"', $heroMarkup);
        $pendingBootstrap = strpos($content, "classList.add('welcome-intro-pending')");
        $homeStylesheet = strpos($content, asset('css/home.css'));
        $this->assertNotFalse($pendingBootstrap);
        $this->assertNotFalse($homeStylesheet);
        $this->assertLessThan($homeStylesheet, $pendingBootstrap);

        $this->get('/about')
            ->assertOk()
            ->assertDontSee('data-welcome-intro-canvas', false)
            ->assertDontSee('baliscenic-intro-single.lottie', false);
    }

    public function test_homepage_preloads_its_hero_image_and_omits_the_scroll_prompt(): void
    {
        $response = $this->get('/')->assertOk();
        $content = $response->getContent();

        $response->assertSee(
            '<link rel="preload" as="image" href="' . asset('images/home-hero-coastal-landscape.webp') . '"',
            false
        );
        $this->assertStringContainsString('id="home-title"', $content);
        $this->assertStringNotContainsString('hp-hero-scroll', $content);
        $this->assertStringNotContainsString('Scroll for Discover', $content);
        $this->assertStringNotContainsString('Scroll to discover', $content);
        $this->assertStringNotContainsString('Gulir untuk menjelajah', $content);
    }

    public function test_homepage_scroll_prompt_is_absent_in_each_supported_locale(): void
    {
        foreach (['en', 'id'] as $locale) {
            $content = $this->withSession(['locale' => $locale])->get('/')->assertOk()->getContent();

            foreach (['Scroll for Discover', 'Scroll to discover', 'Gulir untuk menjelajah', 'hp-hero-scroll'] as $prompt) {
                $this->assertStringNotContainsString($prompt, $content, $locale . ' homepage must not render a scroll prompt');
            }
        }
    }

    public function test_brand_marks_match_their_light_and_dark_surfaces(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('assets/branding/baliscenic-primary.svg', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('assets/branding/baliscenic-dark.svg', false);

        $admin = User::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('assets/branding/baliscenic-dark.svg', false);
    }

    private function assertBranding(TestResponse $response, string $title): void
    {
        $response->assertSee('<title>' . $title . '</title>', false)
            ->assertSee('assets/branding/favicon.svg', false)
            ->assertSee('site.webmanifest', false)
            ->assertDontSee('favicon.ico', false)
            ->assertDontSee('favicon-32.png', false);
    }
}
