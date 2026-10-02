<?php

namespace App\Support;

use App\Models\Destination;

class Destinations
{
    public static function places(): array
    {
        try {
            $records = Destination::query()
                ->where('status', 'published')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            if ($records->isNotEmpty()) {
                return $records->mapWithKeys(fn (Destination $d) => [$d->slug => static::formatPlace($d)])->all();
            }
        } catch (\Throwable) {
            //
        }

        return config('destinations.places', []);
    }

    public static function place(string $slug): ?array
    {
        return static::places()[$slug] ?? null;
    }

    public static function formatPlace(Destination $destination): array
    {
        $meta = is_array($destination->meta) ? $destination->meta : [];

        return array_merge($meta, [
            'title' => $destination->name,
            'region' => $destination->region,
            'image' => $destination->image_path,
            'excerpt' => $destination->description,
            'about' => $meta['about'] ?? $destination->description,
            'map_embed' => $destination->map_embed,
            'gallery' => $destination->gallery ?? ($meta['gallery'] ?? []),
            'attractions' => $destination->highlights ?? ($meta['attractions'] ?? []),
        ]);
    }
}
