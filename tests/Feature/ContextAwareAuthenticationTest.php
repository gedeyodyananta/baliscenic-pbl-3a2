<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ContextAwareAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->customer = User::create([
            'name' => 'Redirect Tester',
            'email' => 'redirect-tester@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->destination = Destination::active()->firstOrFail();
    }

    public function test_auth_pages_show_the_bali_scenic_logo_without_the_tagline(): void
    {
        foreach ([route('login'), route('register')] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('class="auth-brand-logo"', false)
                ->assertSee('assets/branding/baliscenic-primary.svg', false)
                ->assertDontSee('Natural Sanctuaries');
        }
    }

    public function test_login_returns_guest_to_the_destinations_listing(): void
    {
        $this->from(route('destinations.index'))
            ->get(route('login'))
            ->assertOk();

        $this->post(route('login.submit'), [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect(route('destinations.index'));
    }

    public function test_registration_returns_guest_to_the_destination_detail(): void
    {
        $destinationUrl = route('destinations.show', $this->destination->slug);

        $this->from($destinationUrl)
            ->get(route('register'))
            ->assertOk();

        $this->post(route('register.submit'), [
            'name' => 'New Redirect User',
            'email' => 'new-redirect-user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect($destinationUrl);
    }

    public function test_login_returns_guest_to_the_destination_detail(): void
    {
        $destinationUrl = route('destinations.show', $this->destination->slug);

        $this->from($destinationUrl)
            ->get(route('login'))
            ->assertOk();

        $this->post(route('login.submit'), [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect($destinationUrl);
    }

    public function test_login_after_book_now_continues_to_the_selected_booking_form(): void
    {
        $this->get(route('login', ['booking_destination' => $this->destination->slug]))
            ->assertOk();

        $this->post(route('login.submit'), [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect(route('bookings.create', [
            'destination_id' => $this->destination->id,
        ]));

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_guest_book_now_link_preserves_the_destination_slug(): void
    {
        $this->get(route('destinations.show', $this->destination->slug))
            ->assertOk()
            ->assertSee(route('login', [
                'booking_destination' => $this->destination->slug,
            ]));
    }

    public function test_registration_after_book_now_continues_to_the_selected_booking_form(): void
    {
        $this->get(route('login', ['booking_destination' => $this->destination->slug]))
            ->assertOk();
        $this->get(route('register'))->assertOk();

        $this->post(route('register.submit'), [
            'name' => 'New Booking User',
            'email' => 'new-booking-user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('bookings.create', [
            'destination_id' => $this->destination->id,
        ]));

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_authenticated_book_now_opens_the_booking_form_directly(): void
    {
        $this->actingAs($this->customer)
            ->get(route('destinations.show', $this->destination->slug))
            ->assertOk()
            ->assertSee(route('bookings.create', [
                'destination_id' => $this->destination->id,
            ]));

        $this->get(route('bookings.create', [
            'destination_id' => $this->destination->id,
        ]))->assertOk()
            ->assertSee($this->destination->name);
    }

    public function test_inactive_booking_destination_falls_back_to_profile(): void
    {
        $this->get(route('login', ['booking_destination' => $this->destination->slug]))
            ->assertOk();

        $this->destination->update(['is_active' => false]);

        $this->post(route('login.submit'), [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect(route('profile.index'));
    }

    public function test_unknown_booking_destination_keeps_the_profile_default(): void
    {
        $this->get(route('login', ['booking_destination' => 'not-a-destination']))
            ->assertOk();

        $this->post(route('login.submit'), [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect(route('profile.index'));
    }

    public function test_external_intended_url_is_not_used_after_login(): void
    {
        $this->withSession(['url.intended' => 'https://evil.example/phishing'])
            ->post(route('login.submit'), [
                'email' => $this->customer->email,
                'password' => 'password123',
            ])->assertRedirect(route('profile.index'));
    }

    public function test_direct_login_keeps_the_existing_profile_default(): void
    {
        $this->get(route('login'))->assertOk();

        $this->post(route('login.submit'), [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect(route('profile.index'));
    }

    public function test_direct_registration_keeps_the_existing_profile_default(): void
    {
        $this->get(route('register'))->assertOk();

        $this->post(route('register.submit'), [
            'name' => 'Direct Registration User',
            'email' => 'direct-registration@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('profile.index'));

        $profile = $this->get(route('profile.index'))->assertOk()
            ->assertSee('data-site-notice data-type="success"', false)
            ->assertSee('data-dismiss-notice', false);

        $this->assertSame(1, substr_count($profile->getContent(), 'Registration successful!'));
        $this->get(route('profile.index'))->assertOk()->assertDontSee('Registration successful!');
    }

    public function test_logout_shows_one_english_toast_after_redirect_instead_of_a_banner(): void
    {
        $this->actingAs($this->customer)
            ->post(route('logout'))
            ->assertRedirect('/')
            ->assertSessionHas('success', 'You have been signed out.');

        $this->assertGuest();

        $response = $this->get('/')->assertOk()
            ->assertSee('data-site-notice data-type="success"', false)
            ->assertSee('role="status"', false)
            ->assertSee('aria-label="Close notification"', false)
            ->assertDontSee('class="alert alert-success"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'You have been signed out.'));

        $this->get('/')->assertOk()->assertDontSee('You have been signed out.');
    }

    public function test_logout_toast_uses_indonesian_and_is_rendered_once(): void
    {
        $this->withSession(['locale' => 'id'])
            ->actingAs($this->customer)
            ->post(route('logout'))
            ->assertRedirect('/')
            ->assertSessionHas('success', 'Anda telah keluar.');

        $this->assertGuest();

        $response = $this->get('/')->assertOk()
            ->assertSee('data-site-notice data-type="success"', false)
            ->assertSee('aria-label="Tutup notifikasi"', false)
            ->assertDontSee('class="alert alert-success"', false);

        $this->assertSame(1, substr_count($response->getContent(), 'Anda telah keluar.'));

        $this->get('/')->assertOk()->assertDontSee('Anda telah keluar.');
    }
}
