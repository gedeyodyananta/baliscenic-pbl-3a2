<?php

namespace Tests\Feature;

use App\Models\Destination;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestinationCoverImageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = $this->createAdmin();
    }

    public function test_admin_can_upload_replace_and_remove_a_separate_destination_cover(): void
    {
        Storage::fake('public');
        $destination = Destination::create([
            'name' => 'Cover Feature Test',
            'name_en' => 'Cover Feature Test',
            'slug' => 'cover-feature-test',
            'ticket_price' => 50000,
            'is_active' => true,
        ]);
        $gallery = $destination->photos()->create([
            'image_path' => 'destinasi/gallery.webp',
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.destinations.edit', $destination))
            ->assertOk()
            ->assertSee('Destination Cover Image')
            ->assertSee('name="cover_image"', false);

        $firstCover = UploadedFile::fake()->image('cover-first.jpg');
        $this->actingAs($this->admin)
            ->put(route('admin.destinations.update', $destination), [
                'name' => $destination->name,
                'ticket_price' => $destination->ticket_price,
                'cover_image' => $firstCover,
                'new_photos' => [UploadedFile::fake()->image('new-gallery.png')],
            ])
            ->assertRedirect(route('admin.destinations.index'));

        $destination->refresh();
        $firstPath = $destination->cover_image;
        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('destination-covers/', $firstPath);
        $this->assertStringEndsWith('.webp', $firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertSame($gallery->id, $destination->photos()->first()->id);
        $this->assertCount(2, $destination->photos);
        $galleryPath = $destination->photos->last()->image_path;
        Storage::disk('public')->assertExists($galleryPath);
        $this->assertStringEndsWith('.webp', $galleryPath);
        $this->assertSame(IMAGETYPE_WEBP, getimagesize(Storage::disk('public')->path($galleryPath))[2]);
        $this->actingAs($this->admin)
            ->get(route('admin.destinations.edit', $destination))
            ->assertOk()
            ->assertSee('name="remove_cover_image"', false)
            ->assertSee('storage/' . $firstPath, false);

        $detailResponse = $this->get(route('destinations.show', $destination->slug))->assertOk();
        $hero = explode('</section>', explode('<section class="dest-show-hero', $detailResponse->getContent(), 2)[1], 2)[0];
        $this->assertStringContainsString('storage/' . $firstPath, $hero);
        $this->assertStringNotContainsString('storage/destinasi/gallery.webp', $hero);

        $secondCover = UploadedFile::fake()->image('cover-second.jpg');
        $this->actingAs($this->admin)
            ->put(route('admin.destinations.update', $destination), [
                'name' => $destination->name,
                'ticket_price' => $destination->ticket_price,
                'cover_image' => $secondCover,
            ])
            ->assertRedirect(route('admin.destinations.index'));

        $secondPath = $destination->fresh()->cover_image;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->actingAs($this->admin)
            ->put(route('admin.destinations.update', $destination), [
                'name' => $destination->name,
                'ticket_price' => $destination->ticket_price,
                'remove_cover_image' => 1,
            ])
            ->assertRedirect(route('admin.destinations.index'));

        $this->assertNull($destination->fresh()->cover_image);
        Storage::disk('public')->assertMissing($secondPath);
        $this->assertDatabaseHas('destination_photos', ['id' => $gallery->id]);

        $thirdCover = UploadedFile::fake()->image('cover-before-destination-delete.jpg');
        $this->actingAs($this->admin)
            ->put(route('admin.destinations.update', $destination), [
                'name' => $destination->name,
                'ticket_price' => $destination->ticket_price,
                'cover_image' => $thirdCover,
            ])
            ->assertRedirect(route('admin.destinations.index'));
        $thirdPath = $destination->fresh()->cover_image;

        $this->actingAs($this->admin)
            ->delete(route('admin.destinations.destroy', $destination))
            ->assertRedirect(route('admin.destinations.index'));

        Storage::disk('public')->assertMissing($thirdPath);
        $this->assertDatabaseMissing('destination_photos', ['id' => $gallery->id]);
    }

    public function test_failed_gallery_conversion_preserves_the_existing_destination_cover(): void
    {
        $disk = Storage::fake('public');
        $destination = Destination::where('slug', 'pantai-kelingking')->firstOrFail();
        $existingCover = 'destination-covers/existing.webp';
        $destination->update(['cover_image' => $existingCover]);
        $disk->put($existingCover, 'existing cover');
        $existingGallery = $destination->photos()->pluck('id')->all();
        $validPhoto = UploadedFile::fake()->image('valid.jpg', 400, 300);
        $truncatedPhoto = UploadedFile::fake()->createWithContent(
            'truncated.jpg',
            substr(file_get_contents($validPhoto->getPathname()), 0, 250),
        );

        $this->actingAs($this->admin)
            ->put(route('admin.destinations.update', $destination), [
                'name' => $destination->name,
                'ticket_price' => $destination->ticket_price,
                'cover_image' => UploadedFile::fake()->image('replacement.jpg'),
                'new_photos' => [$validPhoto, $truncatedPhoto],
            ])
            ->assertSessionHasErrors('new_photos');

        $this->assertSame($existingCover, $destination->refresh()->cover_image);
        $this->assertSame($existingGallery, $destination->photos()->pluck('id')->all());
        $this->assertSame([$existingCover], $disk->allFiles());
    }

    public function test_admin_can_create_a_destination_with_a_dedicated_cover(): void
    {
        Storage::fake('public');
        $cover = UploadedFile::fake()->image('new-destination-cover.webp');

        $this->actingAs($this->admin)
            ->get(route('admin.destinations.create'))
            ->assertOk()
            ->assertSee('Destination Cover Image')
            ->assertSee('name="cover_image"', false);

        $this->actingAs($this->admin)
            ->post(route('admin.destinations.store'), [
                'name' => 'New Covered Destination',
                'name_en' => 'New Covered Destination',
                'ticket_price' => 25000,
                'cover_image' => $cover,
            ])
            ->assertRedirect(route('admin.destinations.index'));

        $destination = Destination::where('name', 'New Covered Destination')->firstOrFail();
        $this->assertNotNull($destination->cover_image);
        $this->assertSame(0, $destination->photos()->count());
        Storage::disk('public')->assertExists($destination->cover_image);

        $destination->photos()->create([
            'image_path' => 'destinasi/gallery-thumbnail.webp',
            'sort_order' => 1,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.destinations.index'))
            ->assertOk()
            ->assertSee('storage/' . $destination->cover_image, false)
            ->assertDontSee('storage/destinasi/gallery-thumbnail.webp', false);

        $this->get(route('destinations.index', ['search' => 'New Covered Destination']))
            ->assertOk()
            ->assertSee('storage/' . $destination->cover_image, false)
            ->assertDontSee('storage/destinasi/gallery-thumbnail.webp', false);
    }

    public function test_destination_hero_uses_gallery_when_no_cover_exists(): void
    {
        $disk = Storage::fake('public');
        foreach (['gallery-first.webp', 'gallery-second.webp'] as $image) {
            $disk->putFileAs('destinasi', UploadedFile::fake()->image($image), $image);
        }
        $destination = Destination::create([
            'name' => 'Gallery Fallback Test',
            'name_en' => 'Gallery Fallback Test',
            'slug' => 'gallery-fallback-test',
            'ticket_price' => 50000,
            'is_active' => true,
            'cover_image' => 'destination-covers/missing.webp',
        ]);
        $destination->photos()->create([
            'image_path' => 'destinasi/missing-gallery.webp',
            'sort_order' => 0,
        ]);
        $destination->photos()->create([
            'image_path' => 'destinasi/gallery-first.webp',
            'sort_order' => 1,
        ]);
        $destination->photos()->create([
            'image_path' => 'destinasi/gallery-second.webp',
            'sort_order' => 2,
        ]);

        $response = $this->get(route('destinations.show', $destination->slug))->assertOk();
        $hero = explode('</section>', explode('<section class="dest-show-hero', $response->getContent(), 2)[1], 2)[0];

        $this->assertStringContainsString('storage/destinasi/gallery-first.webp', $hero);
        $this->assertStringNotContainsString('storage/destinasi/gallery-second.webp', $hero);
    }

    public function test_related_destination_cards_use_the_listing_cover_image_priority(): void
    {
        Storage::fake('public')->put('destination-covers/related-cover.webp', 'image');

        Destination::whereNotIn('slug', ['gunung-batur', 'air-terjun-sekumpul'])
            ->update(['is_active' => false]);

        $coveredDestination = Destination::where('slug', 'gunung-batur')->firstOrFail();
        $coveredDestination->update([
            'is_active' => true,
            'cover_image' => 'destination-covers/related-cover.webp',
        ]);
        $coveredDestination->photos()->create([
            'image_path' => 'destinasi/related-gallery.webp',
            'sort_order' => 0,
        ]);

        Destination::where('slug', 'air-terjun-sekumpul')->update([
            'is_active' => true,
            'cover_image' => null,
        ]);

        $currentDestination = Destination::create([
            'name' => 'Related Image Test',
            'name_en' => 'Related Image Test',
            'slug' => 'related-image-test',
            'ticket_price' => 10000,
            'is_active' => true,
        ]);

        $response = $this->get(route('destinations.show', $currentDestination->slug))->assertOk();
        $html = $response->getContent();
        $relatedStart = strpos($html, '<section class="dest-detail-related"');
        $this->assertNotFalse($relatedStart);
        $relatedSection = substr($html, $relatedStart, strpos($html, '</section>', $relatedStart) - $relatedStart);

        $this->assertStringContainsString(
            'src="' . asset('storage/destination-covers/related-cover.webp') . '"',
            $relatedSection
        );
        $this->assertStringNotContainsString('storage/destinasi/related-gallery.webp', $relatedSection);
        $this->assertStringContainsString(asset('images/destinations/twin-waterfalls.webp'), $relatedSection);
        $this->assertStringNotContainsString('storage/destinasi/air-terjun-sekumpul.jpg', $relatedSection);

        Storage::disk('public')->delete('destination-covers/related-cover.webp');

        $this->assertNull($coveredDestination->cardImageUrl());
        $this->get(route('destinations.show', $coveredDestination->slug))->assertOk()
            ->assertSee($coveredDestination->name)
            ->assertDontSee('dest-detail-hero__image', false)
            ->assertDontSee('related-gallery.webp', false);
    }
}
