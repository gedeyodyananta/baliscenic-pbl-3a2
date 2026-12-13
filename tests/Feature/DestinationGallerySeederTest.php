<?php

namespace Tests\Feature;

use App\Models\Destination;
use Database\Seeders\DestinationGallerySeeder;
use Database\Seeders\DestinationTicketSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestinationGallerySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_appends_local_photos_without_replacing_existing_media_or_duplicating_it(): void
    {
        $disk = Storage::fake('public');
        $this->seed(DestinationTicketSeeder::class);

        $destination = Destination::where('slug', 'pantai-kelingking')->firstOrFail();
        $duplicate = 'images/destinations/gallery/kelingking-peninsula-from-above.webp';
        $cover = 'destination-covers/upload.webp';
        $disk->put($cover, file_get_contents(public_path($duplicate)));
        $destination->update(['cover_image' => $cover]);
        $original = $destination->photos()->create([
            'image_path' => 'images/destinations/kelingking-aerial.webp',
            'sort_order' => 7,
        ]);

        $this->seed(DestinationGallerySeeder::class);
        $photoIds = $destination->photos()->pluck('id')->all();
        $this->seed(DestinationGallerySeeder::class);

        $this->assertSame($cover, $destination->fresh()->cover_image);
        $this->assertSame($photoIds, $destination->photos()->pluck('id')->all());
        $this->assertSame($original->id, $photoIds[0]);
        $this->assertSame([7, 8, 9], $destination->photos()->pluck('sort_order')->all());
        $this->assertSame([
            'images/destinations/kelingking-aerial.webp',
            'images/destinations/gallery/kelingking-cliff-stairway.webp',
            'images/destinations/gallery/kelingking-cliff-and-surf.webp',
        ], $destination->photos()->pluck('image_path')->all());
    }
}
