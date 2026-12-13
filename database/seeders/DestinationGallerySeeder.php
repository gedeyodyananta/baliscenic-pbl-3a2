<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DestinationGallerySeeder extends Seeder
{
    public function run(): void
    {
        $inventory = config('destination_photography');

        foreach ($inventory as $collection) {
            foreach ($collection['additions'] as $file => $photo) {
                $path = "images/destinations/gallery/{$file}.webp";
                $size = @getimagesize(public_path($path));

                if ($size === false || $size[2] !== IMAGETYPE_WEBP || [$size[0], $size[1]] !== $photo['size']) {
                    throw new RuntimeException("Missing or incorrect gallery image {$path}.");
                }

                if (isset($photo['small'])) {
                    $small = @getimagesize(public_path("images/destinations/gallery/{$file}-640.webp"));
                    if ($small === false || $small[2] !== IMAGETYPE_WEBP || $small[0] !== $photo['small']) {
                        throw new RuntimeException("Missing or incorrect mobile variant for {$path}.");
                    }
                }
            }
        }

        foreach ($inventory as $slug => $collection) {
            DB::transaction(function () use ($slug, $collection): void {
                $destination = Destination::where('slug', $slug)->lockForUpdate()->first();
                if ($destination === null) {
                    return;
                }

                $photos = $destination->photos()->lockForUpdate()->get();
                $paths = $photos->pluck('image_path')->all();
                if ($destination->cover_image) {
                    $paths[] = $destination->cover_image;
                }

                $hashes = [];
                foreach ($paths as $path) {
                    $hash = $this->checksum($path);
                    if ($hash !== null) {
                        $hashes[$hash] = true;
                    }
                }

                $sortOrder = (int) $photos->max('sort_order');
                foreach (array_keys($collection['additions']) as $file) {
                    if (count($hashes) >= 5) {
                        break;
                    }

                    $path = "images/destinations/gallery/{$file}.webp";
                    $hash = $this->checksum($path);
                    if ($hash === null) {
                        throw new RuntimeException("Unable to read gallery image {$path}.");
                    }
                    if (isset($hashes[$hash])) {
                        continue;
                    }

                    $destination->photos()->create([
                        'image_path' => $path,
                        'sort_order' => ++$sortOrder,
                    ]);
                    $hashes[$hash] = true;
                    $this->command?->info("Added {$file} to {$slug}.");
                }
            }, 3);
        }
    }

    private function checksum(string $path): ?string
    {
        if (str_starts_with($path, 'images/')) {
            $file = public_path($path);

            return is_file($file) ? hash_file('sha256', $file) ?: null : null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($path) ? $disk->checksum($path, ['checksum_algo' => 'sha256']) ?: null : null;
    }
}
