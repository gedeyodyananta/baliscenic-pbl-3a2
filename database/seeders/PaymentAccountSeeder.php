<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\PaymentAccount;

/**
 * Development-only sample payment accounts.
 *
 * These are clearly marked demo records for local testing.
 * These support the retained historical manual-payment records.
 *
 * Run: php artisan db:seed --class=PaymentAccountSeeder
 */
class PaymentAccountSeeder extends Seeder
{
    public function run(): void
    {
        PaymentAccount::updateOrCreate(
            [
                'type' => 'bank',
                'account_number' => '1234567890',
            ],
            [
                'bank_name' => 'BCA',
                'account_holder' => 'Bali Scenic Dev Account',
                'qr_code_image' => null,
                'is_active' => true,
            ]
        );

        PaymentAccount::updateOrCreate(
            [
                'type' => 'bank',
                'account_number' => '0987654321',
            ],
            [
                'bank_name' => 'Mandiri',
                'account_holder' => 'Bali Scenic Dev Account',
                'qr_code_image' => null,
                'is_active' => true,
            ]
        );
    }
}
