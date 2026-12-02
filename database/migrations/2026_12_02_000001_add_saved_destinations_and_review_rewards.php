<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_destinations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'destination_id']);
        });

        Schema::create('vouchers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('source_booking_id')->unique()->constrained('bookings')->restrictOnDelete();
            $table->foreignId('current_booking_id')->nullable()->unique()->constrained('bookings')->nullOnDelete();
            $table->string('code', 24)->unique();
            $table->unsignedSmallInteger('discount_basis_points')->default(300);
            $table->timestamp('expires_at');
            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'expires_at']);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('voucher_id')->nullable()->after('destination_id')->constrained()->nullOnDelete();
            $table->decimal('subtotal_amount', 12, 2)->default(0)->after('total_amount');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal_amount');
            $table->decimal('destination_revenue_amount', 12, 2)->default(0)->after('discount_amount');
            $table->decimal('commission_amount', 12, 2)->default(0)->after('destination_revenue_amount');
        });

        DB::table('bookings')->orderBy('id')->chunkById(100, function ($bookings): void {
            foreach ($bookings as $booking) {
                $subtotal = (int) round((float) $booking->total_amount);
                $destinationRevenue = (int) round($subtotal * 0.90);
                DB::table('bookings')->where('id', $booking->id)->update([
                    'subtotal_amount' => $subtotal,
                    'discount_amount' => 0,
                    'destination_revenue_amount' => $destinationRevenue,
                    'commission_amount' => $subtotal - $destinationRevenue,
                ]);
            }
        });

        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->decimal('subtotal_amount', 12, 2)->default(0)->after('gross_amount');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal_amount');
            $table->decimal('destination_revenue_amount', 12, 2)->default(0)->after('discount_amount');
            $table->decimal('commission_amount', 12, 2)->default(0)->after('destination_revenue_amount');
        });

        DB::table('payment_attempts')->orderBy('id')->chunkById(100, function ($attempts): void {
            foreach ($attempts as $attempt) {
                $booking = DB::table('bookings')->where('id', $attempt->booking_id)->first();
                if ($booking === null) {
                    continue;
                }
                DB::table('payment_attempts')->where('id', $attempt->id)->update([
                    'subtotal_amount' => $booking->subtotal_amount,
                    'discount_amount' => $booking->discount_amount,
                    'destination_revenue_amount' => $booking->destination_revenue_amount,
                    'commission_amount' => $booking->commission_amount,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_attempts', function (Blueprint $table): void {
            $table->dropColumn([
                'subtotal_amount',
                'discount_amount',
                'destination_revenue_amount',
                'commission_amount',
            ]);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn([
                'subtotal_amount',
                'discount_amount',
                'destination_revenue_amount',
                'commission_amount',
            ]);
        });

        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('saved_destinations');
    }
};
