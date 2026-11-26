<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('services.admin_default_password');
        if (! is_string($password) || $password === '') {
            throw new \RuntimeException('Set ADMIN_DEFAULT_PASSWORD in the environment before seeding the admin user.');
        }

        $values = [
            'password' => Hash::make($password),
            'role' => 'super_admin',
            'is_active' => true,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('users', 'email_verified_at')) {
            $values['email_verified_at'] = now();
        }

        if (Schema::hasColumn('users', 'name')) {
            $values['name'] = 'Anton Nimesh';
        } elseif (Schema::hasColumn('users', 'nama')) {
            $values['nama'] = 'Anton Nimesh';
        }

        if (Schema::hasColumn('users', 'role') && DB::getDriverName() === 'mysql') {
            $roleColumn = DB::selectOne(
                "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'users'
                   AND COLUMN_NAME = 'role'"
            );

            if ($roleColumn && str_contains(strtolower((string) $roleColumn->COLUMN_TYPE), "'super_admin'") === false) {
                $values['role'] = 'admin';
            }
        }

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@baliscenic.com'],
            $values + ['created_at' => now()]
        );

        $defaults = [
            'company_name' => 'Bali SCENIC (Pvt) Ltd.',
            'company_tagline' => 'Tailor-Made Sri Lanka & Maldives Journeys',
            'contact_email' => 'info@baliscenic.com',
            'contact_phone' => '+94 70 319 7352',
            'contact_whatsapp' => '94703197352',
            'contact_address' => '28/5 Kumara Mawatha, Kanuwana-Kurunduwatta, Ja-Ela, Sri Lanka 11350',
            'social_facebook' => '',
            'social_instagram' => 'https://www.instagram.com/baliscenic',
            'social_youtube' => 'https://www.youtube.com/@baliscenic',
            'social_tripadvisor' => '',
            'website_url' => 'http://www.baliscenic.com/',
            'currency' => 'USD',
            'languages' => 'English',
            'seo_title' => 'Bali SCENIC — Luxury Sri Lanka & Maldives Tours',
            'seo_description' => 'Tailor-made inbound tours across Sri Lanka and Maldives. Private journeys crafted by Anton Nimesh.',
        ];

        foreach ($defaults as $key => $value) {
            SiteSetting::set($key, $value, 'general');
        }
    }
}
