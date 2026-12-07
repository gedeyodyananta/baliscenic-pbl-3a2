<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MQ01MigrationRollbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_bookings_migration_can_roll_back(): void
    {
        // Run all migrations
        Artisan::call('migrate', ['--force' => true]);

        // Verify the composite index exists
        $indexes = $this->getTableIndexes('reviews');
        $this->assertContains('reviews_destination_id_is_demo_status_index', $indexes);

        // Rollback the demo bookings migration specifically
        Artisan::call('migrate:rollback', [
            '--path' => 'database/migrations/2026_12_04_000012_mark_demo_bookings_and_reviews.php',
            '--force' => true,
        ]);

        // Verify the composite index is gone and the column is dropped
        $indexes = $this->getTableIndexes('reviews');
        $this->assertNotContains('reviews_destination_id_is_demo_status_index', $indexes);
        $this->assertFalse(Schema::hasColumn('reviews', 'is_demo'));
        $this->assertFalse(Schema::hasColumn('bookings', 'is_demo'));

        // Verify the foreign key still works (simple destination_id index restored)
        $foreignKeys = $this->getTableForeignKeys('reviews');
        $this->assertNotEmpty($foreignKeys);
    }

    public function test_demo_bookings_migration_can_be_reapplied_after_rollback(): void
    {
        // Run all migrations
        Artisan::call('migrate', ['--force' => true]);

        // Rollback the demo bookings migration specifically
        Artisan::call('migrate:rollback', [
            '--path' => 'database/migrations/2026_12_04_000012_mark_demo_bookings_and_reviews.php',
            '--force' => true,
        ]);

        // Re-run migrations
        Artisan::call('migrate', ['--force' => true]);

        // Verify everything is back
        $this->assertTrue(Schema::hasColumn('reviews', 'is_demo'));
        $this->assertTrue(Schema::hasColumn('bookings', 'is_demo'));

        $indexes = $this->getTableIndexes('reviews');
        $this->assertContains('reviews_destination_id_is_demo_status_index', $indexes);
    }

    private function getTableIndexes(string $table): array
    {
        if (DB::getDriverName() === 'sqlite') {
            $result = DB::select("PRAGMA index_list({$table})");
            return array_column($result, 'name');
        }

        // MySQL
        $result = DB::select("SHOW INDEX FROM {$table}");
        return array_unique(array_column($result, 'Key_name'));
    }

    private function getTableForeignKeys(string $table): array
    {
        if (DB::getDriverName() === 'sqlite') {
            $result = DB::select("PRAGMA foreign_key_list({$table})");
            return $result;
        }

        // MySQL
        $database = DB::getDatabaseName();
        $result = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = ?
            AND TABLE_NAME = ?
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ", [$database, $table]);

        return $result;
    }
}
