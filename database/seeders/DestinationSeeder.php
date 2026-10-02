<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        $places = config('destinations.places', []);
        $order = 0;

        foreach ($places as $slug => $place) {
            Destination::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $place['title'] ?? $slug,
                    'region' => $place['region'] ?? null,
                    'description' => $place['about'] ?? ($place['excerpt'] ?? null),
                    'image_path' => $place['image'] ?? null,
                    'map_embed' => $place['map_embed'] ?? null,
                    'highlights' => $place['attractions'] ?? [],
                    'gallery' => $place['gallery'] ?? [],
                    'status' => 'published',
                    'sort_order' => $order++,
                    'meta' => $place,
                ]
            );
        }
    }
}
