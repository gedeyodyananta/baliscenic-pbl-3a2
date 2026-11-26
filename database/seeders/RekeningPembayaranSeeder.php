<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RekeningPembayaran;

/**
 * Development-only sample payment accounts.
 *
 * These are clearly marked demo records for local testing.
 * They allow the public booking page to show the payment-proof
 * upload form. The Admin panel manages this same table, so
 * accounts added by Admin will appear here too.
 *
 * Run: php artisan db:seed --class=RekeningPembayaranSeeder
 */
class RekeningPembayaranSeeder extends Seeder
{
    public function run(): void
    {
        // Bank BCA — sample / development account
        RekeningPembayaran::updateOrCreate(
            [
                'jenis'         => 'bank',
                'nomor_rekening' => '1234567890',
            ],
            [
                'nama_bank'  => 'BCA',
                'atas_nama'  => 'Bali Scenic Dev Account',
                'gambar_qris' => null,
                'is_aktif'   => true,
            ]
        );

        // Bank Mandiri — sample / development account
        RekeningPembayaran::updateOrCreate(
            [
                'jenis'         => 'bank',
                'nomor_rekening' => '0987654321',
            ],
            [
                'nama_bank'  => 'Mandiri',
                'atas_nama'  => 'Bali Scenic Dev Account',
                'gambar_qris' => null,
                'is_aktif'   => true,
            ]
        );
    }
}
