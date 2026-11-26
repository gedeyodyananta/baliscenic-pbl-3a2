<?php

namespace App\Support;

use App\Models\SiteSetting;

class Site
{
    protected static array $defaults = [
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
        'seo_title' => 'Bali SCENIC | Sri Lanka & Maldives Tours',
        'seo_description' => 'Discover Sri Lanka with Bali SCENIC. Authentic and personalized private tours, cultural heritage, scenic waterfalls, highlands, and luxury safaris.',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $fallback = $default ?? (static::$defaults[$key] ?? null);

        try {
            return SiteSetting::get($key, $fallback);
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public static function whatsappUrl(string $message = "Hi Bali SCENIC, I'm interested in booking a tour."): string
    {
        $num = preg_replace('/\D/', '', static::get('contact_whatsapp', '94703197352') ?? '94703197352');

        return 'https://wa.me/' . $num . '?text=' . rawurlencode($message);
    }

    public static function all(): array
    {
        $out = [];
        foreach (array_keys(static::$defaults) as $key) {
            $out[$key] = static::get($key);
        }

        return $out;
    }
}
