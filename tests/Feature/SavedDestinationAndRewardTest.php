<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\PaymentAttempt;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesMidtransStatus;
use Tests\TestCase;

class SavedDestinationAndRewardTest extends TestCase
{
    use FakesMidtransStatus;
    use RefreshDatabase;
    use \Tests\Concerns\RecordsReviewPayment;

    private User $customer;
    private User $admin;

    private Destination $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeMidtransStatusRequests();
        $this->seed();
        $this->admin = $this->createAdmin();
        \Illuminate\Support\Facades\DB::table('review_moderation_settings')->update(['mode' => 'manual']);
        $this->customer = User::create([
            'name' => 'Reward Tester',
            'email' => 'reward@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $this->destination = Destination::active()->available()->firstOrFail();
        config([
            'midtrans.is_production' => false,
            'midtrans.server_key' => 'SB-Mid-server-reward-test',
            'midtrans.client_key' => 'SB-Mid-client-reward-test',
            'midtrans.signature_key' => 'SB-Mid-server-reward-test',  // MQ-02: Must match server_key
        ]);
    }

    public function test_saved_destinations_require_authentication_and_are_unique_per_customer(): void
    {
        $this->postJson(route('saved-destinations.store', $this->destination))
            ->assertRedirect(route('login'));

        $this->actingAs($this->customer)
            ->postJson(route('saved-destinations.store', $this->destination))
            ->assertOk()
            ->assertJsonPath('saved', true);
        $this->postJson(route('saved-destinations.store', $this->destination))->assertOk();

        $this->assertDatabaseCount('saved_destinations', 1);
        $this->get(route('saved-destinations.index'))
            ->assertOk()
            ->assertSee($this->destination->localizedName());

        $this->deleteJson(route('saved-destinations.destroy', $this->destination))
            ->assertOk()
            ->assertJsonPath('saved', false);
        $this->assertDatabaseCount('saved_destinations', 0);
    }

    public function test_only_completed_non_refunded_visit_can_earn_one_rating_independent_reward(): void
    {
        $paid = $this->makeBooking(['booking_code' => 'BS-PAIDTEST', 'status' => Booking::STATUS_PAID]);
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $paid->id,
            'rating' => 5,
            'website_rating' => 4,
            'comment' => 'A visit review.',
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('reviews', ['booking_id' => $paid->id]);

        $completed = $this->makeBooking(['booking_code' => 'BS-REWARD1']);
        $this->post(route('reviews.store'), [
            'booking_id' => $completed->id,
            'rating' => 1,
            'website_rating' => 4,
            'comment' => 'Honest critical feedback.',
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('vouchers', 0);
        $this->approveReview($completed);
        $voucher = Voucher::where('source_booking_id', $completed->id)->firstOrFail();
        $this->assertSame(300, $voucher->discount_basis_points);
        $this->assertTrue($voucher->expires_at->between(now()->addDays(29), now()->addDays(31)));

        $this->post(route('reviews.store'), [
            'booking_id' => $completed->id,
            'rating' => 4,
            'website_rating' => 4,
            'comment' => 'A visit review.',
        ])->assertSessionHas('error');
        $this->assertSame(1, Voucher::where('source_booking_id', $completed->id)->count());
    }

    public function test_voucher_is_account_bound_reserved_atomically_and_preserves_destination_revenue(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE1']);
        $this->submitAndApprove($source, 3);
        $voucher = Voucher::firstOrFail();

        foreach (['en' => 'Discount', 'id' => 'Diskon'] as $locale => $discountLabel) {
            $this->withSession(['locale' => $locale])->get(route('vouchers.index'))
                ->assertOk()
                ->assertSeeText('3% '.$discountLabel)
                ->assertDontSee($voucher->code);
            $this->get(route('bookings.create'))
                ->assertOk()
                ->assertSee('type="checkbox" id="use_voucher" name="use_voucher" value="1"', false)
                ->assertSeeText($locale === 'en' ? '3% discount' : 'Diskon 3%')
                ->assertSeeText($locale === 'en' ? '1 voucher available' : '1 voucher tersedia')
                ->assertDontSee('name="voucher_id"', false)
                ->assertDontSee($voucher->code);
        }

        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id))->assertRedirect();
        $booking = Booking::where('voucher_id', $voucher->id)->latest('id')->firstOrFail();
        $subtotal = (int) round((float) $this->destination->ticket_price) * 2;

        $this->assertSame($subtotal, (int) $booking->subtotal_amount);
        $this->assertSame((int) round($subtotal * 0.03), (int) $booking->discount_amount);
        $this->assertSame((int) round($subtotal * 0.90), (int) $booking->destination_revenue_amount);
        $this->assertSame((int) $booking->total_amount - (int) $booking->destination_revenue_amount, (int) $booking->commission_amount);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        foreach (['en' => 'Discount', 'id' => 'Diskon'] as $locale => $discountLabel) {
            $this->withSession(['locale' => $locale])->get(route('bookings.show', $booking->booking_code))
                ->assertOk()
                ->assertSeeText($discountLabel)
                ->assertDontSee($voucher->code);
        }

        $this->from(route('bookings.create'))
            ->post(route('bookings.store'), $this->bookingPayload($voucher->id))
            ->assertRedirect(route('bookings.create'))
            ->assertSessionHasErrors('voucher_id');
        $this->assertSame(1, Booking::where('voucher_id', $voucher->id)->count());

        $this->post(route('bookings.cancel', $booking->booking_code))->assertRedirect();
        $this->assertNull($voucher->fresh()->current_booking_id);
        $this->assertTrue($voucher->fresh()->isAvailable());
    }

    public function test_unified_submission_requires_both_ratings_and_destination_text(): void
    {
        $booking = $this->makeBooking(['booking_code' => 'BS-UNIFIED-VALID']);
        $this->actingAs($this->customer)->postJson(route('reviews.store'), ['booking_id' => $booking->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['rating', 'comment', 'website_rating']);

        $this->postJson(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 1, 'comment' => 'A critical destination review.',
            'website_rating' => 6,
        ])->assertUnprocessable()->assertJsonValidationErrors('website_rating');
        $this->assertDatabaseCount('reviews', 0);
        $this->assertDatabaseCount('system_feedback', 0);
        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_hybrid_uses_only_destination_text_and_requires_payment_evidence(): void
    {
        \Illuminate\Support\Facades\DB::table('review_moderation_settings')->update(['mode' => 'hybrid']);
        $booking = $this->makeBooking();
        $booking->paymentAttempts()->update(['transaction_id' => null]);
        $data = ['booking_id' => $booking->id, 'rating' => 1, 'comment' => 'Disappointing visit.',
            'website_rating' => 1, 'website_comment' => 'Buy now and use my promo code.'];
        $this->actingAs($this->customer)->post(route('reviews.store'), $data)->assertSessionHas('error');
        $this->assertDatabaseCount('reviews', 0);
        $booking->paymentAttempts()->update(['transaction_id' => 'VERIFIED']);
        $this->post(route('reviews.store'), $data)->assertSessionHas('success');
        $this->assertSame('approved', $booking->review()->firstOrFail()->moderationState());
        $this->assertDatabaseCount('review_reward_issuances', 1);
        $this->assertDatabaseHas('review_moderation_events', ['booking_id' => $booking->id, 'action' => 'review_approved', 'decision_source' => 'automatic']);
        $this->get(route('destinations.show', $this->destination->slug))
            ->assertSeeText(__('review.verified_booking'))->assertSeeText(__('app.review_incentive_disclosure'))
            ->assertDontSeeText($data['website_comment']);

        $second = $this->makeBooking();
        $this->post(route('reviews.store'), array_replace($data, ['booking_id' => $second->id, 'comment' => 'Buy now and use my promo code.']))
            ->assertSessionHas('success');
        $this->assertSame('pending', $second->review()->firstOrFail()->moderationState());
        $this->assertDatabaseCount('vouchers', 1);
    }

    public function test_ineligible_bookings_cannot_first_publish_or_republish_a_review(): void
    {
        $booking = $this->makeBooking();
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 3, 'comment' => 'First approval test.', 'website_rating' => 3,
        ])->assertSessionHas('success');
        $review = $booking->review()->firstOrFail();
        $admin = $this->admin;
        $approve = route('admin.reviews.approve', $review);
        $booking->update(['refund_issued' => true]);
        $this->actingAs($admin)->post($approve)->assertSessionHas('error', __('review.approval_ineligible'));
        $this->assertSame('pending', $review->fresh()->moderationState());
        $this->assertDatabaseCount('vouchers', 0);
        $booking->update(['refund_issued' => false]);
        $this->approveReview($booking);
        $voucher = Voucher::sole();
        $this->actingAs($admin)->post(route('admin.reviews.unpublish', $review))->assertSessionHas('success');
        $booking->paymentAttempts()->update(['transaction_id' => null]);
        $this->post($approve)->assertSessionHas('error', __('review.approval_ineligible'));
        $this->assertSame('unpublished', $review->fresh()->moderationState());
        $this->assertDatabaseMissing('review_moderation_events', ['review_id' => $review->id, 'action' => 'review_reapproved']);
        $this->assertSame($voucher->getRawOriginal(), $voucher->fresh()->getRawOriginal());
    }

    public function test_previously_public_legacy_review_without_a_reward_cannot_earn_one_by_reapproval(): void
    {
        $booking = $this->makeBooking();
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 4, 'comment' => 'Existing published review.', 'website_rating' => 3,
        ])->assertSessionHas('success');
        $review = $booking->review()->firstOrFail();
        $review->update(['status' => \App\Models\Review::STATUS_APPROVED]);
        $this->actingAs($this->admin)
            ->post(route('admin.reviews.unpublish', $review))->assertSessionHas('success');
        $this->approveReview($booking);
        $this->assertSame('approved', $review->fresh()->moderationState());
        $this->assertDatabaseCount('review_reward_issuances', 0);
    }

    public function test_legacy_transfer_requires_an_explicit_verification_timestamp(): void
    {
        $booking = $this->makeBooking();
        $booking->paymentAttempts()->update(['transaction_id' => null]);
        $payment = $booking->payments()->create([
            'payment_account_id' => \App\Models\PaymentAccount::firstOrFail()->id,
            'transfer_proof' => 'fixture-only.webp', 'uploaded_at' => now(),
            'verification_status' => \App\Models\Payment::STATUS_VALID,
        ]);
        $this->assertFalse($booking->canReview());
        $payment->update(['verified_at' => now()]);
        $this->assertTrue($booking->fresh()->canReview());
    }

    public function test_reward_revocation_is_audited_and_cannot_interrupt_a_pending_payment(): void
    {
        $source = $this->makeBooking();
        $this->submitAndApprove($source, 3);
        $voucher = Voucher::sole();
        $url = route('admin.review-rewards.revoke', $voucher);
        $data = ['category' => 'fraud', 'reason' => 'Confirmed duplicate identity evidence.'];
        $this->post($url, $data)->assertForbidden();

        $this->actingAs($this->customer)->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        $attempt = $booking->paymentAttempts()->create(['order_id' => 'REVOCATION-TEST', 'gross_amount' => $booking->total_amount, 'status' => 'pending']);
        $admin = $this->admin;
        $this->actingAs($admin)->post($url, $data)->assertSessionHasErrors('voucher');
        $this->assertFalse($voucher->fresh()->isRevoked());

        $attempt->update(['status' => 'failed', 'closed_at' => now()]);
        $booking->releaseVoucherReservation();
        $this->post($url, $data)->assertSessionHas('success');
        $this->post($url, $data)->assertSessionHas('success');
        $this->assertTrue($voucher->fresh()->isRevoked());
        $this->assertFalse($voucher->fresh()->isAvailable());
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('review_moderation_events')->where('action', 'reward_revoked')->count());
        $this->assertDatabaseHas('review_reward_issuances', ['voucher_id' => $voucher->id, 'revoked_by' => $admin->id]);
        $this->actingAs($this->customer)->post(route('bookings.store'), $this->bookingPayload($voucher->id))->assertSessionHasErrors('voucher_id');
    }

    public function test_report_queue_keeps_reporter_identity_private_and_does_not_change_publication(): void
    {
        $booking = $this->makeBooking();
        $this->submitAndApprove($booking, 3);
        $review = $booking->review()->firstOrFail();
        $reporter = User::create([
            'name' => 'A private reporter', 'email' => 'private-reporter@example.test',
            'password' => Hash::make('password123'), 'role' => User::ROLE_CUSTOMER, 'is_active' => true,
        ]);
        $url = route('reviews.reports.store', $review);
        $data = ['category' => 'irrelevant', 'comment' => 'Private supporting explanation.'];
        $this->actingAs($reporter)->post($url, $data)->assertSessionHas('success');
        $this->post($url, $data)->assertSessionHas('info', __('review.report_already_submitted'))->assertSessionMissing('success');
        $this->assertDatabaseCount('review_reports', 1);
        $report = \App\Models\ReviewReport::sole();

        $this->actingAs($this->customer)->get(route('destinations.show', $this->destination->slug))
            ->assertSeeText('A visit review.')->assertDontSeeText($reporter->name)->assertDontSeeText($data['comment']);
        $this->get(route('admin.review-reports.index'))->assertForbidden();
        $admin = $this->admin;
        $review->update(['comment' => 'Replacement review text.']);
        $this->actingAs($admin)->get(route('admin.review-reports.index'))->assertSeeText($data['comment'])
            ->assertSeeText('A visit review.')->assertDontSeeText('Replacement review text.');
        $this->patch(route('admin.review-reports.update', $report), ['status' => 'dismissed', 'reason' => 'Reviewed destination relevance.'])
            ->assertSessionHas('success');
        $this->assertSame('approved', $review->fresh()->moderationState());
        $this->assertDatabaseHas('review_moderation_events', ['report_id' => $report->id, 'actor_id' => $admin->id, 'action' => 'report_dismissed']);
        $this->assertSame(3.0, (float) $this->destination->fresh()->publicReviews()->avg('rating'));
        $this->assertDatabaseCount('vouchers', 1);
    }

    public function test_pending_queue_and_public_ratings_follow_moderation_state(): void
    {
        $comments = [
            'published' => 'Published review marker.',
            'pending' => 'Pending review marker.',
            'rejected' => 'Rejected review marker.',
            'unpublished' => 'Unpublished review marker.',
        ];
        $reviews = [];
        foreach ($comments as $state => $comment) {
            $booking = $this->makeBooking();
            $reviews[$state] = $booking->review()->create([
                'destination_id' => $this->destination->id,
                'rating' => $state === 'published' ? 4 : 1,
                'comment' => $comment,
                'status' => $state === 'pending' ? Review::STATUS_PENDING : Review::STATUS_APPROVED,
                'rejection_reason' => $state === 'rejected' ? 'Legacy rejected record' : null,
                'unpublished_at' => $state === 'unpublished' ? now() : null,
            ]);
        }

        $detail = route('destinations.show', $this->destination->slug);
        $this->get($detail)->assertOk()->assertViewHas('reviewCount', 1)->assertViewHas('averageRating', 4.0)
            ->assertSeeText($comments['published'])->assertDontSeeText($comments['rejected'])->assertDontSeeText($comments['unpublished']);
        $this->get('/')->assertOk()->assertSeeText($comments['published'])
            ->assertDontSeeText($comments['rejected'])->assertDontSeeText($comments['unpublished']);

        $queue = route('admin.reviews.index', ['status' => Review::STATUS_PENDING]);
        $dashboard = route('admin.dashboard');
        $this->actingAs($this->admin)->get($dashboard)->assertOk()->assertViewHas('pendingReviewCount', 1)
            ->assertSee($queue)->assertSeeText($comments['pending'])->assertDontSeeText($comments['rejected']);
        $this->get($queue)->assertOk()->assertViewHas('counts', ['total' => 4, 'pending' => 1, 'approved' => 1])
            ->assertViewHas('reviews', fn ($list) => $list->total() === 1);
        $otherDestination = Destination::whereKeyNot($this->destination->id)->firstOrFail();
        $this->get(route('admin.reviews.index', ['status' => Review::STATUS_PENDING, 'destination_id' => $otherDestination->id]))
            ->assertOk()->assertViewHas('counts', ['total' => 0, 'pending' => 0, 'approved' => 0]);
        $this->get(route('admin.destinations.index'))->assertOk()->assertDontSeeText('Total ulasan');

        $this->post(route('admin.reviews.reject', $reviews['pending']), ['reason' => 'Please add more detail.'])->assertSessionHas('success');
        $this->get($dashboard)->assertOk()->assertViewHas('pendingReviewCount', 0);
        $this->get($queue)->assertOk()->assertViewHas('reviews', fn ($list) => $list->total() === 0);

        $report = ReviewReport::create([
            'review_id' => $reviews['published']->id, 'reporter_id' => $this->customer->id, 'category' => 'spam',
            'status' => ReviewReport::PENDING,
        ]);
        $legacy = ReviewReport::create([
            'review_id' => $reviews['unpublished']->id, 'reporter_id' => $this->customer->id, 'category' => 'other',
            'status' => ReviewReport::LEGACY_RESOLVED, 'resolution_reason' => 'Archived decision',
        ]);
        $secondReport = ReviewReport::create([
            'review_id' => $reviews['published']->id, 'reporter_id' => null, 'category' => 'offensive',
            'status' => ReviewReport::PENDING,
        ]);
        $this->getJson(route('admin.activity-counts'))->assertJsonPath('reports', 2);
        $this->get(route('admin.review-reports.index'))->assertOk()
            ->assertDontSee('<option value="resolved"', false)
            ->assertSeeText(__('review.report_history_link'));
        $this->get(route('admin.review-reports.index', ['status' => 'resolved']))->assertOk()
            ->assertSeeText('Keputusan lama')->assertSeeText('Archived decision');
        $this->patchJson(route('admin.review-reports.update', $legacy), ['status' => 'resolved', 'reason' => 'Old status'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame(ReviewReport::LEGACY_RESOLVED, $legacy->fresh()->status);
        $decision = ['status' => ReviewReport::ACCEPTED, 'reason' => 'The review advertises an unrelated service.'];
        $this->patch(route('admin.review-reports.update', $report), $decision)->assertSessionHas('success');
        $this->patch(route('admin.review-reports.update', $report), $decision)
            ->assertSessionHas('info', __('review.report_decision_already_saved'))->assertSessionMissing('success');
        $this->assertSame('unpublished', $reviews['published']->fresh()->moderationState());
        $this->assertSame(ReviewReport::ACCEPTED, $report->fresh()->status);
        $this->assertDatabaseHas('review_moderation_events', ['report_id' => $report->id, 'action' => 'review_unpublished']);
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('review_moderation_events')
            ->where('report_id', $report->id)->where('action', 'report_accepted')->count());
        $this->patch(route('admin.review-reports.update', $secondReport), [
            'status' => ReviewReport::DISMISSED, 'reason' => 'This separate complaint is unsupported.',
        ])->assertSessionHas('success');
        $this->assertSame('unpublished', $reviews['published']->fresh()->moderationState());
        $this->getJson(route('admin.activity-counts'))->assertJsonPath('reports', 0)->assertJsonPath('reviews', 0);
        $this->actingAs($this->customer)->get($detail)->assertOk()->assertViewHas('reviewCount', 0)
            ->assertViewHas('averageRating', 0.0)->assertDontSeeText($comments['published']);
        $this->get('/')->assertOk()->assertDontSeeText($comments['published']);
    }

    public function test_reports_from_distinct_customers_share_the_pending_queue_without_overwriting_each_other(): void
    {
        $booking = $this->makeBooking();
        $this->submitAndApprove($booking, 4);
        $review = $booking->review()->firstOrFail();
        $receipt = route('reviews.reports.store', $review);
        $reporters = User::factory()->count(2)->create(['role' => User::ROLE_CUSTOMER, 'is_active' => true]);

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->postJson($receipt, ['category' => 'other'])->assertUnauthorized();

        foreach ($reporters as $index => $reporter) {
            $comment = 'Independent report '.($index + 1);
            $this->actingAs($reporter)->postJson($receipt, ['category' => 'other', 'comment' => $comment])
                ->assertCreated()->assertJsonPath('outcome', 'created');
            $this->postJson($receipt, ['category' => 'spam', 'comment' => 'Duplicate text'])
                ->assertOk()->assertJsonPath('outcome', 'duplicate');
            $this->assertDatabaseHas('review_reports', [
                'review_id' => $review->id, 'reporter_id' => $reporter->id,
                'status' => ReviewReport::PENDING, 'comment' => $comment,
            ]);
        }

        $this->assertDatabaseCount('review_reports', 2);
        $this->actingAs($this->admin)->get(route('admin.review-reports.index'))
            ->assertSeeText('Independent report 1')
            ->assertSeeText('Independent report 2')
            ->assertDontSeeText('Duplicate text');
        $this->get(route('admin.review-reports.index', ['status' => 'pending', 'page' => 2]))
            ->assertRedirect(route('admin.review-reports.index', ['status' => 'pending', 'page' => 1]));
        $this->getJson(route('admin.activity-counts'))->assertJsonPath('reports', 2);
    }

    public function test_review_limit_counts_unicode_and_preserves_an_existing_long_review_until_resubmission(): void
    {
        $booking = $this->makeBooking();
        $original = str_repeat('é', 530);
        $review = $booking->review()->create([
            'destination_id' => $this->destination->id, 'rating' => 3, 'comment' => $original,
            'status' => Review::STATUS_PENDING, 'rejection_reason' => 'Clarify the route.',
        ]);
        $boundary = str_repeat('🌿', 498)."\n".'é';
        $this->actingAs($this->customer)->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertOk()->assertSeeText('530 / 500 characters')->assertSee($original);
        $this->postJson(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 4, 'comment' => $boundary.'é', 'website_rating' => 4,
        ])->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->assertSame($original, $review->fresh()->comment);
        $this->post(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 4,
            'comment' => str_replace("\n", "\r\n", $boundary), 'website_rating' => 4,
        ])->assertRedirect(route('profile.bookings'));
        $this->assertSame($boundary, $review->fresh()->comment);
    }

    public function test_feedback_list_and_csv_use_wita_months_and_submission_order(): void
    {
        $createFeedback = function (string $comment, string $createdAt, int $rating = 2): \App\Models\SystemFeedback {
            $feedback = \App\Models\SystemFeedback::create([
                'booking_id' => $this->makeBooking()->id, 'rating' => $rating, 'comment' => $comment,
            ]);
            $feedback->forceFill(['created_at' => $createdAt])->save();

            return $feedback;
        };

        $last = $createFeedback('Last second of December in WITA', '2026-12-31 15:59:59');
        $first = $createFeedback("=1+1\nUji café, kutip \"teks\"", '2026-11-30 16:00:00');
        $tie = $createFeedback('Same submission time', '2026-12-31 15:59:59');
        $previous = $createFeedback('Previous WITA month', '2026-11-30 15:59:59');
        $next = $createFeedback('Next WITA month', '2026-12-31 16:00:00');
        $createFeedback('Different rating', '2026-12-15 10:00:00', 3);
        $first->forceFill(['updated_at' => '2027-01-01 10:00:00'])->save();

        $filters = ['rating' => 2, 'month' => '2026-12'];
        $url = route('admin.system-feedback.export', $filters);
        $this->actingAs($this->customer)->get($url)->assertForbidden();
        $this->actingAs($this->admin);
        $this->get(route('admin.system-feedback.index', $filters))->assertOk()
            ->assertSeeText('Semua periode')
            ->assertSee('value="2026-12" selected', false)
            ->assertSee(e($url), false)
            ->assertViewHas('periods', fn ($periods) => $periods->all() === ['2027-01', '2026-12', '2026-11'])
            ->assertViewHas('feedback', fn ($rows) => $rows->pluck('id')->all() === [$tie->id, $last->id, $first->id])
            ->assertViewHas('trend', fn ($rows) => $rows->pluck('day')->all() === ['2026-12-01', '2026-12-31']);
        $csv = $this->withSession(['locale' => 'en'])->get($url)->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $rows = array_map(fn ($line) => str_getcsv($line, escape: ''), explode("\r\n", rtrim(substr($csv, 3), "\r\n")));
        $this->assertSame([
            ['Tanggal (WITA)', 'Penilaian', 'Status', 'Masukan'],
            ['2026-12-31 23:59:59', '2', 'Baru', 'Same submission time'],
            ['2026-12-31 23:59:59', '2', 'Baru', 'Last second of December in WITA'],
            ['2026-12-01 00:00:00', '2', 'Baru', "'=1+1 Uji café, kutip \"teks\""],
        ], $rows);
        $this->assertStringNotContainsString($first->booking->booking_code, $csv);
        $this->assertStringNotContainsString($this->customer->email, $csv);

        $allPeriods = ['month' => '', 'rating' => 2];
        $this->get(route('admin.system-feedback.index', $allPeriods))->assertOk()
            ->assertViewHas('feedback', fn ($rows) => $rows->pluck('id')->all() === [$next->id, $tie->id, $last->id, $first->id, $previous->id]);
        $allCsv = $this->get(route('admin.system-feedback.export', $allPeriods))->assertOk()->streamedContent();
        $this->assertStringContainsString('Next WITA month', $allCsv);
        $this->assertStringContainsString('Previous WITA month', $allCsv);
        $this->assertStringNotContainsString('Different rating', $allCsv);

        foreach (['admin.system-feedback.index', 'admin.system-feedback.export'] as $route) {
            $this->getJson(route($route, ['month' => '2026-13']))->assertUnprocessable()->assertJsonValidationErrors('month');
        }
    }

    public function test_review_reports_are_throttled_and_unpublished_reviews_cannot_be_reported(): void
    {
        $booking = $this->makeBooking();
        $this->submitAndApprove($booking, 3);
        $review = $booking->review()->firstOrFail();
        $path = route('reviews.reports.store', $review);
        $this->postJson($path, ['category' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->postJson($path, ['category' => 'other'])->assertCreated()
            ->assertJsonPath('outcome', 'created')->assertJsonPath('message', __('review.report_submitted'));
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postJson($path, ['category' => 'other'])->assertOk()
                ->assertJsonPath('outcome', 'duplicate')->assertJsonPath('message', __('review.report_already_submitted'));
        }
        $this->postJson($path, ['category' => 'other'])->assertTooManyRequests();
        $this->assertDatabaseCount('review_reports', 1);

        $this->actingAs($this->admin)
            ->post(route('admin.reviews.unpublish', $review))->assertSessionHas('success');
        $this->travel(61)->seconds();
        $this->actingAs($this->customer)->postJson($path, ['category' => 'other'])->assertNotFound();
        $this->assertSame('unpublished', $review->fresh()->moderationState());
    }

    public function test_legacy_review_without_feedback_does_not_receive_a_retroactive_reward(): void
    {
        $booking = $this->makeBooking(['booking_code' => 'BS-LEGACY-REVIEW']);
        $booking->review()->create([
            'destination_id' => $this->destination->id,
            'rating' => 3,
            'comment' => 'Review submitted before the unified workflow.',
            'status' => \App\Models\Review::STATUS_PENDING,
        ]);

        $this->approveReview($booking);

        $this->assertSame(\App\Models\Review::STATUS_APPROVED, $booking->review()->firstOrFail()->status);
        $this->assertDatabaseCount('vouchers', 0);
        $this->assertDatabaseCount('system_feedback', 0);
    }

    public function test_feedback_remains_private_when_destination_review_is_published(): void
    {
        $booking = $this->makeBooking(['booking_code' => 'BS-UNIFIED-PRIVATE']);
        $admin = $this->admin;
        $path = route('admin.system-feedback.index');
        $private = 'Private website feedback marker.';
        $public = 'Public destination review marker.';

        $this->get($path)->assertRedirect(route('admin.login'));
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 1, 'comment' => $public,
            'website_rating' => 2, 'website_comment' => $private,
        ])->assertSessionHas('success');
        $this->get(route('destinations.show', $this->destination->slug))
            ->assertDontSeeText($public)->assertDontSeeText($private);

        $entry = \App\Models\SystemFeedback::firstOrFail();
        $update = route('admin.system-feedback.update', $entry);
        $this->patch($update, ['status' => 'resolved'])->assertForbidden();
        $this->actingAs($this->customer)->get($path)->assertForbidden();
        $this->assertSame('new', $entry->fresh()->status);
        $this->assertDatabaseCount('vouchers', 0);

        $this->actingAs($admin)->get(route('admin.reviews.index'))->assertDontSeeText($private);
        $this->get(route('admin.system-feedback.index', ['rating' => 2]))
            ->assertOk()->assertSeeText($private)->assertDontSeeText($public)
            ->assertViewHas('average', fn ($value) => (float) $value === 2.0)
            ->assertViewHas('distribution', fn ($values) => (int) $values->get(2) === 1);
        $this->patch($update, ['status' => 'published'])->assertSessionHasErrors('status');
        foreach (['in_progress', 'resolved', 'archived'] as $status) {
            $this->patch($update, ['status' => $status])->assertSessionHas('success');
            $this->assertSame($status, $entry->fresh()->status);
        }
        $this->get(route('admin.system-feedback.index', ['status' => 'new']))->assertDontSeeText($private);
        $this->assertDatabaseCount('vouchers', 0);

        $this->approveReview($booking);
        $this->get(route('destinations.show', $this->destination->slug))
            ->assertSeeText($public)->assertDontSeeText($private);
    }

    public function test_moderation_and_resubmission_never_duplicate_rewards_or_feedback(): void
    {
        $booking = $this->makeBooking(['booking_code' => 'BS-UNIFIED-RESUBMIT']);
        $admin = $this->admin;
        $payload = [
            'booking_id' => $booking->id, 'rating' => 1, 'comment' => 'A critical review.',
            'website_rating' => 1, 'website_comment' => 'A critical private response.',
        ];
        $this->actingAs($this->customer)->withSession(['locale' => 'id'])
            ->post(route('reviews.store'), $payload)->assertSessionHas('success');
        $review = $booking->review()->firstOrFail();
        $reject = route('admin.reviews.reject', $review);
        $approve = route('admin.reviews.approve', $review);
        $this->actingAs($admin)->post($reject)->assertSessionHasErrors('reason');
        $this->post($reject, ['reason' => 'Please clarify which trail you visited.'])->assertSessionHas('success');
        $this->post($approve)->assertSessionHas('error');
        $this->assertDatabaseCount('vouchers', 0);

        $this->actingAs($this->customer)->get(route('profile.bookings'))
            ->assertSeeText('Ubah dan kirim ulang')->assertSeeText('Please clarify which trail you visited.');
        $this->get(route('reviews.create', ['booking_code' => $booking->booking_code]))
            ->assertSeeText('A critical review.')->assertDontSeeText('A critical private response.');
        $feedback = $booking->systemFeedback()->firstOrFail();
        $feedback->update(['status' => 'archived']);
        $payload['comment'] = 'Clarified criticism.';
        $payload['website_rating'] = 5;
        $payload['website_comment'] = '';
        $this->post(route('reviews.store'), $payload)->assertSessionHas('success');
        $this->assertSame('A critical private response.', $feedback->fresh()->comment);
        $this->assertSame(1, $feedback->fresh()->rating);
        $this->assertSame('archived', $feedback->fresh()->status);
        $this->assertDatabaseCount('system_feedback', 1);
        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseCount('vouchers', 0);

        $this->travel(2)->days();
        $this->approveReview($booking);
        $voucher = Voucher::sole();
        $this->assertSame(now()->addDays(30)->toDateTimeString(), $voucher->expires_at->toDateTimeString());
        $this->get(route('profile.bookings'))->assertSeeText('Lihat Voucher Saya')->assertDontSee($voucher->code);
        $this->get(route('notifications.index'))->assertSeeText('Voucher 3%')->assertSeeText('perlu diperbaiki');
        $this->actingAs($admin)->post($approve)->assertSessionHas('success');
        $this->assertSame(1, $this->customer->userNotifications()->where('title', __('review.approved', [], 'id'))->count());

        $this->post(route('admin.reviews.unpublish', $review))->assertSessionHas('success');
        $this->post($approve)->assertSessionHas('success');
        $this->delete(route('admin.reviews.destroy', $review))->assertSessionHas('success');
        $this->assertSoftDeleted($review);
        $this->actingAs($this->customer)->post(route('reviews.store'), $payload)->assertSessionHas('success');
        $this->approveReview($booking);
        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseCount('system_feedback', 1);
        $this->assertDatabaseCount('vouchers', 1);
        $this->assertSame($voucher->getAttributes(), $voucher->fresh()->getAttributes());
    }

    public function test_explicit_feedback_replacement_updates_the_same_record_and_reopens_it(): void
    {
        $booking = $this->makeBooking();
        $payload = ['booking_id' => $booking->id, 'rating' => 4, 'comment' => 'A destination review.'];
        $this->actingAs($this->customer)->post(route('reviews.store'), $payload + [
            'website_rating' => 2, 'website_comment' => 'Original private comment',
        ])->assertSessionHas('success');
        $feedback = $booking->systemFeedback()->firstOrFail();
        $feedback->update(['status' => 'resolved']);
        $this->actingAs($this->admin)
            ->post(route('admin.reviews.reject', $booking->review()->firstOrFail()), ['reason' => 'Specify the trail.']);
        $this->actingAs($this->customer)->post(route('reviews.store'), $payload + [
            'update_website_feedback' => '1', 'website_rating' => 5, 'website_comment' => 'Updated private comment',
        ])->assertSessionHas('success');
        $this->assertDatabaseCount('system_feedback', 1);
        $this->assertDatabaseHas('system_feedback', [
            'id' => $feedback->id, 'rating' => 5, 'comment' => 'Updated private comment', 'status' => 'new',
        ]);
    }

    public function test_verified_midtrans_payment_redeems_voucher_and_uses_discounted_total(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE2']);
        $this->submitAndApprove($source, 4);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->latest('id')->firstOrFail();
        Http::fake([
            '*' => Http::response([
                'token' => 'reward-snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/reward-snap-token',
            ], 201),
        ]);

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('snap_token', 'reward-snap-token');

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame((int) $booking->total_amount, (int) $attempt->gross_amount);
        $this->assertSame((int) $booking->subtotal_amount, (int) $attempt->subtotal_amount);
        $this->assertSame((int) $booking->discount_amount, (int) $attempt->discount_amount);
        $this->assertSame((int) $booking->destination_revenue_amount, (int) $attempt->destination_revenue_amount);
        $this->assertSame((int) $booking->commission_amount, (int) $attempt->commission_amount);

        Http::assertSent(fn (ClientRequest $request): bool =>
            ($request->data()['transaction_details']['gross_amount'] ?? null) === (int) $booking->total_amount
        );

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $payload = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'SB-Mid-server-reward-test'),
        ];

        $this->postMidtransFixture($payload)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
        $this->assertFalse($voucher->fresh()->isAvailable());
    }

    public function test_ambiguous_midtrans_error_remains_reconcilable_without_duplicate_attempts(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-AMBIGUOUS']);
        $this->submitAndApprove($source, 5);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();

        Http::fake([
            '*' => Http::response(['message' => 'Temporary provider failure'], 500),
        ]);

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(502);

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('pending', $attempt->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);
        $this->assertSame(1, PaymentAttempt::where('booking_id', $booking->id)->count());
        Http::assertSentCount(1);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $notification = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-AMBIGUOUS-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'SB-Mid-server-reward-test'),
        ];

        $this->postMidtransFixture($notification)->assertOk();
        $redeemedAt = $voucher->fresh()->redeemed_at;
        $this->assertNotNull($redeemedAt);
        $this->postMidtransFixture($notification)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($redeemedAt->toIso8601String(), $voucher->fresh()->redeemed_at->toIso8601String());
    }

    public function test_verified_notification_before_api_rejection_cannot_downgrade_payment(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-RECONCILE']);
        $this->submitAndApprove($source, 5);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();

        Http::fake(function (ClientRequest $request) use ($booking) {
            if ($request->method() !== 'POST') {
                return null;
            }

            $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
            $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
            $notification = [
                'order_id' => $attempt->order_id,
                'status_code' => '200',
                'gross_amount' => $gross,
                'transaction_status' => 'settlement',
                'transaction_id' => 'TX-REWARD-RECONCILE-1',
                'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'SB-Mid-server-reward-test'),
            ];

            $this->postMidtransFixture($notification)->assertOk();

            return Http::response(['error' => 'Access denied'], 403);
        });

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $redeemedAt = $voucher->fresh()->redeemed_at;
        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->status);
        $this->assertNotNull($attempt->notified_at);
        $this->assertNotNull($redeemedAt);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $this->postMidtransFixture([
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-RECONCILE-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'SB-Mid-server-reward-test'),
        ])->assertOk();

        $this->assertSame($redeemedAt->toIso8601String(), $voucher->fresh()->redeemed_at->toIso8601String());
    }

    public function test_checkbox_uses_the_earliest_eligible_voucher_with_stable_ties(): void
    {
        $reference = now()->toImmutable();
        foreach ([5, 2, 2, -1] as $days) {
            $source = $this->makeBooking();
            $this->submitAndApprove($source, 5);
            $source->earnedVoucher()->firstOrFail()->update(['expires_at' => $reference->addDays($days)]);
        }
        [$later, $first, $second] = Voucher::orderBy('id')->take(3)->get()->all();
        $payload = $this->bookingPayload(null);
        unset($payload['voucher_id']);

        $this->post(route('bookings.store'), $payload + ['use_voucher' => '0'])->assertRedirect();
        $this->assertNull(Booking::latest('id')->firstOrFail()->voucher_id);
        $this->assertNull($first->fresh()->current_booking_id);

        foreach ([$first, $second, $later] as $voucher) {
            $this->post(route('bookings.store'), $payload + ['use_voucher' => '1'])->assertRedirect();
            $booking = Booking::latest('id')->firstOrFail();
            $this->assertEquals($voucher->id, $booking->voucher_id);
            $this->assertEquals($booking->id, $voucher->fresh()->current_booking_id);
            $this->assertSame((int) round((int) $booking->subtotal_amount * 0.03), (int) $booking->discount_amount);
        }

        $count = Booking::count();
        $this->postJson(route('bookings.store'), $payload + ['use_voucher' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('use_voucher');
        $this->assertSame($count, Booking::count());
    }

    public function test_payment_rejects_a_lost_voucher_reservation_without_repricing_or_contacting_midtrans(): void
    {
        $source = $this->makeBooking();
        $this->submitAndApprove($source, 5);
        $voucher = Voucher::sole();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id))->assertRedirect();
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        $total = $booking->total_amount;

        $voucher->fresh()->update(['current_booking_id' => null, 'reserved_at' => null]);
        $this->postJson(route('bookings.payment.token', $booking->booking_code))->assertConflict();
        Http::assertNothingSent();
        $this->assertSame(0, $booking->paymentAttempts()->count());
        $this->assertSame($total, $booking->fresh()->total_amount);
    }

    public function test_payment_does_not_return_a_token_if_the_voucher_expires_during_the_provider_request(): void
    {
        $source = $this->makeBooking();
        $this->submitAndApprove($source, 4);
        $voucher = Voucher::sole();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id))->assertRedirect();
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();

        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions' => function () use ($voucher) {
            $voucher->update(['expires_at' => now()->subSecond()]);

            return Http::response(['token' => 'discounted-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/discounted'], 201);
        }]);

        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertConflict()->assertJsonMissingPath('snap_token');
        $this->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertConflict()->assertJsonMissingPath('snap_token');
        $this->assertSame($booking->total_amount, $booking->fresh()->total_amount);
        $this->assertSame($booking->total_amount, $booking->paymentAttempts()->sole()->gross_amount);
        $this->assertEquals($booking->id, $voucher->fresh()->current_booking_id);
        Http::assertSentCount(1);
    }

    public function test_expired_or_another_customers_voucher_cannot_be_applied(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE3']);
        $this->submitAndApprove($source, 5);
        $voucher = Voucher::firstOrFail();

        $other = User::create([
            'name' => 'Other Voucher Customer',
            'email' => 'other-voucher@example.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
        $this->actingAs($other)
            ->from(route('bookings.create'))
            ->post(route('bookings.store'), array_merge($this->bookingPayload($voucher->id), [
                'customer_name' => $other->name,
                'email' => $other->email,
            ]))
            ->assertSessionHasErrors('voucher_id');

        $voucher->update(['expires_at' => now()->subSecond()]);
        $this->actingAs($this->customer)
            ->from(route('bookings.create'))
            ->post(route('bookings.store'), $this->bookingPayload($voucher->id))
            ->assertSessionHasErrors('voucher_id');
        $this->assertDatabaseMissing('bookings', ['voucher_id' => $voucher->id]);
    }

    public function test_voucher_expires_at_the_same_instant_displayed_in_bali(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-03-10 15:59:59', 'UTC'));
        $source = $this->makeBooking(['booking_code' => 'BS-VOUCHER-MIDNIGHT', 'visit_date' => '2026-03-09']);
        $this->submitAndApprove($source, 5);

        $voucher = Voucher::firstOrFail();
        $voucher->update(['expires_at' => now()->addSecond()]);
        $this->assertSame('2026-03-10 16:00:00', $voucher->fresh()->getRawOriginal('expires_at'));
        $this->assertTrue($voucher->fresh()->isAvailable());
        $this->get(route('vouchers.index'))->assertOk()->assertSee('11 Mar 2026, 00:00');

        $this->travel(1)->second();
        $this->assertFalse($voucher->fresh()->isAvailable());
        $this->assertFalse(Voucher::available()->whereKey($voucher)->exists());
        $this->get(route('vouchers.index'))->assertOk()->assertSee(__('app.voucher_status_expired'));
    }

    public function test_discounted_completed_bookings_can_earn_future_rewards(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE4']);
        $this->submitAndApprove($source, 4);
        $firstVoucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($firstVoucher->id));
        $discountedBooking = Booking::where('voucher_id', $firstVoucher->id)->firstOrFail();
        $discountedBooking->update([
            'status' => Booking::STATUS_COMPLETED,
            'visit_date' => now()->subDay()->toDateString(),
        ]);

        $this->recordReviewPayment($discountedBooking);
        $this->post(route('reviews.store'), [
            'booking_id' => $discountedBooking->id,
            'rating' => 2,
            'website_rating' => 4,
            'comment' => 'A visit review.',
        ])->assertSessionHas('success');

        $this->approveReview($discountedBooking);

        $this->assertSame(2, Voucher::where('user_id', $this->customer->id)->count());
        $this->assertDatabaseHas('vouchers', ['source_booking_id' => $discountedBooking->id]);
    }

    public function test_expired_booking_keeps_voucher_reserved_until_both_snap_and_the_transaction_close(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE5']);
        $this->submitAndApprove($source, 4);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        $booking->update(['payment_deadline' => now()->subMinute()]);
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-REWARD-EXPIRE',
            'gross_amount' => $booking->total_amount,
            'snap_token' => 'reward-expiration-token',
            'status' => 'pending',
        ]);

        $this->getJson(route('bookings.status', $booking->booking_code))
            ->assertOk()
            ->assertJsonPath('status', Booking::STATUS_EXPIRED);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $this->postMidtransFixture([
            'order_id' => $attempt->order_id,
            'status_code' => '407',
            'gross_amount' => $gross,
            'transaction_status' => 'expire',
            'signature_key' => hash('sha512', $attempt->order_id.'407'.$gross.'SB-Mid-server-reward-test'),
        ])->assertOk();

        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        Http::fake(['https://app.sandbox.midtrans.com/snap/v1/transactions/reward-expiration-token/cancel' => Http::response([
            'canceled_at' => now()->toIso8601String(),
        ])]);
        app(\App\Services\CloseMidtransPayment::class)->reconcileOpenOrders();

        $this->assertNull($voucher->fresh()->current_booking_id);
    }

    public function test_tokenless_pending_attempt_does_not_create_a_duplicate_midtrans_order(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-TOKENLESS']);
        $this->submitAndApprove($source, 5);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-REWARD-TOKENLESS',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        Http::fake();

        $this->actingAs($this->customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);

        Http::assertNothingSent();
        $this->assertSame(1, PaymentAttempt::where('booking_id', $booking->id)->count());
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
    }

    public function test_cancellation_during_token_request_keeps_voucher_reserved_until_verified_settlement(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-INFLIGHT']);
        $this->submitAndApprove($source, 5);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();

        Http::fake(function (ClientRequest $request) use ($booking) {
            if ($request->method() !== 'POST') {
                return null;
            }

            $this->assertSame(1, PaymentAttempt::where('booking_id', $booking->id)->count());
            $this->post(route('bookings.cancel', $booking->booking_code))
                ->assertRedirect()
                ->assertSessionHas('error');

            return Http::response([
                'token' => 'inflight-reward-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v1/inflight-reward-token',
            ], 201);
        });

        $this->actingAs($this->customer)
            ->postJson(route('bookings.payment.token', $booking->booking_code))
            ->assertStatus(409);

        $attempt = PaymentAttempt::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->payment_cancel_requested_at);
        $this->assertSame('pending', $attempt->status);
        $this->assertSame('inflight-reward-token', $attempt->snap_token);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNull($voucher->fresh()->redeemed_at);

        $this->from(route('bookings.create'))
            ->post(route('bookings.store'), $this->bookingPayload($voucher->id))
            ->assertRedirect(route('bookings.create'))
            ->assertSessionHasErrors('voucher_id');
        $this->assertSame(1, Booking::where('voucher_id', $voucher->id)->count());

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $notification = [
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-INFLIGHT-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'SB-Mid-server-reward-test'),
        ];

        $this->postMidtransFixture($notification)->assertOk();
        $redeemedAt = $voucher->fresh()->redeemed_at;
        $this->assertNotNull($redeemedAt);
        $this->postMidtransFixture($notification)->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertSame($redeemedAt->toIso8601String(), $voucher->fresh()->redeemed_at->toIso8601String());
    }

    public function test_delayed_on_time_settlements_reclaim_released_vouchers_or_hold_for_reconciliation(): void
    {
        foreach (['released' => 'expired', 'reserved' => 'failed', 'redeemed' => 'cancelled'] as $voucherState => $attemptState) {
            $usedElsewhere = $voucherState !== 'released';
            $source = $this->makeBooking(['booking_code' => 'BS-LATE-'.$voucherState]);
            $this->submitAndApprove($source, 5);
            $voucher = Voucher::where('source_booking_id', $source->id)->firstOrFail();
            $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
            $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
            $attempt = $booking->paymentAttempts()->create([
                'order_id' => 'BS-LATE-VOUCHER-'.$voucherState, 'gross_amount' => $booking->total_amount,
                'status' => $attemptState,
                'closed_at' => now(),
            ]);
            $booking->update(['payment_deadline' => now()->subMinute()]);
            $this->getJson(route('bookings.status', $booking->booking_code))->assertJsonPath('status', Booking::STATUS_EXPIRED);
            $this->assertNull($voucher->fresh()->current_booking_id);

            if ($usedElsewhere) {
                $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
                $other = Booking::where('voucher_id', $voucher->id)->latest('id')->firstOrFail();
                if ($voucherState === 'redeemed') {
                    $voucher->fresh()->update(['redeemed_at' => now()]);
                }
            }

            $callback = [
                'order_id' => $attempt->order_id, 'gross_amount' => $attempt->gross_amount,
                'status_code' => '200', 'transaction_status' => 'settlement',
                'settlement_time' => now()->subMinutes(2)->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                'signature_key' => hash('sha512', $attempt->order_id.'200'.$attempt->gross_amount.'SB-Mid-server-reward-test'),
            ];
            $this->postMidtransFixture($callback)->assertOk();
            $redeemedAt = $voucher->fresh()->redeemed_at;
            $this->postMidtransFixture($callback)->assertOk();

            $this->assertSame('paid', $attempt->fresh()->status);
            $this->assertSame($usedElsewhere ? 'voucher_unavailable' : null, $attempt->fresh()->reconciliation_issue);
            $this->assertEquals($usedElsewhere ? $other->id : $booking->id, $voucher->fresh()->current_booking_id);
            $this->assertEquals($redeemedAt, $voucher->fresh()->redeemed_at);
            $this->assertSame($usedElsewhere ? Booking::STATUS_EXPIRED : Booking::STATUS_PAID, $booking->fresh()->status);
            $this->assertSame((string) $attempt->gross_amount, (string) $booking->fresh()->total_amount);

            if ($voucherState === 'reserved') {
                $this->post(route('bookings.cancel', $other->booking_code))->assertRedirect();
                app(\App\Services\ReconcileMidtransPayment::class)->retryReleasedReservations(app(\App\Services\MidtransPaymentStatus::class));
                $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
                $this->assertNull($attempt->fresh()->reconciliation_issue);
                $this->assertEquals($booking->id, $voucher->fresh()->current_booking_id);
                $this->assertNotNull($voucher->fresh()->redeemed_at);
            }
        }
    }

    public function test_customer_cancellation_keeps_pending_payment_and_voucher_reserved_until_settlement(): void
    {
        $source = $this->makeBooking(['booking_code' => 'BS-SOURCE-CANCEL']);
        $this->submitAndApprove($source, 5);
        $voucher = Voucher::firstOrFail();
        $this->post(route('bookings.store'), $this->bookingPayload($voucher->id));
        $booking = Booking::where('voucher_id', $voucher->id)->firstOrFail();
        $attempt = PaymentAttempt::create([
            'booking_id' => $booking->id,
            'order_id' => 'BS-REWARD-CANCEL-PENDING',
            'gross_amount' => $booking->total_amount,
            'status' => 'pending',
        ]);

        $this->post(route('bookings.cancel', $booking->booking_code))->assertRedirect()->assertSessionHas('error');

        $this->assertSame(Booking::STATUS_AWAITING_PAYMENT, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->payment_cancel_requested_at);
        $this->assertSame('pending', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNull($voucher->fresh()->redeemed_at);

        $gross = number_format((float) $attempt->gross_amount, 2, '.', '');
        $this->postMidtransFixture([
            'order_id' => $attempt->order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'TX-REWARD-CANCEL-1',
            'signature_key' => hash('sha512', $attempt->order_id.'200'.$gross.'SB-Mid-server-reward-test'),
        ])->assertOk();

        $this->assertSame(Booking::STATUS_PAID, $booking->fresh()->status);
        $this->assertSame('paid', $attempt->fresh()->status);
        $this->assertSame($booking->id, $voucher->fresh()->current_booking_id);
        $this->assertNotNull($voucher->fresh()->redeemed_at);
    }

    private function makeBooking(array $overrides = []): Booking
    {
        $subtotal = (int) round((float) $this->destination->ticket_price);

        $booking = Booking::create(array_merge([
            'booking_code' => 'BS-'.strtoupper(substr(md5((string) microtime(true)), 0, 8)),
            'user_id' => $this->customer->id,
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'phone' => '08123456789',
            'email' => $this->customer->email,
            'visit_date' => now()->subDay()->toDateString(),
            'ticket_quantity' => 1,
            'subtotal_amount' => $subtotal,
            'discount_amount' => 0,
            'destination_revenue_amount' => (int) round($subtotal * 0.90),
            'commission_amount' => $subtotal - (int) round($subtotal * 0.90),
            'total_amount' => $subtotal,
            'status' => Booking::STATUS_COMPLETED,
        ], $overrides));
        if ($booking->status === Booking::STATUS_COMPLETED) {
            $this->recordReviewPayment($booking);
        }

        return $booking;
    }

    private function bookingPayload(?int $voucherId): array
    {
        return [
            'destination_id' => $this->destination->id,
            'customer_name' => $this->customer->name,
            'phone' => '08123456789',
            'email' => $this->customer->email,
            'visit_date' => now()->addDay()->toDateString(),
            'ticket_quantity' => 2,
            'voucher_id' => $voucherId,
            'terms' => '1',
        ];
    }
    private function submitAndApprove(Booking $booking, int $rating): void
    {
        $this->actingAs($this->customer)->post(route('reviews.store'), [
            'booking_id' => $booking->id,
            'rating' => $rating,
            'comment' => 'A visit review.',
            'website_rating' => 4,
        ])->assertSessionHas('success');
        $this->approveReview($booking);
    }

    private function approveReview(Booking $booking): void
    {
        $admin = $this->admin;
        $this->actingAs($admin)->post(route('admin.reviews.approve', $booking->review()->firstOrFail()))
            ->assertSessionHas('success');
        $this->actingAs($this->customer);
    }

}
