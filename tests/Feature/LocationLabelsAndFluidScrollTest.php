<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationLabelsAndFluidScrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_display_location_strips_redundant_indonesia_suffix_without_mutating_database(): void
    {
        $destination = Destination::create([
            'name' => 'Air Terjun Uji',
            'name_en' => 'Test Waterfall',
            'slug' => 'test-waterfall-loc',
            'category' => 'Air Terjun',
            'location' => 'Sukasada, Buleleng, Indonesia',
            'ticket_price' => 30000,
            'is_active' => true,
            'availability_status' => Destination::AVAILABILITY_AVAILABLE,
        ]);

        $this->assertSame('Sukasada, Buleleng', $destination->displayLocation());
        $this->assertSame('Sukasada, Buleleng, Indonesia', $destination->fresh()->location);
    }

    public function test_public_pages_render_destination_locations_without_redundant_indonesia_suffix(): void
    {
        $destination = Destination::create([
            'name' => 'Danau Beratan Uji',
            'name_en' => 'Test Beratan Lake',
            'slug' => 'test-beratan-lake',
            'category' => 'Danau',
            'location' => 'Bedugul, Tabanan, Indonesia',
            'description' => 'Danau pegunungan sejuk.',
            'description_en' => 'Cool highland lake.',
            'ticket_price' => 50000,
            'is_active' => true,
            'availability_status' => Destination::AVAILABILITY_AVAILABLE,
            'sort_order' => 1,
        ]);

        $related = Destination::create([
            'name' => 'Pantai Uji',
            'name_en' => 'Test Beach',
            'slug' => 'test-beach-loc',
            'category' => 'Pantai',
            'location' => 'Nusa Penida, Klungkung, Indonesia',
            'ticket_price' => 40000,
            'is_active' => true,
            'availability_status' => Destination::AVAILABILITY_AVAILABLE,
            'sort_order' => 2,
        ]);

        foreach (['en', 'id'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->get(route('home'))
                ->assertOk()
                ->assertSee('Bedugul, Tabanan')
                ->assertDontSee('Bedugul, Tabanan, Indonesia');

            $this->withSession(['locale' => $locale])
                ->get(route('destinations.index'))
                ->assertOk()
                ->assertSee('Bedugul, Tabanan')
                ->assertDontSee('Bedugul, Tabanan, Indonesia');

            $this->withSession(['locale' => $locale])
                ->get(route('destinations.show', $destination->slug))
                ->assertOk()
                ->assertSee('Bedugul, Tabanan')
                ->assertDontSee('Bedugul, Tabanan, Indonesia')
                ->assertSee('Nusa Penida, Klungkung')
                ->assertDontSee('Nusa Penida, Klungkung, Indonesia');
        }
    }
}
