<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StylesheetVersioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_stylesheet_links_have_one_content_hash_per_file(): void
    {
        $this->seed();
        $cssUrl = preg_quote(asset('css'), '~');

        foreach (['/', '/about', '/destinations', '/information', '/contact', '/login'] as $path) {
            $page = $this->get($path)->assertOk();
            preg_match_all('~href="'.$cssUrl.'/([^"?]+\.css)([^"\s]*)"~', $page->getContent(), $links, PREG_SET_ORDER);
            $this->assertNotEmpty($links, $path);
            $seen = [];

            foreach ($links as [, $file, $query]) {
                $this->assertSame('?v='.hash_file('sha256', public_path('css/'.$file)), $query, $file);
                $this->assertArrayNotHasKey($file, $seen, $path);
                $seen[$file] = true;
            }
        }
    }

    public function test_stylesheet_url_changes_when_bytes_change_at_the_same_timestamp(): void
    {
        $disk = Storage::fake('local');
        $path = $disk->path('css/sample.css');
        $publicPath = public_path();
        $this->app->usePublicPath($disk->path(''));

        try {
            foreach (['body { color: #111; }', 'body { color: #222; }'] as $contents) {
                $disk->put('css/sample.css', $contents);
                touch($path, 1700000000);
                clearstatcache(true, $path);

                $html = Blade::render('<x-stylesheet file="sample.css" />', deleteCachedView: true);
                $this->assertStringContainsString('css/sample.css?v='.hash('sha256', $contents), $html);
                $this->assertSame(1700000000, filemtime($path));
            }
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }
}
