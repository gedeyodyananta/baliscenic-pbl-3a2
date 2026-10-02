<?php

namespace App\Support;

class Seo
{
    public static function pageMeta(): array
    {
        $title = Site::get('seo_title', 'Avondora Travels | Sri Lanka & Maldives Tours');
        $description = Site::get('seo_description', 'Discover Sri Lanka with Avondora Travels.');
        $image = asset('images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg');
        $url = url()->current();
        $siteName = Site::get('company_name', 'Avondora Travels');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $url,
            'image' => $image,
            'site_name' => $siteName,
            'locale' => 'en_LK',
            'twitter_card' => 'summary_large_image',
        ];
    }

    public static function merge(array $overrides): array
    {
        return array_merge(static::pageMeta(), array_filter($overrides, fn ($v) => $v !== null && $v !== ''));
    }

    public static function socialMeta(string $title, string $description, string $canonical, string $imagePath, string $type = 'website'): array
    {
        $image = Media::absoluteUrl($imagePath);

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'type' => $type,
            'image' => $image,
            'image_alt' => $title,
            'locale' => 'en_LK',
            'site_name' => Site::get('company_name', 'Avondora Travels'),
            'twitter_card' => 'summary_large_image',
        ];
    }
}
