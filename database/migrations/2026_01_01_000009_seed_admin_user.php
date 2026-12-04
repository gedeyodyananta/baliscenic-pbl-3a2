<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Retain the migration entry for existing installs. Administrators are provisioned through the CLI.
    }

    public function down(): void {}
};
