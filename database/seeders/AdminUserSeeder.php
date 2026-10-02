<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@avondoratravels.com'],
            [
                'name' => 'Anton Nimesh',
                // Plain text — User model 'hashed' cast handles hashing once
                'password' => 'Avondora@2026',
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        $defaults = [
            'company_name' => 'Avondora Travels (Pvt) Ltd.',
            'company_tagline' => 'Tailor-Made Sri Lanka & Maldives Journeys',
            'contact_email' => 'info@avondoratravels.com',
            'contact_phone' => '+94 70 319 7352',
            'contact_whatsapp' => '94703197352',
            'contact_address' => '28/5 Kumara Mawatha, Kanuwana-Kurunduwatta, Ja-Ela, Sri Lanka 11350',
            'social_facebook' => '',
            'social_instagram' => 'https://www.instagram.com/avondoratravels',
            'social_youtube' => 'https://www.youtube.com/@avondoratravels',
            'social_tripadvisor' => '',
            'website_url' => 'http://www.avondora.com/',
            'currency' => 'USD',
            'languages' => 'English',
            'seo_title' => 'Avondora Travels — Luxury Sri Lanka & Maldives Tours',
            'seo_description' => 'Tailor-made inbound tours across Sri Lanka and Maldives. Private journeys crafted by Anton Nimesh.',
        ];

        foreach ($defaults as $key => $value) {
            SiteSetting::set($key, $value, 'general');
        }
    }
}
