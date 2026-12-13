<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the page_contents table.
     *
     * This table was created by 2026_11_26_000004_create_page_contents_table but was
     * never used: no model, no controller, no view, no seeder, and no test references it.
     * Confirmed zero rows in production before this migration was created.
     *
     * down() re-creates the table so the migration is fully reversible.
     */
    public function up(): void
    {
        // On SQLite (test/CI environments), the table is managed by the
        // create + drop migration pair and needs no runtime data check.
        // We use raw PDO to avoid touching Laravel's schema builder cache,
        // which can interfere with other migrations running on the same
        // in-memory SQLite connection during tests.
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'mysql') {
            // Safety guard: refuse to drop if rows exist (should never happen, but be safe).
            $hasRows = $connection->table('page_contents')->exists();
            if ($hasRows) {
                throw new \RuntimeException(
                    'page_contents contains data — aborting drop. Remove data first or roll back this migration.'
                );
            }
        }

        // Use raw PDO to drop the table without touching Schema builder cache.
        $pdo = $connection->getPdo();
        $pdo->exec('DROP TABLE IF EXISTS `page_contents`');
    }

    public function down(): void
    {
        Schema::create('page_contents', function (Blueprint $table) {
            $table->id();
            $table->string('page', 50);
            $table->string('section', 80);
            $table->json('content_en')->nullable();
            $table->json('content_id')->nullable();
            $table->timestamps();
            $table->unique(['page', 'section']);
            $table->index('page');
        });
    }
};
