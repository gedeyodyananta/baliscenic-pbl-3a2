<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReviewSystemV2FoundationTest extends TestCase
{
    private const FOUNDATION = '2026_12_04_000002_add_review_system_v2_foundation.php';

    public function test_additive_migration_preserves_legacy_rows_and_enforces_lifetime_identity(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');

        $migration = database_path('migrations/'.self::FOUNDATION);
        $this->artisan('migrate', [
            '--path' => array_values(array_filter(
                glob(database_path('migrations/*.php')),
                fn (string $path) => strcmp(basename($path), self::FOUNDATION) < 0,
            )),
            '--realpath' => true,
            '--force' => true,
        ])->assertExitCode(0);

        $customer = $this->customer('customer');
        $reporter = $this->customer('reporter');
        $destination = Destination::create(['name' => 'Foundation fixture', 'slug' => 'foundation-fixture', 'ticket_price' => 10000]);
        $booking = Booking::create([
            'booking_code' => 'BS-FOUNDATION',
            'user_id' => $customer->id,
            'destination_id' => $destination->id,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'phone' => '081234567890',
            'visit_date' => '2026-12-03',
            'ticket_quantity' => 1,
            'total_amount' => 10000,
            'status' => Booking::STATUS_COMPLETED,
        ]);
        $review = $booking->review()->create([
            'destination_id' => $destination->id, 'rating' => 1,
            'comment' => 'A critical destination review.', 'status' => Review::STATUS_PENDING,
        ]);
        $voucher = Voucher::create([
            'user_id' => $customer->id, 'review_id' => $review->id, 'source_booking_id' => $booking->id,
            'code' => 'REVIEW-FOUNDATION', 'discount_basis_points' => 300, 'expires_at' => '2026-12-31 16:00:00',
        ]);
        $originalVoucher = $voucher->fresh()->getRawOriginal();

        $this->artisan('migrate', ['--path' => [$migration], '--realpath' => true, '--force' => true])
            ->assertExitCode(0);

        $this->assertSame($originalVoucher, $voucher->fresh()->getRawOriginal());
        $this->assertSame(Review::STATUS_PENDING, $review->fresh()->status);
        $this->assertDatabaseHas('review_moderation_settings', ['id' => 1, 'mode' => 'hybrid', 'rule_version' => 1]);
        $this->assertDatabaseHas('review_reward_issuances', [
            'booking_id' => $booking->id, 'review_id' => $review->id, 'voucher_id' => $voucher->id,
            'decision_source' => 'legacy', 'issued_at' => $originalVoucher['created_at'],
            'expires_at' => $originalVoucher['expires_at'], 'revoked_at' => null,
        ]);

        DB::table('review_moderation_events')->insert([
            'review_id' => $review->id, 'booking_id' => $booking->id, 'action' => 'review_removed',
            'decision_source' => 'manual',
        ]);
        $review->delete();
        $voucher->delete();
        $this->assertDatabaseCount('review_reward_issuances', 1);
        $this->assertDatabaseHas('review_moderation_events', ['review_id' => $review->id, 'booking_id' => $booking->id]);
        $this->assertDuplicateRejected('review_reward_issuances', [
            'booking_id' => $booking->id, 'voucher_id' => $voucher->id + 1,
            'decision_source' => 'manual', 'expires_at' => $originalVoucher['expires_at'],
        ]);

        $report = ['review_id' => $review->id, 'reporter_id' => $reporter->id, 'category' => 'spam'];
        DB::table('review_reports')->insert($report);
        $this->assertDuplicateRejected('review_reports', $report);
        $this->assertDatabaseHas('review_reports', $report + ['status' => 'pending']);
    }

    private function customer(string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $name.'@example.test',
            'password' => Hash::make('test-only'),
            'role' => User::ROLE_CUSTOMER,
            'is_active' => true,
        ]);
    }

    private function assertDuplicateRejected(string $table, array $row): void
    {
        try {
            DB::table($table)->insert($row);
            $this->fail("A duplicate was accepted in {$table}.");
        } catch (UniqueConstraintViolationException $exception) {
            $this->assertSame('23000', $exception->getCode());
        }
    }
}
