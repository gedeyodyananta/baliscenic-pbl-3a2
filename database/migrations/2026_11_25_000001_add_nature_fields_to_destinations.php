<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('destinations', function (Blueprint $table) {
            $table->string('nature_type', 60)->nullable()->after('region');
            $table->string('regency', 80)->nullable()->after('nature_type');
            $table->string('zone', 80)->nullable()->after('regency');
            $table->string('open_time', 10)->nullable()->after('zone');
            $table->string('close_time', 10)->nullable()->after('open_time');
            $table->integer('daily_quota')->default(0)->after('close_time');
            $table->integer('booked_today')->default(0)->after('daily_quota');
            $table->text('notes')->nullable()->after('booked_today');
        });
    }
    public function down(): void {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn(['nature_type','regency','zone','open_time','close_time','daily_quota','booked_today','notes']);
        });
    }
};
