<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_layout_renders_multiple_flash_types_in_the_same_one_time_region(): void
    {
        foreach (['/contact', '/login', '/admin/login'] as $path) {
            $response = $this->withSession([
                'success' => 'A successful change',
                'notification_detail' => 'Details for the successful change',
                'error' => 'An error that needs attention',
                'warning' => 'A warning message',
                'info' => 'An informational message',
            ])->get($path)->assertOk()
                ->assertSee('data-site-notice data-type="success"', false)
                ->assertSee('data-site-notice data-type="warning"', false)
                ->assertSee('data-site-notice data-type="error"', false)
                ->assertSeeInOrder(['</main>', 'data-site-notices'], false);

            foreach (['A successful change', 'Details for the successful change', 'An informational message', 'A warning message', 'An error that needs attention'] as $message) {
                $this->assertSame(1, substr_count($response->getContent(), $message));
            }

            $this->get($path)->assertOk()
                ->assertDontSee('A successful change')
                ->assertDontSee('Details for the successful change')
                ->assertDontSee('An error that needs attention');
        }
    }
}
