<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetOriginTest extends TestCase
{
    use RefreshDatabase;

    private array $originalAssetUrlEnvironment = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->originalAssetUrlEnvironment = [
            'getenv' => getenv('ASSET_URL'),
            'env' => array_key_exists('ASSET_URL', $_ENV) ? $_ENV['ASSET_URL'] : null,
            'env_exists' => array_key_exists('ASSET_URL', $_ENV),
            'server' => array_key_exists('ASSET_URL', $_SERVER) ? $_SERVER['ASSET_URL'] : null,
            'server_exists' => array_key_exists('ASSET_URL', $_SERVER),
        ];
    }

    protected function tearDown(): void
    {
        $this->restoreAssetUrlEnvironment();

        parent::tearDown();
    }

    public function test_assets_follow_the_current_request_origin_when_asset_url_is_empty(): void
    {
        $this->bootWithAssetUrl('');

        $this->get('http://bali-scenic.test/')
            ->assertOk()
            ->assertSee('http://bali-scenic.test/assets/branding/favicon.svg', false)
            ->assertSee('data-welcome-intro', false)
            ->assertSee('http://bali-scenic.test/images/home-hero/kelingking-desktop.webp', false)
            ->assertSee('http://bali-scenic.test/build/assets/', false);
    }

    public function test_assets_can_use_an_explicit_cdn_origin(): void
    {
        $this->bootWithAssetUrl('https://assets.example.test');

        $this->get('http://bali-scenic.test/')
            ->assertOk()
            ->assertSee('https://assets.example.test/assets/branding/favicon.svg', false)
            ->assertSee('data-welcome-intro', false)
            ->assertSee('https://assets.example.test/images/home-hero/kelingking-desktop.webp', false)
            ->assertSee('https://assets.example.test/build/assets/', false);
    }

    private function bootWithAssetUrl(string $assetUrl): void
    {
        putenv('ASSET_URL=' . $assetUrl);
        $_ENV['ASSET_URL'] = $assetUrl;
        $_SERVER['ASSET_URL'] = $assetUrl;

        $appConfig = require config_path('app.php');
        config(['app.asset_url' => $appConfig['asset_url'] ?? null]);
        app('url')->useAssetOrigin(config('app.asset_url'));
    }

    private function restoreAssetUrlEnvironment(): void
    {
        $original = $this->originalAssetUrlEnvironment;

        if ($original['getenv'] === false) {
            putenv('ASSET_URL');
        } else {
            putenv('ASSET_URL=' . $original['getenv']);
        }

        if ($original['env_exists']) {
            $_ENV['ASSET_URL'] = $original['env'];
        } else {
            unset($_ENV['ASSET_URL']);
        }

        if ($original['server_exists']) {
            $_SERVER['ASSET_URL'] = $original['server'];
        } else {
            unset($_SERVER['ASSET_URL']);
        }
    }
}
