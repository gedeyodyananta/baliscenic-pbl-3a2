<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Booking;
use App\Models\PaymentAccount;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\RecordsReviewPayment;

    private User $customer;

    private Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->customer = User::create([
            'name' => 'Flow Tester',
            'email' => 'flow@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->destination = Destination::active()->firstOrFail();
    }

    public function test_customer_pages_load(): void
    {
        $this->actingAs($this->customer);

        foreach (['/profile', '/profile/edit', '/profile/bookings', '/profile/change-password', '/notifications'] as $path) {
            $this->get($path)->assertOk("Failed to load {$path}");
        }

        $this->get('/profil')->assertRedirect('/profile')->assertStatus(301);
        $this->get('/profil/edit')->assertRedirect('/profile/edit')->assertStatus(301);
        $this->get('/profil/pemesanan')->assertRedirect('/profile/bookings')->assertStatus(301);
        $this->get('/profil/ganti-password')->assertRedirect('/profile/change-password')->assertStatus(301);
        $this->get('/notifikasi')->assertRedirect('/notifications')->assertStatus(301);
    }

    public function test_ticket_description_uses_the_active_locale_on_detail_and_checkout(): void
    {
        $destination = Destination::active()->available()->firstOrFail();
        $destination->update([
            'ticket_description_en' => 'One visitor on the selected date.',
            'ticket_description_id' => 'Satu pengunjung pada tanggal kunjungan.',
        ]);

        $detail = route('destinations.show', $destination->slug);
        $checkout = route('bookings.create', ['destination_id' => $destination->id]);

        $this->actingAs($this->customer)->withSession(['locale' => 'id']);
        $this->get($detail)->assertOk()->assertSee('Satu pengunjung pada tanggal kunjungan.');
        $this->get($checkout)->assertOk()->assertSee('Satu pengunjung pada tanggal kunjungan.');
        $this->get(route('bookings.create'))->assertOk()
            ->assertSee('data-ticket-description="Satu pengunjung pada tanggal kunjungan."', false);

        $this->withSession(['locale' => 'en']);
        $this->get($detail)->assertOk()->assertSee('One visitor on the selected date.')
            ->assertDontSee('Satu pengunjung pada tanggal kunjungan.');
        $this->get($checkout)->assertOk()->assertSee('One visitor on the selected date.');
    }

    public function test_account_navigation_marks_only_the_current_section_active(): void
    {
        $currentLinks = [
            '/profile' => route('profile.index'),
            '/profile/edit' => route('profile.index'),
            '/profile/bookings' => route('profile.bookings'),
            '/profile/change-password' => route('profile.password'),
            '/notifications' => route('notifications.index'),
        ];

        foreach ($currentLinks as $path => $currentLink) {
            $response = $this->actingAs($this->customer)
                ->get($path)
                ->assertOk();
            preg_match_all(
                '/<a\\b(?=[^>]*class="[^"]*\\busr-nav-active\\b")(?=[^>]*aria-current="page")[^>]*>/s',
                $response->getContent(),
                $activeLinks
            );

            $this->assertCount(1, $activeLinks[0], "Expected one active account link on {$path}");
            $this->assertStringContainsString('href="' . $currentLink . '"', $activeLinks[0][0]);
        }
    }

    public function test_booking_form_loads_with_destination(): void
    {
        $this->actingAs($this->customer)
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk()
            ->assertSee($this->destination->name);
    }

    public function test_booking_destination_card_uses_the_shared_card_image_resolver(): void
    {
        Storage::fake('public');
        $coverPath = 'destination-covers/booking-card-cover.webp';
        Storage::disk('public')->put($coverPath, 'image');
        $this->destination->update(['cover_image' => $coverPath]);

        $imageUrl = asset('storage/' . $coverPath);
        $response = $this->actingAs($this->customer)
            ->get(route('bookings.create', ['destination_id' => $this->destination->id]))
            ->assertOk();

        $this->assertMatchesRegularExpression(
            '/<img\\b(?=[^>]*class="[^"]*\\bbooking-flow__destination-image\\b")(?=[^>]*src="' . preg_quote($imageUrl, '/') . '")[^>]*>/s',
            $response->getContent()
        );
    }

    public function test_booking_visit_date_keeps_its_native_type_and_validation_constraints(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-03-10 16:00:00', 'UTC'));
        $response = $this->actingAs($this->customer)
            ->get(route('bookings.create', ['destination_id' => $this->destination->id]))
            ->assertOk();

        $response->assertSee(
            'type="date" id="visit_date" name="visit_date" class="bk-input" value="" min="2026-03-11" required onchange=',
            false
        );
    }

    public function test_booking_rejects_the_previous_bali_date_at_local_midnight(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-03-10 16:00:00', 'UTC'));
        $data = [
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'phone' => '081234567890',
            'email' => $this->customer->email,
            'ticket_quantity' => 1,
            'terms' => '1',
        ];

        $this->actingAs($this->customer)
            ->post(route('bookings.store'), $data + ['visit_date' => '2026-03-10'])
            ->assertSessionHasErrors('visit_date');

        $this->post(route('bookings.store'), $data + ['visit_date' => '2026-03-11'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->customer->id,
            'visit_date' => '2026-03-11 00:00:00',
            'payment_deadline' => '2026-03-11 16:00:00',
        ]);
    }

    public function test_checkout_uses_the_account_email_and_keeps_contact_edits_on_the_booking(): void
    {
        $this->actingAs($this->customer);
        $profile = $this->customer->fresh()->getRawOriginal();
        $this->get(route('bookings.create'))->assertOk()
            ->assertSee('value="'.$this->customer->name.'"', false)
            ->assertSeeText('Account email')
            ->assertSeeText($this->customer->email)
            ->assertDontSee('name="email"', false);
        $this->withSession(['locale' => 'id'])->get(route('bookings.create'))->assertOk()
            ->assertSeeText('Email akun');

        $data = [
            'destination_id' => $this->destination->id,
            'customer_name' => 'Booking Contact',
            'phone' => '081234567890',
            'address' => 'Booking-only address',
            'ticket_quantity' => 1,
            'visit_date' => \App\Support\BaliTime::today(),
            'terms' => '1',
        ];
        foreach ([[], ['email' => ['another@example.test']]] as $extra) {
            $this->post(route('bookings.store'), $data + $extra)->assertSessionHasNoErrors();
        }

        $bookings = $this->customer->bookings()->get();
        $this->assertCount(2, $bookings);
        foreach ($bookings as $booking) {
            $this->assertSame($this->customer->email, $booking->email);
            $this->assertSame('Booking Contact', $booking->customer_name);
            $this->assertSame('081234567890', $booking->phone);
            $this->assertSame('Booking-only address', $booking->address);
        }
        $this->assertSame($profile, $this->customer->fresh()->getRawOriginal());
    }

    public function test_checkout_cannot_substitute_a_submitted_email_for_a_missing_account_email(): void
    {
        $this->customer->update(['email' => null]);
        $this->actingAs($this->customer)->postJson(route('bookings.store'), [
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'phone' => '081234567890',
            'email' => 'another@example.test',
            'ticket_quantity' => 1,
            'visit_date' => \App\Support\BaliTime::today(),
            'terms' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors('account_email');
        $this->assertSame(0, $this->customer->bookings()->count());
    }

    public function test_booking_keeps_the_destination_card_cover_without_a_summary_thumbnail(): void
    {
        Storage::fake('public');
        $coverPath = 'destination-covers/order-summary-cover.webp';
        Storage::disk('public')->put($coverPath, 'image');
        $this->destination->update(['cover_image' => $coverPath]);
        $this->destination->photos()->delete();

        $response = $this->actingAs($this->customer)
            ->get(route('bookings.create', ['destination_id' => $this->destination->id]))
            ->assertOk()
            ->assertDontSee('booking-flow__summary-thumb', false);

        $imageUrl = asset('storage/' . $coverPath);
        $this->assertMatchesRegularExpression(
            '/<img\b(?=[^>]*class="[^"]*\bbooking-flow__destination-image\b")(?=[^>]*src="' . preg_quote($imageUrl, '/') . '")[^>]*>/s',
            $response->getContent()
        );
    }

    public function test_booking_order_summary_has_no_thumbnail_slot_without_an_image(): void
    {
        $this->destination->update([
            'cover_image' => null,
            'slug' => 'booking-summary-no-image',
        ]);
        $this->destination->photos()->delete();

        $this->actingAs($this->customer)
            ->get(route('bookings.create', ['destination_id' => $this->destination->id]))
            ->assertOk()
            ->assertDontSee('booking-flow__summary-thumb', false);
    }

    public function test_booking_quantity_controls_reflect_the_minimum_and_maximum(): void
    {
        $response = $this->actingAs($this->customer)
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk();

        $this->assertMatchesRegularExpression(
            '/<button\\b(?=[^>]*id="decreaseTicketQuantity")(?=[^>]*disabled)[^>]*>/',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<input\\b(?=[^>]*id="ticket_quantity")(?=[^>]*min="1")(?=[^>]*max="20")[^>]*>/',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<button\\b(?=[^>]*id="increaseTicketQuantity")[^>]*>/',
            $response->getContent()
        );

        $response = $this->withSession(['_old_input' => ['ticket_quantity' => 1]])
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk();

        $this->assertMatchesRegularExpression(
            '/<button\\b(?=[^>]*id="decreaseTicketQuantity")(?=[^>]*disabled)[^>]*>/',
            $response->getContent()
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<button\\b(?=[^>]*id="increaseTicketQuantity")(?=[^>]*disabled)[^>]*>/',
            $response->getContent()
        );

        $response = $this->withSession(['_old_input' => ['ticket_quantity' => 20]])
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk();

        $this->assertMatchesRegularExpression(
            '/<button\\b(?=[^>]*id="increaseTicketQuantity")(?=[^>]*disabled)[^>]*>/',
            $response->getContent()
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<button\\b(?=[^>]*id="decreaseTicketQuantity")(?=[^>]*disabled)[^>]*>/',
            $response->getContent()
        );
    }

    public function test_booking_quantity_validation_matches_the_control_boundaries(): void
    {
        $this->actingAs($this->customer);
        $bookingDetails = [
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $this->customer->email,
            'visit_date' => now()->addDays(3)->toDateString(),
            'terms' => '1',
        ];

        foreach ([1, 20] as $quantity) {
            $this->post('/pesan', $bookingDetails + ['ticket_quantity' => $quantity])
                ->assertSessionHasNoErrors();
        }

        foreach ([0, 21] as $quantity) {
            $this->post('/pesan', $bookingDetails + ['ticket_quantity' => $quantity])
                ->assertSessionHasErrors('ticket_quantity');
        }

        $this->assertDatabaseCount('bookings', 2);
        $this->assertDatabaseHas('bookings', ['ticket_quantity' => 1]);
        $this->assertDatabaseHas('bookings', ['ticket_quantity' => 20]);
    }

    public function test_booking_form_shows_progress_and_pricing_without_platform_fees(): void
    {
        $this->actingAs($this->customer)
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk()
            ->assertSee('id="booking-progress"', false)
            ->assertSee('id="summaryTotal"', false)
            ->assertSee($this->destination->localizedName())
            ->assertDontSee('Platform fee')
            ->assertDontSee('Biaya platform');
    }

    public function test_booking_progress_and_section_headings_omit_leading_numbers(): void
    {
        $this->actingAs($this->customer)
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk()
            ->assertSee('class="booking-progress__label">Booking</span>', false)
            ->assertSee('class="booking-progress__label">Payment</span>', false)
            ->assertSee('class="booking-progress__label">E-ticket</span>', false)
            ->assertDontSee('class="booking-flow__section-index"', false)
            ->assertSee('id="booking-destination-title">Destination</h2>', false)
            ->assertSee('id="booking-visit-title">Visit details</h2>', false)
            ->assertSee('id="booking-visitor-title">Visitor details</h2>', false);
    }

    public function test_booking_and_payment_progress_expose_localized_step_states(): void
    {
        $booking = $this->makeBooking();
        $this->actingAs($this->customer);

        foreach ([
            'en' => ['Booking', 'Payment', 'E-ticket', 'In progress', 'Upcoming', 'Completed'],
            'id' => ['Pemesanan', 'Pembayaran', 'E-ticket', 'Sedang berlangsung', 'Belum dimulai', 'Selesai'],
        ] as $locale => [$bookingStep, $paymentStep, $ticketStep, $current, $upcoming, $complete]) {
            $this->withSession(['locale' => $locale])->get(route('bookings.create'))
                ->assertOk()
                ->assertSeeTextInOrder([$bookingStep, $current, $paymentStep, $upcoming, $ticketStep, $upcoming]);

            $response = $this->get(route('bookings.show', $booking->booking_code))->assertOk();
            $response->assertSeeTextInOrder([$bookingStep, $complete, $paymentStep, $current, $ticketStep, $upcoming]);
            $this->assertSame(1, substr_count($response->getContent(), 'aria-current="step"'));
        }
    }

    public function test_closed_bookings_have_terminal_status_and_no_current_or_payable_step(): void
    {
        $this->actingAs($this->customer);

        foreach ([
            Booking::STATUS_CANCELLED => ['Cancelled', 'Dibatalkan', 'fa-circle-xmark'],
            Booking::STATUS_EXPIRED => ['Expired', 'Kedaluwarsa', 'fa-hourglass-end'],
        ] as $status => [$english, $indonesian, $icon]) {
            $booking = $this->makeBooking();
            $booking->update(['status' => $status]);

            foreach (['en' => [$english, 'Ended'], 'id' => [$indonesian, 'Berakhir']] as $locale => [$label, $ended]) {
                $response = $this->withSession(['locale' => $locale])
                    ->get(route('bookings.show', $booking->booking_code))
                    ->assertOk()
                    ->assertSee('id="payment-status"', false)
                    ->assertSee($icon, false)
                    ->assertSeeText($label)
                    ->assertSeeText($ended)
                    ->assertDontSee('aria-current="step"', false)
                    ->assertDontSee('id="payWithMidtrans"', false)
                    ->assertDontSee('id="download-ticket"', false);

                $this->assertSame(2, substr_count($response->getContent(), 'booking-progress__item--ended'));
            }
        }
    }

    public function test_booking_page_uses_only_the_shared_floating_navigation(): void
    {
        $this->actingAs($this->customer)
            ->get('/pesan?destination_id='.$this->destination->id)
            ->assertOk()
            ->assertSee('class="public-navigation-page page-booking page-booking--create"', false)
            ->assertSee('class="public-site-header header-transparent"', false)
            ->assertSee('data-tone="forest"', false)
            ->assertSee('id="homeNavigationTrigger"', false)
            ->assertSee('id="homeNavigationPanel"', false)
            ->assertSee('class="bs-footer bs-footer--compact"', false)
            ->assertDontSee('bs-footer__compact-wordmark', false)
            ->assertSee('class="bs-footer__compact-copyright"', false)
            ->assertDontSee('bs-footer__brand-statement', false)
            ->assertDontSee('class="container navbar"', false)
            ->assertDontSee('id="navMenu"', false)
            ->assertDontSee('class="logo-container"', false)
            ->assertDontSee('id="langDropdown"', false)
            ->assertDontSee('id="langDropdownBtn"', false)
            ->assertSee('class="home-navigation-languages"', false)
            ->assertSee('data-locale="en"', false)
            ->assertSee('data-locale="id"', false)
            ->assertDontSee('class="nav-signin-wrap"', false);
    }

    public function test_pending_booking_shows_payment_status_without_ticket_print_controls_or_platform_fees(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('id="payment-status"', false)
            ->assertSee('class="booking-status-badge"', false)
            ->assertSeeText('Awaiting payment')
            ->assertSee('id="payWithMidtrans"', false)
            ->assertDontSee('id="print-ticket"', false)
            ->assertDontSee('OFFICIAL ENTRY PASS')
            ->assertDontSee('Platform fee')
            ->assertDontSee('Biaya platform');

        $this->get(route('profile.bookings'))
            ->assertOk()
            ->assertSee('class="booking-status-badge"', false)
            ->assertSeeText('Awaiting payment');
    }

    public function test_payment_page_uses_the_dot_navigation_and_shows_payment_instructions(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('class="public-navigation-page page-booking page-booking--show page-payment"', false)
            ->assertSee('id="homeNavigationTrigger"', false)
            ->assertDontSee('id="langDropdownBtn"', false)
            ->assertSee('class="home-navigation-languages"', false)
            ->assertSee('data-locale="en"', false)
            ->assertSee('data-locale="id"', false)
            ->assertSee('class="bs-footer bs-footer--compact"', false)
            ->assertDontSee('bs-footer__compact-wordmark', false)
            ->assertSee('class="bs-footer__compact-copyright"', false)
            ->assertDontSee('bs-footer__brand-statement', false)
            ->assertDontSee('class="container navbar"', false)
            ->assertDontSee('id="navMenu"', false)
            ->assertSeeInOrder(['id="payment-deadline"', 'id="payWithMidtrans"', 'data-payment-feedback', 'id="payment-summary-title"'], false)
            ->assertSee('data-payment-support', false)
            ->assertSee('id="payment-instructions"', false)
            ->assertSee('data-site-notices', false);
    }

    public function test_payment_summary_uses_destination_cover_when_gallery_is_empty(): void
    {
        Storage::fake('public');
        $coverPath = 'destination-covers/payment-cover.webp';
        Storage::disk('public')->put($coverPath, 'image');
        $this->destination->update(['cover_image' => $coverPath]);
        $this->destination->photos()->delete();

        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('src="' . asset('storage/' . $coverPath) . '"', false);
    }

    public function test_payment_summary_uses_local_destination_image_when_cover_and_gallery_are_missing(): void
    {
        $this->destination = Destination::where('slug', 'air-terjun-sekumpul')->firstOrFail();
        $this->destination->update(['cover_image' => null]);
        $this->destination->photos()->delete();

        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('src="' . asset('images/destinations/twin-waterfalls.webp') . '"', false);
    }

    public function test_payment_summary_uses_gallery_image_after_cover_and_local_image_are_missing(): void
    {
        $this->destination->update([
            'cover_image' => null,
            'slug' => 'payment-summary-gallery-fallback',
        ]);
        $this->destination->photos()->delete();
        $this->destination->photos()->create([
            'image_path' => 'images/destinations/twin-waterfalls.webp',
            'sort_order' => 0,
        ]);

        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('src="' . asset('images/destinations/twin-waterfalls.webp') . '"', false);
    }

    public function test_payment_summary_renders_a_neutral_thumbnail_when_destination_has_no_image(): void
    {
        $this->destination->update([
            'cover_image' => null,
            'slug' => 'payment-summary-no-image',
        ]);
        $this->destination->photos()->delete();

        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('booking-flow__summary-thumb--fallback', false);
    }

    public function test_payment_page_shows_server_reported_pending_status_without_claiming_success(): void
    {
        $booking = $this->makeBooking();
        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-PENDING-' . $booking->booking_code,
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
            'transaction_status' => 'pending',
        ]);

        $this->actingAs($this->customer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('Payment pending confirmation')
            ->assertSee('Midtrans has marked this payment as pending.')
            ->assertSee('id="payWithMidtrans"', false)
            ->assertDontSee('data-site-notice data-type="success"', false)
            ->assertDontSee('id="download-ticket"', false);
    }

    public function test_customer_can_create_booking(): void
    {
        $this->actingAs($this->customer);

        $response = $this->post('/pesan', [
            'destination_id' => $this->destination->id,
            'customer_name' => 'Flow Tester',
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => 'flow@example.com',
            'visit_date' => now()->addDays(3)->toDateString(),
            'ticket_quantity' => 2,
            'terms' => '1',
        ]);

        $booking = Booking::firstOrFail();

        $response->assertRedirect(route('bookings.show', $booking->booking_code));
        $this->assertSame($this->customer->id, $booking->user_id);
        $this->assertSame($this->destination->id, $booking->destination_id);
        $this->assertSame(2, $booking->ticket_quantity);
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->status);

        $paymentPage = $this->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee($booking->booking_code)
            ->assertSee('booking-flow__intro-code', false)
            ->assertSee('booking-flow__intro-created', false)
            ->assertSee('data-site-notice data-type="success"', false)
            ->assertSee('Booking created successfully!')
            ->assertSee('Complete your payment to confirm your reservation and receive your e-ticket.')
            ->assertSee('aria-label="Close notification"', false)
            ->assertDontSee('class="alert alert-success"', false);

        $this->assertSame(1, substr_count($paymentPage->getContent(), 'data-site-notice data-type="success"'));
        $this->assertSame(1, substr_count($paymentPage->getContent(), 'Booking created successfully!'));

        $this->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertDontSee('Booking created successfully!');
    }

    public function test_booking_creation_toast_uses_indonesian_copy(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'id']);

        $response = $this->post('/pesan', [
            'destination_id' => $this->destination->id,
            'customer_name' => 'Flow Tester',
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => 'flow@example.com',
            'visit_date' => now()->addDays(3)->toDateString(),
            'ticket_quantity' => 1,
            'terms' => '1',
        ]);

        $booking = Booking::firstOrFail();
        $response->assertRedirect(route('bookings.show', $booking->booking_code));

        $this->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('booking-flow__intro-code', false)
            ->assertSee('booking-flow__intro-created', false)
            ->assertSee('Kode pemesanan:')
            ->assertSee('Dibuat')
            ->assertSee('WITA')
            ->assertSee('Pemesanan berhasil dibuat!')
            ->assertSee('Selesaikan pembayaran untuk mengonfirmasi reservasi dan menerima e-tiket.')
            ->assertSee('aria-label="Tutup notifikasi"', false)
            ->assertDontSee('class="alert alert-success"', false);
    }


    public function test_customer_can_review_a_completed_booking(): void
    {
        $booking = $this->makeBooking();
        $booking->update([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => now('Asia/Makassar')->subDay()->toDateString(),
        ]);

        $this->recordReviewPayment($booking);
        $this->actingAs($this->customer)
            ->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee($booking->booking_code);

        $this->post(route('reviews.store'), [
            'booking_id' => $booking->id,
            'rating' => 5,
            'website_rating' => 4,
            'comment' => 'A beautiful destination and an easy booking process.',
        ])
            ->assertRedirect(route('profile.bookings'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $booking->id,
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'status' => \App\Models\Review::STATUS_APPROVED,
        ]);
    }

    public function test_customer_can_cancel_a_waiting_booking(): void
    {
        $booking = $this->makeBooking();

        $this->actingAs($this->customer)
            ->post(route('bookings.cancel', $booking->booking_code))
            ->assertRedirect(route('profile.bookings'));

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);
    }

    public function test_temporarily_closed_destination_is_visible_but_rejects_bookings(): void
    {
        $this->destination->update([
            'availability_status' => Destination::AVAILABILITY_TEMPORARILY_CLOSED,
        ]);

        $this->get('/destinations/' . $this->destination->slug)
            ->assertOk()
            ->assertSee(__('app.availability_temporarily_closed'));

        $this->actingAs($this->customer)
            ->get(route('bookings.create', ['destination_id' => $this->destination->id]))
            ->assertRedirect(route('destinations.show', $this->destination->slug));

        $this->actingAs($this->customer)
            ->post(route('bookings.store'), [
                'destination_id' => $this->destination->id,
                'customer_name' => $this->customer->name,
                'phone' => '081234567890',
                'email' => $this->customer->email,
                'visit_date' => now()->addDays(2)->toDateString(),
                'ticket_quantity' => 1,
                'terms' => '1',
            ])
            ->assertSessionHasErrors('destination_id');
    }

    public function test_checkout_requires_terms_acceptance_and_legal_pages_load(): void
    {
        $this->actingAs($this->customer)
            ->post(route('bookings.store'), [
                'destination_id' => $this->destination->id,
                'customer_name' => $this->customer->name,
                'phone' => '081234567890',
                'visit_date' => now()->addDays(2)->toDateString(),
                'ticket_quantity' => 1,
            ])
            ->assertSessionHasErrors('terms');

        $this->get(route('terms'))->assertOk()->assertSee('Travel & Booking Terms');
        $this->get(route('privacy'))->assertOk()->assertSee('Privacy Policy');
        $this->withSession(['locale' => 'id'])->get(route('terms'))->assertOk()->assertSee('Ketentuan Perjalanan');
        $this->withSession(['locale' => 'id'])->get(route('privacy'))->assertOk()->assertSee('Kebijakan Privasi');
    }

    public function test_checkout_validates_and_preserves_local_and_international_phone_numbers(): void
    {
        $this->actingAs($this->customer);
        $data = [
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'ticket_quantity' => 1,
            'visit_date' => \App\Support\BaliTime::today(),
            'terms' => '1',
        ];

        $validNumbers = ['081234567890', '6281234567891', '+6281234567892', '+442079460958'];
        foreach ($validNumbers as $phone) {
            $this->post(route('bookings.store'), $data + ['phone' => $phone])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('bookings', ['user_id' => $this->customer->id, 'phone' => $phone]);
        }

        foreach (['+9991234', '081234ABC', '0812-3456-7890', '0812+34567890', '081234', '+6212345678901234', ' 081234567890 '] as $phone) {
            $this->withSession(['locale' => 'id'])->postJson(route('bookings.store'), $data + ['phone' => $phone])
                ->assertUnprocessable()
                ->assertJsonPath('errors.phone.0', __('app.phone_invalid', [], 'id'));
        }
        $this->assertSame(count($validNumbers), $this->customer->bookings()->count());
    }

    private function makeBooking(): Booking
    {
        return Booking::create([
            'booking_code' => Booking::generateCode(),
            'user_id' => $this->customer->id,
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $this->customer->email,
            'visit_date' => now()->addDays(2)->toDateString(),
            'ticket_quantity' => 1,
            'total_amount' => $this->destination->ticket_price,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
            'payment_deadline' => now()->addDay(),
        ]);
    }
}
