<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Services\Moderation\ReviewModeration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReviewModerationBackendTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
    }

    public function test_only_admins_can_manage_settings_preview_and_read_history(): void
    {
        $show = route('admin.moderation.settings.show');
        $update = route('admin.moderation.settings.update');
        $preview = route('admin.moderation.settings.preview');
        $history = route('admin.moderation.settings.history');

        $this->getJson($show)->assertRedirect(route('admin.login'));
        $customer = $this->user('customer');
        $this->actingAs($customer)->patchJson($update, ['mode' => 'manual'])->assertForbidden();
        $this->postJson($preview, ['text' => 'A trail.'])->assertForbidden();
        $this->getJson($history)->assertForbidden();

        $admin = $this->user('admin');
        $this->actingAs($admin)->getJson($show)->assertOk()
            ->assertJsonPath('mode', 'hybrid')->assertJsonPath('rule_version', 1);
        $this->postJson($preview, [
            'mode' => 'hybrid', 'text' => 'Pratinjau saja. Ujiuji.',
            'rules' => ['profanity' => ['id' => ['ujiuji']]],
        ])->assertOk()->assertJsonPath('decision', 'flag')->assertJsonPath('matched_rules', ['profanity'])
            ->assertDontSee('Pratinjau saja');
        $this->post($preview, [
            'mode' => 'invalid', 'text' => 'Unpersisted preview text.',
        ])->assertUnprocessable()->assertJsonValidationErrors('mode')->assertSessionMissing('_old_input.text');
        $this->patch($update, ['mode' => 'manual', 'rule_version' => 1, 'text' => 'Unpersisted preview text.'])
            ->assertUnprocessable()->assertJsonValidationErrors('text')->assertSessionMissing('_old_input.text');
        $this->assertDatabaseCount('review_moderation_events', 0);
        $this->assertDatabaseHas('review_moderation_settings', ['id' => 1, 'mode' => 'hybrid', 'rules' => null]);

        $this->patchJson($update, [
            'mode' => 'manual', 'rule_version' => 1,
            'rules' => ['links' => ['threshold' => 0], 'profanity' => ['en' => ['(.*)']]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['rules.links.threshold', 'rules.profanity.en.0']);
        $this->assertDatabaseCount('review_moderation_events', 0);

        $changes = ['mode' => 'manual', 'rule_version' => 1, 'rules' => [
            'profanity' => ['id' => ['ujiuji'], 'en' => []],
            'duplicates' => ['enabled' => false, 'threshold' => 3],
        ]];
        $this->patchJson($update, $changes)->assertOk()->assertJsonPath('rule_version', 2)
            ->assertJsonPath('rules.profanity.en', [])->assertJsonPath('rules.duplicates.enabled', false);
        $this->patchJson($update, $changes)->assertConflict();
        $this->getJson($history)->assertOk()
            ->assertJsonPath('data.0.actor_id', $admin->id)
            ->assertJsonPath('data.0.previous_state', 'hybrid')
            ->assertJsonPath('data.0.new_state', 'manual')
            ->assertJsonPath('data.0.settings_changes.profanity.after.id', ['ujiuji'])
            ->assertDontSee('Pratinjau saja');
        $this->assertDatabaseCount('review_moderation_events', 1);
    }

    public function test_moderation_forms_use_separate_post_actions_and_localize_audit_codes(): void
    {
        $this->actingAs($this->user('admin'));
        $html = $this->get(route('admin.moderation.index'))->assertOk()->getContent();
        preg_match('~<form id="review-settings-form".*?</form>~s', $html, $settings);
        preg_match('~<form id="review-preview-form".*?</form>~s', $html, $preview);
        $this->assertStringContainsString('method="POST"', $settings[0]);
        $this->assertStringContainsString('method="POST"', $preview[0]);
        $this->assertStringContainsString(route('admin.moderation.settings.update'), $settings[0]);
        $this->assertStringContainsString(route('admin.moderation.settings.preview'), $preview[0]);
        $this->assertStringNotContainsString('name="recent_comments"', $settings[0]);
        $this->assertStringNotContainsString('name="text"', $settings[0]);
        $this->assertStringNotContainsString('name="rule_version"', $preview[0]);
        $this->assertMatchesRegularExpression('/<button type="submit"[^>]+disabled>/', $settings[0]);
        $this->assertMatchesRegularExpression('/<button type="submit"[^>]+disabled>/', $preview[0]);

        DB::table('review_moderation_events')->insert([
            'action' => 'moderation_decision_approve', 'decision_source' => 'automatic',
            'previous_state' => 'pending', 'new_state' => 'approved', 'reason' => 'no_rules_matched',
        ]);
        $this->withSession(['locale' => 'en'])->get(route('admin.review-audit.index'))->assertOk()
            ->assertSeeText('Menunggu → Disetujui')->assertSeeText('Tidak ada aturan moderasi yang cocok.');
        $this->withSession(['locale' => 'id'])->get(route('admin.review-audit.index'))->assertOk()
            ->assertSeeText('Sistem merekomendasikan persetujuan')
            ->assertSee('class="adm-row-details"', false)
            ->assertSeeText('Menunggu → Disetujui')->assertSeeText('Tidak ada aturan moderasi yang cocok.')
            ->assertDontSeeText('no_rules_matched');
    }

    public function test_advisory_decisions_keep_the_original_text_pending_and_audit_failures(): void
    {
        $customer = $this->user('customer');
        $destination = Destination::create(['name' => 'Moderation fixture', 'slug' => 'moderation-fixture', 'ticket_price' => 10000]);
        $booking = Booking::create([
            'booking_code' => 'BS-MODERATION', 'user_id' => $customer->id,
            'destination_id' => $destination->id, 'customer_name' => $customer->name,
            'email' => $customer->email, 'phone' => '081234567890', 'visit_date' => '2026-12-03',
            'ticket_quantity' => 1, 'total_amount' => 10000, 'status' => Booking::STATUS_COMPLETED,
        ]);
        $original = 'A short, disappointing visit.';
        $review = $booking->review()->create([
            'destination_id' => $destination->id, 'rating' => 1, 'comment' => $original,
            'status' => Review::STATUS_PENDING,
        ]);
        $moderation = app(ReviewModeration::class);

        $this->assertSame('approve', $moderation->decideAndRecord($review)['decision']);
        $this->assertDatabaseHas('review_moderation_events', [
            'action' => 'moderation_decision_approve', 'review_id' => $review->id, 'booking_id' => $booking->id,
            'decision_source' => 'automatic', 'previous_state' => 'pending', 'new_state' => 'pending',
            'rule_version' => 1, 'reason' => 'no_rules_matched',
        ]);
        $flaggedText = 'Please review the words f.u.c.k in this comment.';
        $review->update(['comment' => $flaggedText]);
        $this->assertSame(['profanity'], $moderation->decideAndRecord($review)['matched_rules']);
        $this->assertDatabaseHas('review_moderation_events', [
            'action' => 'moderation_decision_flag', 'review_id' => $review->id,
            'decision_source' => 'automatic', 'reason' => 'rules_matched', 'matched_rules' => '["profanity"]',
        ]);
        $this->assertSame($flaggedText, $review->fresh()->comment);
        $review->update(['comment' => $original]);

        DB::table('review_moderation_settings')->where('id', 1)->update(['mode' => 'invalid']);
        $this->assertSame('flag', $moderation->decideAndRecord($review)['decision']);
        $this->assertDatabaseHas('review_moderation_events', [
            'action' => 'moderation_decision_flag', 'review_id' => $review->id,
            'decision_source' => 'fallback', 'reason' => 'analysis_failed',
        ]);
        $this->assertSame($original, $review->fresh()->comment);
        $this->assertSame(Review::STATUS_PENDING, $review->fresh()->status);
        $this->assertStringNotContainsString($original, DB::table('review_moderation_events')->get()->toJson());
        $this->assertDatabaseCount('vouchers', 0);
    }

    public function test_review_submission_rate_limit_is_per_customer(): void
    {
        $first = $this->user('customer');
        $second = $this->user('other');
        $url = route('reviews.store');
        $this->actingAs($first);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson($url)->assertUnprocessable();
        }
        $this->postJson($url)->assertTooManyRequests();
        $this->actingAs($second)->postJson($url)->assertUnprocessable();
        $this->travel(61)->seconds();
        $this->actingAs($first)->postJson($url)->assertUnprocessable();
    }

    private function user(string $name): User
    {
        return User::create([
            'name' => $name, 'email' => $name.'-moderation@example.test', 'password' => Hash::make('test-only'),
            'role' => $name === 'admin' ? User::ROLE_ADMIN : User::ROLE_CUSTOMER, 'is_active' => true,
        ]);
    }
}
