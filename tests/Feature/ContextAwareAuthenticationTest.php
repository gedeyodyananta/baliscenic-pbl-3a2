<?php

namespace Tests\Feature;

use App\Models\Destinasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ContextAwareAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Destinasi $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->customer = User::create([
            'nama' => 'Redirect Tester',
            'email' => 'redirect-tester@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->destination = Destinasi::aktif()->firstOrFail();
    }

    public function test_login_returns_guest_to_the_destinations_listing(): void
    {
        $this->from(route('destinasi.index'))
            ->get(route('login'))
            ->assertOk();

        $this->post(route('login.submit'), [
            'email' => $this->customer->email,
            'password' => 'password123',
        ])->assertRedirect(route('destinasi.index'));
    }

    public function test_registration_returns_guest_to_the_destination_detail(): void
    {
        $destinationUrl = route('destinasi.show', $this->destination->slug);

        $this->from($destinationUrl)
            ->get(route('register'))
            ->assertOk();

        $this->post(route('register.submit'), [
            'nama' => 'New Redirect User',
            'email' => 'new-redirect-user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect($destinationUrl);
    }

    public function test_login_returns_guest_to_the_destination_detail(): void
    {
        $destinationUrl = route('destinasi.show', $this->destination->slug);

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
        ])->assertRedirect(route('pemesanan.create', [
            'destinasi_id' => $this->destination->id,
        ]));

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_guest_book_now_link_preserves_the_destination_slug(): void
    {
        $this->get(route('destinasi.show', $this->destination->slug))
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
            'nama' => 'New Booking User',
            'email' => 'new-booking-user@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('pemesanan.create', [
            'destinasi_id' => $this->destination->id,
        ]));

        $this->assertDatabaseCount('pemesanan', 0);
    }

    public function test_authenticated_book_now_opens_the_booking_form_directly(): void
    {
        $this->actingAs($this->customer)
            ->get(route('destinasi.show', $this->destination->slug))
            ->assertOk()
            ->assertSee(route('pemesanan.create', [
                'destinasi_id' => $this->destination->id,
            ]));

        $this->get(route('pemesanan.create', [
            'destinasi_id' => $this->destination->id,
        ]))->assertOk()
            ->assertSee($this->destination->nama_destinasi);
    }

    public function test_inactive_booking_destination_falls_back_to_profile(): void
    {
        $this->get(route('login', ['booking_destination' => $this->destination->slug]))
            ->assertOk();

        $this->destination->update(['is_aktif' => false]);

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
            'nama' => 'Direct Registration User',
            'email' => 'direct-registration@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('profile.index'));
    }
}
