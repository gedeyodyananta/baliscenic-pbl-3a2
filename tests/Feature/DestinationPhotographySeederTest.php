<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Destination;
use Database\Seeders\DestinationPhotographySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestinationPhotographySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_photos_fill_empty_records_without_replacing_uploads_or_duplicating_galleries(): void
    {
        $disk = Storage::fake('public');
        $this->seed();
        $kelingking = Destination::where('slug', 'pantai-kelingking')->firstOrFail();
        $nungnung = Destination::where('slug', 'air-terjun-nungnung')->firstOrFail();
        $pasirPutih = Destination::where('slug', 'pantai-pasir-putih-candidasa')->firstOrFail();
        $mangrove = Destination::where('slug', 'hutan-mangrove-ngurah-rai')->firstOrFail();
        $article = Article::where('slug', 'tips-wisata-alam-bali')->firstOrFail();
        $manual = 'destination-covers/manual.webp';
        $disk->put($manual, 'existing upload');
        $kelingking->update(['cover_image' => $manual]);

        $this->seed(DestinationPhotographySeeder::class);
        $this->seed(DestinationPhotographySeeder::class);

        $this->assertSame($manual, $kelingking->fresh()->cover_image);
        $this->assertSame('existing upload', $disk->get($manual));
        $this->assertSame(['images/destinations/kelingking-aerial.webp'], $kelingking->photos()->pluck('image_path')->all());
        $disk->assertExists($nungnung->fresh()->cover_image);
        $this->assertSame(['images/destinations/nungnung-waterfall-gallery.webp'], $nungnung->photos()->pluck('image_path')->all());
        $disk->assertExists($pasirPutih->fresh()->cover_image);
        $this->assertSame(['images/destinations/virgin-beach-gallery.webp'], $pasirPutih->photos()->pluck('image_path')->all());
        $this->assertNull($mangrove->fresh()->cover_image);
        $this->assertSame(0, $mangrove->photos()->count());
        $disk->assertExists($article->fresh()->cover_image);
    }

    public function test_stale_paths_are_repaired_without_overwriting_existing_photos(): void
    {
        $disk = Storage::fake('public');
        $this->seed();
        $batur = Destination::where('slug', 'gunung-batur')->firstOrFail();
        $kelingking = Destination::where('slug', 'pantai-kelingking')->firstOrFail();
        $mangrove = Destination::where('slug', 'hutan-mangrove-ngurah-rai')->firstOrFail();
        $article = Article::where('slug', 'tips-wisata-alam-bali')->firstOrFail();
        $batur->update(['cover_image' => 'destination-covers/old-batur.jpg']);
        $mangrove->update(['cover_image' => 'destination-covers/old-mangrove.jpg']);
        $article->update(['cover_image' => 'articles/old-nature-tips.jpg']);
        $oldBatur = $batur->photos()->create(['image_path' => 'images/destinations/batur.webp', 'sort_order' => 3]);
        $staleKelingking = $kelingking->photos()->create(['image_path' => 'destinasi/old-kelingking.jpg', 'sort_order' => 1]);
        $staleMangrove = $mangrove->photos()->create(['image_path' => 'destinasi/old-mangrove.jpg', 'sort_order' => 1]);
        $manualPath = 'destinasi/admin-kelingking.webp';
        $disk->put($manualPath, 'existing upload');
        $manual = $kelingking->photos()->create(['image_path' => $manualPath, 'sort_order' => 2]);

        $this->seed(DestinationPhotographySeeder::class);
        $this->seed(DestinationPhotographySeeder::class);

        $disk->assertExists($batur->fresh()->cover_image);
        $disk->assertExists($article->fresh()->cover_image);
        $this->assertSame('images/destinations/mount-batur-clouds.webp', $oldBatur->fresh()?->image_path);
        $this->assertSame(3, $oldBatur->fresh()?->sort_order);
        $this->assertSame([$manual->id], $kelingking->photos()->pluck('id')->all());
        $this->assertSame('existing upload', $disk->get($manualPath));
        $this->assertDatabaseMissing('destination_photos', ['id' => $staleKelingking->id]);
        $this->assertDatabaseMissing('destination_photos', ['id' => $staleMangrove->id]);
        $this->assertNull($mangrove->fresh()->cover_image);
    }
}
