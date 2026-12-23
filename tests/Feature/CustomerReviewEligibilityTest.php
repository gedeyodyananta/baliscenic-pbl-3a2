<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\Review;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerReviewEligibilityTest extends TestCase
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
            'name' => 'Review Tester',
            'email' => 'review-tester@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->destination = Destination::active()->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_account_routes_share_the_profile_shell_and_heading_hierarchy(): void
    {
        $this->freezeAt('2026-03-12 17:00:00');
        $booking = $this->makeBooking([
            'booking_code' => 'BS-SHARED-ACCT',
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);

        $pages = [
            'profile' => route('profile.index'),
            'edit profile' => route('profile.edit'),
            'my bookings' => route('profile.bookings'),
            'change password' => route('profile.password'),
            'review submission' => route('reviews.create', ['booking_code' => $booking->booking_code]),
            'notifications' => route('notifications.index'),
        ];

        $this->actingAs($this->customer);

        foreach ($pages as $name => $url) {
            $response = $this->get($url)->assertOk();
            $html = $response->getContent();

            $this->assertStringContainsString('usr-account-page', $html, "{$name} must use the shared account page shell.");
            $this->assertSame(1, substr_count($html, 'class="usr-sidebar"'), "{$name} must include the shared account navigation.");
            $this->assertSame(1, preg_match_all('/<h1\\b/', $html), "{$name} must have one page-level heading.");

            if ($name !== 'profile') {
                $this->assertStringContainsString('class="usr-account-page-heading"', $html, "{$name} must use the shared account heading.");
            }
        }
    }

    public function test_bookings_page_does_not_repeat_its_page_title_inside_the_list_card(): void
    {
        $response = $this->actingAs($this->customer)->get(route('profile.bookings'))->assertOk();

        $this->assertStringContainsString('class="usr-account-page-heading"', $response->getContent());
        $this->assertStringNotContainsString('id="usr-bookings-title"', $response->getContent());
    }

    public function test_review_submission_uses_the_shared_account_shell_for_eligible_and_empty_states(): void
    {
        $this->freezeAt('2026-03-12 17:00:00');
        $booking = $this->makeBooking([
            'booking_code' => 'BS-REVIEW-SHELL',
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);

        $this->actingAs($this->customer)
            ->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee('usr-account-page', false)
            ->assertSee('class="usr-sidebar"', false)
            ->assertSee('class="usr-account-page-heading"', false)
            ->assertSee('class="usr-card usr-review-card"', false);

        $this->get(route('reviews.create'))
            ->assertOk()
            ->assertSee('usr-account-page', false)
            ->assertSee('class="usr-sidebar"', false)
            ->assertSee('class="usr-card usr-review-card"', false);
    }

    public function test_review_is_unavailable_one_second_before_the_visit_date_in_bali(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-03-10 15:59:59', 'UTC'));
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);

        $this->assertFalse($booking->canReview());

        $this->actingAs($this->customer)
            ->from(route('profile.bookings'))
            ->post(route('reviews.store'), [
                'booking_id' => $booking->id,
                'rating' => 5,
                'website_rating' => 4,
                'comment' => 'A visit review.',
            ])
            ->assertRedirect(route('profile.bookings'))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('reviews', ['booking_id' => $booking->id]);
    }

    public function test_review_becomes_available_at_midnight_on_the_visit_date_in_bali(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-03-10 16:00:00', 'UTC'));
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);

        $this->assertTrue($booking->canReview());

        $this->actingAs($this->customer)
            ->get(route('reviews.create'))
            ->assertViewHas('reviewableBookings', fn ($bookings) => $bookings->contains($booking));

        $this->actingAs($this->customer)
            ->post(route('reviews.store'), [
                'booking_id' => $booking->id,
                'rating' => 5,
                'website_rating' => 4,
                'comment' => 'A visit review.',
            ])
            ->assertRedirect(route('profile.bookings'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', ['booking_id' => $booking->id]);
    }

    public function test_review_remains_available_after_the_visit_date(): void
    {
        $this->freezeAt('2026-03-12 17:00:00');
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);

        $this->assertTrue($booking->canReview());

        $this->actingAs($this->customer)
            ->post(route('reviews.store'), [
                'booking_id' => $booking->id,
                'rating' => 4,
                'website_rating' => 4,
                'comment' => 'A visit review.',
            ])
            ->assertRedirect(route('profile.bookings'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', ['booking_id' => $booking->id]);
    }

    public function test_another_customer_cannot_submit_a_review_for_the_booking(): void
    {
        $this->freezeAt('2026-03-12 17:00:00');
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);
        $otherCustomer = User::create([
            'name' => 'Other Customer',
            'email' => 'other-customer@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($otherCustomer)
            ->post(route('reviews.store'), [
                'booking_id' => $booking->id,
                'rating' => 5,
                'website_rating' => 4,
                'comment' => 'A visit review.',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('reviews', ['booking_id' => $booking->id]);
    }

    public function test_duplicate_review_submissions_create_only_one_review(): void
    {
        $this->freezeAt('2026-03-12 17:00:00');
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);
        $this->actingAs($this->customer);
        $payload = ['booking_id' => $booking->id, 'rating' => 5, 'website_rating' => 4, 'comment' => 'A visit review.'];

        $this->post(route('reviews.store'), $payload)
            ->assertSessionHas('success');

        $this->from(route('profile.bookings'))
            ->post(route('reviews.store'), $payload)
            ->assertRedirect(route('profile.bookings'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_cancelled_and_refunded_bookings_cannot_be_reviewed(): void
    {
        $this->freezeAt('2026-03-12 17:00:00');
        $bookings = [
            $this->makeBooking([
                'status' => Booking::STATUS_CANCELLED,
                'visit_date' => '2026-03-11',
            ]),
            $this->makeBooking([
                'status' => Booking::STATUS_COMPLETED,
                'visit_date' => '2026-03-11',
                'refund_issued' => true,
            ]),
            $this->makeBooking([
                'status' => Booking::STATUS_PAID,
                'visit_date' => '2026-03-11',
                'refunded_at' => '2026-03-12 12:00:00',
            ]),
        ];

        foreach ($bookings as $booking) {
            $this->assertFalse($booking->canReview());

            $this->actingAs($this->customer)
                ->from(route('profile.bookings'))
                ->post(route('reviews.store'), [
                    'booking_id' => $booking->id,
                    'rating' => 5,
                    'website_rating' => 4,
                    'comment' => 'A visit review.',
                ])
                ->assertRedirect(route('profile.bookings'))
                ->assertSessionHas('error');

            $this->assertDatabaseMissing('reviews', ['booking_id' => $booking->id]);
        }
    }

    public function test_bookings_page_shows_upcoming_eligible_and_submitted_review_states(): void
    {
        $this->freezeAt('2026-03-10 10:00:00');
        $upcomingBooking = $this->makeBooking([
            'booking_code' => 'BALI-UPCOMING',
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);
        $eligibleBooking = $this->makeBooking([
            'booking_code' => 'BALI-ELIGIBLE',
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-10',
        ]);
        PaymentAttempt::create([
            'booking_id' => $eligibleBooking->id,
            'order_id' => 'ORDER-' . $eligibleBooking->booking_code,
            'gross_amount' => $eligibleBooking->total_amount,
            'transaction_id' => 'verified-' . $eligibleBooking->booking_code,
            'status' => 'paid',
        ]);
        $submittedBooking = $this->makeBooking([
            'booking_code' => 'BALI-SUBMITTED',
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-09',
        ], verified: false);
        $submittedBooking->review()->create([
            'destination_id' => $this->destination->id,
            'rating' => 5,
            'comment' => 'A memorable visit.',
            'status' => Review::STATUS_PENDING,
        ]);

        $this->actingAs($this->customer)
            ->get(route('profile.bookings'))
            ->assertOk()
            ->assertSee(__('app.review_unavailable_until_visit'))
            ->assertSee(__('app.booking_write_review'))
            ->assertSee(__('app.review_already_submitted'))
            ->assertSee(__('app.booking_view_ticket'))
            ->assertSee(__('app.booking_view_details'))
            ->assertSee('Rp ' . number_format($eligibleBooking->total_amount, 0, ',', '.'), false)
            ->assertSee(route('reviews.create', ['booking_code' => $eligibleBooking->booking_code]), false)
            ->assertDontSee(route('reviews.create', ['booking_code' => $upcomingBooking->booking_code]), false)
            ->assertDontSee(route('reviews.create', ['booking_code' => $submittedBooking->booking_code]), false);
    }

    public function test_direct_review_link_explains_when_a_visit_is_still_upcoming(): void
    {
        $this->freezeAt('2026-03-10 10:00:00');
        $booking = $this->makeBooking([
            'booking_code' => 'BALI-UPCOMING',
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);

        $this->actingAs($this->customer)
            ->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee(__('app.review_unavailable_until_visit'))
            ->assertDontSee('type="radio" name="rating"', false);
    }

    public function test_profile_update_returns_a_localized_success_message(): void
    {
        $this->actingAs($this->customer)
            ->post(route('profile.update'), ['name' => 'Updated Customer'])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHas('success', __('app.account_profile_updated'));

        $this->get(route('profile.index'))
            ->assertOk()
            ->assertSee(__('app.account_profile_updated'));

        $this->assertDatabaseHas('users', [
            'id' => $this->customer->id,
            'name' => 'Updated Customer',
        ]);
    }

    public function test_customer_account_pages_reuse_the_compact_transactional_footer(): void
    {
        $booking = $this->makeBooking([
            'booking_code' => 'BALI-ACCOUNT-FOOTER',
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => now('Asia/Makassar')->subDay()->toDateString(),
        ]);

        $this->actingAs($this->customer);

        $pages = [
            route('profile.index'),
            route('profile.edit'),
            route('profile.bookings'),
            route('profile.password'),
            route('saved-destinations.index'),
            route('vouchers.index'),
            route('reviews.create', ['booking_code' => $booking->booking_code]),
            route('notifications.index'),
        ];

        foreach ($pages as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('class="bs-footer bs-footer--compact"', false)
                ->assertDontSee('class="bs-footer bs-footer--editorial"', false)
                ->assertDontSee('bs-footer__compact-wordmark', false)
                ->assertSee('class="bs-footer__compact-copyright"', false)
                ->assertDontSee('bs-footer__brand-statement', false);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="bs-footer bs-footer--editorial"', false)
            ->assertSee('class="bs-footer__wordmark"', false)
            ->assertDontSee('class="bs-footer bs-footer--compact"', false);
    }

    public function test_account_pages_render_in_english_and_indonesian(): void
    {
        $this->freezeAt('2026-03-12 17:00:00');
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => '2026-03-11',
        ]);
        $this->actingAs($this->customer)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Personal information')
            ->assertSee('Account settings')
            ->assertSee('id="homeNavigationTrigger"', false)
            ->assertSee('id="homeNavigationPanel"', false)
            ->assertDontSee('class="container navbar"', false)
            ->assertDontSee('id="navMenu"', false)
            ->assertDontSee('id="langDropdownBtn"', false)
            ->assertDontSee('id="userMenuBtn"', false);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('id="email"', false)
            ->assertSee('id="photoInput"', false)
            ->assertDontSee('Email address cannot be changed here.');

        $this->get(route('profile.password'))
            ->assertOk()
            ->assertSee('Current password')
            ->assertSee('Update password');

        $this->withSession(['locale' => 'id'])
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Informasi pribadi')
            ->assertSee('Pengaturan akun')
            ->assertSee('id="homeNavigationTrigger"', false)
            ->assertSee('id="homeNavigationPanel"', false)
            ->assertDontSee('id="userMenuBtn"', false);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('id="email"', false)
            ->assertDontSee('Alamat email tidak dapat diubah di halaman ini.');

        $this->get(route('profile.password'))
            ->assertOk()
            ->assertSee('Kata sandi saat ini')
            ->assertSee('Perbarui kata sandi');

        $this->get(route('profile.bookings'))
            ->assertOk()
            ->assertSee('>Pemesanan saya</h1>', false);

        $this->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee('Tulis Ulasan')
            ->assertSee('Penilaian');
    }

    public function test_screen_reader_only_account_form_inputs_keep_their_intrinsic_size(): void
    {
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => now('Asia/Makassar')->subDay()->toDateString(),
        ]);

        $this->actingAs($this->customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('id="photoInput"', false)
            ->assertSee('class="sr-only"', false);

        $this->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee('usr-rating-fieldset', false)
            ->assertSee('class="sr-only" type="radio"', false);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);
        $this->assertSame(1, preg_match('/\.usr-form-group input\.sr-only\s*\{([^}]*)\}/s', $css, $hiddenInputRules));

        foreach ([
            '/(?:^|;)\s*width\s*:\s*1px\s*;/',
            '/(?:^|;)\s*height\s*:\s*1px\s*;/',
            '/(?:^|;)\s*padding\s*:\s*0\s*;/',
            '/(?:^|;)\s*border\s*:\s*0\s*;/',
        ] as $declaration) {
            $this->assertMatchesRegularExpression($declaration, $hiddenInputRules[1]);
        }
    }

    public function test_review_rating_options_keep_recommended_touch_size_on_narrow_phones(): void
    {
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => now('Asia/Makassar')->subDay()->toDateString(),
        ]);

        $this->actingAs($this->customer)
            ->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee('class="usr-rating-options"', false);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);
        $this->assertMatchesRegularExpression(
            '/@media \(max-width:\s*340px\)\s*\{\s*\.usr-rating-options\s*\{\s*gap:\s*2px;\s*\}\s*\}/',
            $css
        );
    }

    public function test_booking_progress_clears_the_fixed_navigation_on_mobile(): void
    {
        $booking = $this->makeBooking([
            'status' => Booking::STATUS_AWAITING_PAYMENT,
        ]);

        $this->actingAs($this->customer)
            ->get(route('bookings.create'))
            ->assertOk()
            ->assertSee('id="booking-progress"', false);

        $this->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('id="booking-progress"', false);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertIsString($css);
        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 760px\) \{\s*\.booking-flow \{\s*padding:\s*calc\(max\(16px,\s*env\(safe-area-inset-top,\s*0px\)\)\s*\+\s*64px\)\s+0\s+52px;/',
            $css
        );
    }

    public function test_all_customer_account_and_booking_pages_use_the_shared_navigation_and_compact_footer(): void
    {
        $booking = $this->makeBooking([
            'booking_code' => 'BALI-ACCOUNT-NAV',
            'status' => Booking::STATUS_CANCELLED,
            'visit_date' => now('Asia/Makassar')->subDay()->toDateString(),
        ]);

        $pages = [
            route('profile.index'),
            route('profile.edit'),
            route('profile.bookings'),
            route('profile.password'),
            route('reviews.create', ['booking_code' => $booking->booking_code]),
            route('notifications.index'),
            route('bookings.show', $booking->booking_code),
        ];

        $this->actingAs($this->customer);

        foreach ($pages as $page) {
            $response = $this->get($page)
                ->assertOk()
                ->assertSee('href="#main-content"', false)
                ->assertSee('id="main-content"', false)
                ->assertSee('id="homeNavigationTrigger"', false)
                ->assertDontSee('class="container navbar"', false)
                ->assertDontSee('id="navMenu"', false)
                ->assertSee('class="bs-footer bs-footer--compact"', false)
                ->assertDontSee('bs-footer__compact-wordmark', false)
                ->assertSee('class="bs-footer__compact-copyright"', false)
                ->assertDontSee('class="bs-footer bs-footer--editorial"', false);

            $this->assertSame(1, substr_count($response->getContent(), '<main'), "Expected one main landmark on {$page}.");
        }
    }

    public function test_booking_detail_visit_dates_follow_the_selected_locale(): void
    {
        $booking = $this->makeBooking([
            'booking_code' => 'BALI-LOCALE-DATE',
            'visit_date' => '2026-03-11',
        ]);

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('11 March 2026');

        $this->withSession(['locale' => 'id'])
            ->get(route('bookings.show', $booking->booking_code))
            ->assertOk()
            ->assertSee('11 Maret 2026');
    }

    public function test_booking_cancellation_feedback_and_notification_follow_the_selected_locale(): void
    {
        $booking = $this->makeBooking([
            'booking_code' => 'BALI-LOCALE-CANCEL',
            'status' => Booking::STATUS_AWAITING_PAYMENT,
        ]);

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->post(route('bookings.cancel', $booking->booking_code))
            ->assertRedirect(route('profile.bookings'))
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'title' => 'Booking cancelled',
            'message' => 'Booking #BALI-LOCALE-CANCEL has been cancelled.',
        ]);
    }

    public function test_deactivated_customer_sessions_are_logged_out_of_protected_pages(): void
    {
        $this->customer->update(['is_active' => false]);

        $this->actingAs($this->customer)
            ->get(route('profile.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', __('app.auth_account_disabled'));

        $this->assertGuest();
    }

    public function test_guest_account_redirect_message_is_localized(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('profile.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Please sign in to access this page.');
    }

    public function test_profile_photo_replacement_and_profile_updates_ignore_unvalidated_identity_fields(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/original.jpg', 'original');
        $this->customer->update(['photo' => 'profile-photos/original.jpg']);

        $otherCustomer = User::create([
            'name' => 'Unchanged Customer',
            'email' => 'unchanged@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $this->actingAs($this->customer)
            ->post(route('profile.update'), [
                'name' => 'Updated Customer',
                'email' => 'changed@example.com',
                'user_id' => $otherCustomer->id,
                'role' => User::ROLE_ADMIN,
                'is_active' => false,
                'photo' => UploadedFile::fake()->image('replacement.webp'),
            ])
            ->assertRedirect(route('profile.index'));

        $this->customer->refresh();
        $this->assertSame('Updated Customer', $this->customer->name);
        $this->assertSame('review-tester@example.com', $this->customer->email);
        $this->assertSame(User::ROLE_CUSTOMER, $this->customer->role);
        $this->assertTrue($this->customer->is_active);
        $this->assertNotSame('profile-photos/original.jpg', $this->customer->photo);
        $this->assertTrue(Storage::disk('public')->exists($this->customer->photo));
        $this->assertFalse(Storage::disk('public')->exists('profile-photos/original.jpg'));

        $this->assertDatabaseHas('users', [
            'id' => $otherCustomer->id,
            'name' => 'Unchanged Customer',
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function test_invalid_profile_photo_keeps_the_existing_profile_unchanged(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/original.jpg', 'original');
        $this->customer->update(['photo' => 'profile-photos/original.jpg']);

        $this->actingAs($this->customer)
            ->from(route('profile.edit'))
            ->post(route('profile.update'), [
                'name' => 'Should Not Be Saved',
                'photo' => UploadedFile::fake()->create('notes.txt', 100, 'text/plain'),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('photo');

        $this->customer->refresh();
        $this->assertSame('Review Tester', $this->customer->name);
        $this->assertSame('profile-photos/original.jpg', $this->customer->photo);
        $this->assertTrue(Storage::disk('public')->exists('profile-photos/original.jpg'));
    }

    public function test_wrong_current_password_feedback_is_rendered_once_and_associated_with_its_field(): void
    {
        $message = __('app.account_current_password_incorrect');

        $this->actingAs($this->customer)
            ->from(route('profile.password'))
            ->post(route('profile.password.update'), [
                'current_password' => 'incorrect-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('profile.password'))
            ->assertSessionHasErrors(['current_password' => $message]);

        $response = $this->get(route('profile.password'))->assertOk();
        $content = $response->getContent();

        $this->assertSame(1, substr_count($content, $message));
        $response->assertSee('id="current-password-feedback"', false)
            ->assertSee('aria-describedby="current-password-feedback"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_password_change_validates_current_password_and_keeps_the_customer_session(): void
    {
        $this->actingAs($this->customer)
            ->from(route('profile.password'))
            ->post(route('profile.password.update'), [
                'current_password' => 'incorrect-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('profile.password'))
            ->assertSessionHasErrors(['current_password' => __('app.account_current_password_incorrect')]);

        $this->assertTrue(Hash::check('password123', $this->customer->fresh()->password));

        $this->post(route('profile.password.update'), [
            'current_password' => 'password123',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
            ->assertRedirect(route('profile.index'))
            ->assertSessionHas('success', __('app.account_password_updated'));

        $this->assertAuthenticatedAs($this->customer);
        $this->assertTrue(Hash::check('new-password-123', $this->customer->fresh()->password));
    }

    public function test_admin_accounts_cannot_access_customer_account_pages_or_actions(): void
    {
        $admin = User::create([
            'name' => 'Account Audit Admin',
            'email' => 'account-audit-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $reviewableBooking = $this->makeBooking([
            'booking_code' => 'BALI-ADMIN-REVIEW',
            'user_id' => $admin->id,
            'customer_name' => $admin->name,
            'email' => $admin->email,
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => now('Asia/Makassar')->subDay()->toDateString(),
        ]);
        $cancellableBooking = $this->makeBooking([
            'booking_code' => 'BALI-ADMIN-CANCEL',
            'user_id' => $admin->id,
            'customer_name' => $admin->name,
            'email' => $admin->email,
            'status' => Booking::STATUS_AWAITING_PAYMENT,
        ]);

        $this->actingAs($admin);

        foreach ([
            route('profile.index'),
            route('profile.edit'),
            route('profile.bookings'),
            route('profile.password'),
            route('reviews.create'),
            route('notifications.index'),
            route('bookings.show', $reviewableBooking->booking_code),
        ] as $page) {
            $this->get($page)->assertForbidden();
        }

        $this->post(route('profile.update'), ['name' => 'Changed by forbidden request'])->assertForbidden();
        $this->post(route('profile.password.update'), [
            'current_password' => 'password123',
            'password' => 'changed-password-123',
            'password_confirmation' => 'changed-password-123',
        ])->assertForbidden();
        $this->post(route('reviews.store'), [
            'booking_id' => $reviewableBooking->id,
            'rating' => 5,
            'website_rating' => 4,
            'comment' => 'This review must not be submitted by an admin account.',
        ])->assertForbidden();
        $this->post(route('bookings.cancel', $cancellableBooking->booking_code))->assertForbidden();

        $this->assertSame('Account Audit Admin', $admin->fresh()->name);
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $cancellableBooking->fresh()->status);
        $this->assertDatabaseMissing('reviews', ['booking_id' => $reviewableBooking->id]);
    }

    public function test_customer_booking_list_and_details_never_expose_another_customers_booking(): void
    {
        $ownBooking = $this->makeBooking(['booking_code' => 'BALI-OWN-BOOKING']);
        $otherCustomer = User::create([
            'name' => 'Other Customer',
            'email' => 'other-account@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $otherBooking = $this->makeBooking([
            'booking_code' => 'BALI-OTHER-BOOKING',
            'user_id' => $otherCustomer->id,
            'customer_name' => $otherCustomer->name,
            'email' => $otherCustomer->email,
        ]);

        $this->actingAs($this->customer)
            ->get(route('profile.bookings'))
            ->assertOk()
            ->assertSee($ownBooking->booking_code)
            ->assertDontSee($otherBooking->booking_code);

        $this->actingAs($otherCustomer)
            ->get(route('bookings.show', $ownBooking->booking_code))
            ->assertNotFound();

        $this->assertDatabaseHas('bookings', [
            'id' => $ownBooking->id,
            'user_id' => $this->customer->id,
        ]);
    }

    public function test_customer_cannot_read_or_mutate_another_customers_booking(): void
    {
        $booking = $this->makeBooking([
            'booking_code' => 'BALI-PRIVATE-BOOKING',
            'status' => Booking::STATUS_AWAITING_PAYMENT,
        ]);
        $otherCustomer = User::create([
            'name' => 'Other Customer',
            'email' => 'other-private@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);

        $this->actingAs($otherCustomer)
            ->get(route('bookings.show', $booking->booking_code))
            ->assertNotFound();
        $this->get(route('bookings.status', $booking->booking_code))->assertNotFound();
        $this->post(route('bookings.payment.token', $booking->booking_code))->assertNotFound();
        $this->post(route('bookings.cancel', $booking->booking_code))->assertNotFound();

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
    }

    public function test_notifications_localize_labels_and_only_mark_the_current_page_as_read(): void
    {
        $otherCustomer = User::create([
            'name' => 'Notification Owner',
            'email' => 'notification-owner@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $foreignBooking = $this->makeBooking([
            'booking_code' => 'BS-FOREIGN-NOTIF',
            'user_id' => $otherCustomer->id,
            'customer_name' => $otherCustomer->name,
            'email' => $otherCustomer->email,
        ]);
        $ownBooking = $this->makeBooking(['booking_code' => 'BS-OWN-NOTIF']);
        $baseTime = Carbon::now()->subMinutes(21);

        for ($index = 0; $index < 21; $index++) {
            $createdAt = $baseTime;
            $notification = UserNotification::create([
                'user_id' => $this->customer->id,
                'booking_id' => match ($index) {
                    0 => $foreignBooking->id,
                    20 => $ownBooking->id,
                    default => null,
                },
                'title' => 'Notification ' . $index,
                'message' => 'Account update ' . $index,
                'is_read' => false,
            ]);

            $notification->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->saveQuietly();
        }

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee('Notification 20')
            ->assertSee('Notification 16')
            ->assertDontSee('Notification 15')
            ->assertSee('View booking')
            ->assertDontSee('View booking #BALI-OWN-NOTIFICATION')
            ->assertSee(route('bookings.show', $ownBooking->booking_code), false)
            ->assertSee('dest-explore-pagination', false)
            ->assertDontSee('Unread');

        $this->assertSame(5, $this->customer->userNotifications()->where('is_read', true)->count());
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $this->customer->id,
            'title' => 'Notification 0',
            'is_read' => false,
        ]);

        $this->withSession(['locale' => 'id'])
            ->get(route('notifications.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Notifikasi')
            ->assertSee('Notification 15')
            ->assertSee('Notification 11')
            ->assertDontSee('Notification 16')
            ->assertDontSee($foreignBooking->booking_code)
            ->assertDontSee('Belum dibaca');

        $this->assertSame(10, $this->customer->userNotifications()->where('is_read', true)->count());
    }

    public function test_notifications_hide_pagination_when_five_or_fewer_exist(): void
    {
        for ($index = 0; $index < 5; $index++) {
            UserNotification::create([
                'user_id' => $this->customer->id,
                'title' => 'Recent ' . $index,
                'message' => 'Update ' . $index,
                'is_read' => false,
            ]);
        }

        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Recent 4')
            ->assertSee('Recent 0')
            ->assertDontSee('dest-explore-pagination', false)
            ->assertDontSee('?page=2', false);

        $this->assertSame(5, $this->customer->userNotifications()->where('is_read', true)->count());
    }

    public function test_empty_booking_history_shows_a_real_destination_recovery_link(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('profile.bookings'))
            ->assertOk()
            ->assertSee('No bookings yet')
            ->assertSee(route('destinations.index'), false);
    }

    public function test_empty_notifications_state_is_localized(): void
    {
        $this->actingAs($this->customer)
            ->withSession(['locale' => 'en'])
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('No notifications yet')
            ->assertSee('Booking updates will appear here.');

        $this->withSession(['locale' => 'id'])
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Belum ada notifikasi')
            ->assertSee('Pembaruan pemesanan akan muncul di sini.');
    }

    private function freezeAt(string $utcTime): void
    {
        Carbon::setTestNow(Carbon::parse($utcTime, 'UTC'));
        CarbonImmutable::setTestNow(CarbonImmutable::parse($utcTime, 'UTC'));
    }

    private function makeBooking(array $overrides = [], bool $verified = true): Booking
    {
        $booking = Booking::create(array_merge([
            'booking_code' => Booking::generateCode(),
            'user_id' => $this->customer->id,
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'address' => 'Denpasar',
            'phone' => '081234567890',
            'email' => $this->customer->email,
            'visit_date' => '2026-03-11',
            'ticket_quantity' => 1,
            'total_amount' => $this->destination->ticket_price,
            'status' => Booking::STATUS_PAID,
        ], $overrides));
        if ($verified && $booking->status === Booking::STATUS_COMPLETED) {
            $this->recordReviewPayment($booking);
        }

        return $booking;
    }
}
