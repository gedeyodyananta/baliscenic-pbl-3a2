<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeDestinationImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_featured_and_discover_more_use_the_shared_destination_image_resolver(): void
    {
        Storage::fake('public');
        Destination::query()->update(['is_active' => false]);

        $featuredCover = $this->destination('Featured cover', 'featured-cover', 1);
        $featuredCoverPath = 'destination-covers/featured-cover.webp';
        Storage::disk('public')->put(
            $featuredCoverPath,
            file_get_contents(public_path('images/destinations/twin-waterfalls.webp'))
        );
        $featuredCover->update(['cover_image' => $featuredCoverPath]);
        $featuredCover->photos()->create([
            'image_path' => 'destinasi/featured-gallery.webp',
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put(
            'destinasi/featured-gallery.webp',
            file_get_contents(public_path('images/destinations/twin-waterfalls.webp'))
        );

        $featuredGallery = $this->destination('Featured gallery', 'featured-gallery', 2);
        $featuredGallery->photos()->create([
            'image_path' => 'destinasi/gallery-featured.webp',
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put(
            'destinasi/gallery-featured.webp',
            file_get_contents(public_path('images/destinations/twin-waterfalls.webp'))
        );

        $featuredFallback = $this->destination(
            'Featured local fallback',
            'sawah-terasering-jatiluwih',
            3
        );

        $discoverCover = $this->destination('Discover cover', 'discover-cover', 4);
        $discoverCoverPath = 'destination-covers/discover-cover.webp';
        Storage::disk('public')->put(
            $discoverCoverPath,
            file_get_contents(public_path('images/destinations/twin-waterfalls.webp'))
        );
        $discoverCover->update(['cover_image' => $discoverCoverPath]);
        $discoverCover->photos()->create([
            'image_path' => 'destinasi/discover-gallery.webp',
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put(
            'destinasi/discover-gallery.webp',
            file_get_contents(public_path('images/destinations/twin-waterfalls.webp'))
        );

        $discoverGallery = $this->destination('Discover gallery', 'discover-gallery', 5);
        $discoverGallery->photos()->create([
            'image_path' => 'destinasi/gallery-discover.webp',
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put(
            'destinasi/gallery-discover.webp',
            file_get_contents(public_path('images/destinations/twin-waterfalls.webp'))
        );

        $discoverFallback = $this->destination(
            'Discover local fallback',
            'gunung-batur',
            6
        );

        $response = $this->get('/')->assertOk();
        $html = $response->getContent();
        $featuredMarkup = $this->sectionMarkup($html, 'hp-journey');
        $discoverMarkup = $this->sectionMarkup($html, 'hp-more');

        $this->assertStringContainsString(
            'src="' . asset('storage/' . $featuredCoverPath) . '"',
            $featuredMarkup
        );
        $this->assertStringNotContainsString('storage/destinasi/featured-gallery.webp', $featuredMarkup);
        $this->assertStringContainsString(
            'src="' . asset('storage/destinasi/gallery-featured.webp') . '"',
            $featuredMarkup
        );
        $this->assertStringContainsString(
            'src="' . asset('images/destinations/jatiluwih.webp') . '"',
            $featuredMarkup
        );

        $this->assertStringContainsString(
            'src="' . asset('storage/' . $discoverCoverPath) . '"',
            $discoverMarkup
        );
        $this->assertStringNotContainsString('storage/destinasi/discover-gallery.webp', $discoverMarkup);
        $this->assertStringContainsString(
            'src="' . asset('storage/destinasi/gallery-discover.webp') . '"',
            $discoverMarkup
        );
        $this->assertStringContainsString(
            'src="' . asset('images/destinations/batur.webp') . '"',
            $discoverMarkup
        );

        $mangrove = Destination::where('slug', 'hutan-mangrove-ngurah-rai')->firstOrFail();
        $this->assertFalse($mangrove->is_active);
        $this->assertStringNotContainsString('data-featured-destination="' . $mangrove->id . '"', $html);
        $this->assertStringNotContainsString('data-discover-destination="' . $mangrove->id . '"', $html);


    }

    private function destination(string $name, string $slug, int $sortOrder): Destination
    {
        $destination = Destination::firstOrNew(['slug' => $slug]);
        $destination->fill([
            'name' => $name,
            'name_en' => $name,
            'description' => null,
            'slug' => $slug,
            'category' => $name,
            'ticket_price' => 50000,
            'is_active' => true,
            'cover_image' => null,
            'sort_order' => $sortOrder,
        ])->save();
        $destination->photos()->delete();

        return $destination;
    }

    private function sectionMarkup(string $html, string $class): string
    {
        preg_match('/<section class="' . preg_quote($class, '/') . '[^"]*"[^>]*>.*?<\/section>/s', $html, $matches);

        $this->assertNotEmpty($matches[0] ?? null, "Missing homepage section {$class}.");

        return $matches[0];
    }
}
