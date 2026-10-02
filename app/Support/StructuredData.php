<?php

namespace App\Support;

class StructuredData
{
    public static function organization(): array
    {
        $name = Site::get('company_name', 'Avondora Travels (Pvt) Ltd.');
        $email = Site::get('contact_email', 'info@avondoratravels.com');
        $phone = Site::get('contact_phone', '+94 70 319 7352');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'TravelAgency',
            '@id' => url('/') . '#organization',
            'name' => $name,
            'url' => url('/'),
            'logo' => asset('images/logo.png'),
            'image' => asset('images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg'),
            'description' => Site::get('seo_description'),
            'email' => $email,
            'telephone' => $phone,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => '28/5 Kumara Mawatha, Kanuwana-Kurunduwatta',
                'addressLocality' => 'Ja-Ela',
                'postalCode' => '11350',
                'addressCountry' => 'LK',
            ],
            'areaServed' => ['Sri Lanka', 'Maldives'],
            'sameAs' => array_values(array_filter([
                Site::get('social_facebook'),
                Site::get('social_instagram'),
                Site::get('social_youtube'),
                Site::get('social_tripadvisor'),
                Site::get('website_url'),
            ])),
        ];
    }

    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'url' => url('/'),
            'name' => Site::get('company_name', 'Avondora Travels'),
            'publisher' => ['@id' => url('/') . '#organization'],
            'inLanguage' => 'en-LK',
        ];
    }

    public static function touristTrip(object $tour): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'TouristTrip',
            'name' => $tour->title,
            'description' => strip_tags($tour->overview ?? $tour->subtitle ?? ''),
            'url' => url('/tours/' . $tour->slug),
            'image' => asset($tour->image_path),
            'touristType' => $tour->travel_style ?? 'Leisure',
            'itinerary' => [
                '@type' => 'ItemList',
                'numberOfItems' => $tour->days?->count() ?? $tour->duration_days,
            ],
            'provider' => ['@id' => url('/') . '#organization'],
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) $tour->price,
                'priceCurrency' => Site::get('currency', 'USD'),
                'availability' => 'https://schema.org/InStock',
                'url' => url('/tours/' . $tour->slug),
            ],
        ];
    }

    public static function breadcrumbList(array $items): array
    {
        $list = [];
        foreach ($items as $i => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    public static function encode(array ...$graphs): string
    {
        $payload = count($graphs) === 1 ? $graphs[0] : ['@context' => 'https://schema.org', '@graph' => $graphs];

        return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
