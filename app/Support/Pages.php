<?php

namespace App\Support;

use App\Models\PageContent as PageContentModel;

class Pages
{
    protected static array $slugs = [
        'home' => 'Homepage',
        'about' => 'About Us',
        'contact' => 'Contact',
        'plan' => 'Plan Your Journey',
        'journeys' => 'Journeys Listing',
        'experiences' => 'Experiences',
        'destinations' => 'Destinations Listing',
    ];

    public static function slugs(): array
    {
        return static::$slugs;
    }

    public static function get(string $slug): array
    {
        $defaults = config($slug, []);

        try {
            $row = PageContentModel::query()->where('slug', $slug)->first();
            if ($row && is_array($row->content) && $row->content !== []) {
                return array_replace_recursive($defaults, $row->content);
            }
        } catch (\Throwable) {
            //
        }

        return $defaults;
    }

    public static function section(string $slug, string $key, mixed $default = []): mixed
    {
        return static::get($slug)[$key] ?? $default;
    }

    public static function save(string $slug, array $content): void
    {
        PageContentModel::query()->updateOrCreate(
            ['slug' => $slug],
            ['content' => $content]
        );
    }
}
