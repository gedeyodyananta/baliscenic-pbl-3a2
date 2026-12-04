<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Destination;
use App\Models\DestinationPhoto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DestinationPhotographySeeder extends Seeder
{
    public function run(): void
    {
        $destinations = [
            'pantai-kelingking' => ['kelingking-bay.webp', 'kelingking-aerial.webp'],
            'sawah-terasering-jatiluwih' => ['jatiluwih-valley.webp', 'jatiluwih-path.webp'],
            'gunung-batur' => ['mount-batur-sunrise.webp', 'mount-batur-clouds.webp'],
            'air-terjun-sekumpul' => ['twin-waterfalls.webp', 'sekumpul-ravine.webp'],
            'danau-beratan-bedugul' => ['beratan-temple.webp', 'beratan-lakeside.webp'],
            'air-terjun-nungnung' => ['nungnung-bridge.webp', 'nungnung-waterfall-gallery.webp'],
            'pantai-pasir-putih-candidasa' => ['virgin-beach-cover.webp', 'virgin-beach-gallery.webp'],
        ];
        $articles = [
            'tips-wisata-alam-bali' => 'jatiluwih-valley.webp',
            'destinasi-air-terjun-bali' => 'sekumpul-ravine.webp',
            'etika-wisata-alam' => 'beratan-lakeside.webp',
        ];

        Destination::query()->eachById(function (Destination $candidate) use ($destinations): void {
            DB::transaction(function () use ($candidate, $destinations): void {
                $destination = Destination::whereKey($candidate->id)->lockForUpdate()->first();
                if ($destination === null) {
                    return;
                }

                [$cover, $gallery] = $destinations[$destination->slug] ?? [null, null];
                $this->repairCover($destination, $cover);
                $this->repairGallery($destination, $gallery);
            }, 3);
        });

        Article::query()->eachById(function (Article $candidate) use ($articles): void {
            DB::transaction(function () use ($candidate, $articles): void {
                $article = Article::whereKey($candidate->id)->lockForUpdate()->first();
                if ($article !== null) {
                    $this->repairCover($article, $articles[$article->slug] ?? null);
                }
            }, 3);
        });
    }

    private function repairCover(Destination|Article $record, ?string $file): void
    {
        $disk = Storage::disk('public');
        if (filled($record->cover_image) && $disk->fileExists($record->cover_image)) {
            return;
        }

        if ($file === null) {
            if (filled($record->cover_image)) {
                $record->update(['cover_image' => null]);
            }

            return;
        }

        // Each record owns its stored copy so replacing that cover cannot break another record.
        $path = "verified-photos/{$record->getTable()}/{$record->slug}/{$file}";
        $source = public_path($this->verifiedPath($file));
        $image = file_get_contents($source);
        if ($image === false || ! $disk->put($path, $image)) {
            throw new RuntimeException("Unable to store cover {$path}.");
        }

        $record->update(['cover_image' => $path]);
        $this->command?->info("Assigned cover to {$record->slug}.");
    }

    private function repairGallery(Destination $destination, ?string $file): void
    {
        $photos = $destination->photos()->lockForUpdate()->get();
        $missing = $photos->reject(fn (DestinationPhoto $photo): bool => $photo->fileExists());

        if ($file !== null && $missing->count() === $photos->count()) {
            $path = $this->verifiedPath($file);
            $replaceable = $missing->shift();
            if ($replaceable !== null) {
                $replaceable->update(['image_path' => $path]);
            } else {
                $destination->photos()->create(['image_path' => $path, 'sort_order' => 1]);
            }
            $this->command?->info("Assigned gallery photo to {$destination->slug}.");
        }

        if ($missing->isNotEmpty()) {
            $destination->photos()->whereKey($missing->modelKeys())->delete();
        }
    }

    private function verifiedPath(string $file): string
    {
        $path = "images/destinations/{$file}";
        if (! is_file(public_path($path)) || (getimagesize(public_path($path))[2] ?? null) !== IMAGETYPE_WEBP) {
            throw new RuntimeException("Missing or unreadable photo {$path}.");
        }

        return $path;
    }
}
