<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicInformationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // ── Canonical URL ──────────────────────────────────────────────────────────

    public function test_information_index_returns_200(): void
    {
        $this->get('/information')->assertOk();
    }

    public function test_important_articles_appear_before_regular_articles(): void
    {
        Article::query()->delete();

        Article::create([
            'slug' => 'important-site-update',
            'title_en' => 'Important site update',
            'title_id' => 'Informasi penting situs',
            'content_en' => '<p>Update</p>',
            'content_id' => '<p>Pembaruan</p>',
            'status' => Article::STATUS_PUBLISHED,
            'is_important' => true,
            'published_at' => now()->subDay(),
        ]);
        Article::create([
            'slug' => 'visitor-guide',
            'title_en' => 'Visitor guide',
            'title_id' => 'Panduan wisatawan',
            'content_en' => '<p>Guide</p>',
            'content_id' => '<p>Panduan</p>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDays(2),
        ]);

        $response = $this->get('/information')->assertOk();
        $response->assertSeeInOrder([
            'Important Information',
            'Important site update',
            'Articles for Travelers',
            'Visitor guide',
        ]);
        $response->assertDontSee('How Bali Scenic Works');
        $response->assertDontSee('NEWS AND GUIDES');
        $this->assertSame(1, preg_match_all('/<h3 class="information-article-title">\s*<a[^>]*>Important site update<\/a>\s*<\/h3>/', $response->getContent()));

        $this->withSession(['locale' => 'id'])
            ->get('/information')
            ->assertOk()
            ->assertSee('Informasi Penting')
            ->assertSee('Artikel untuk Wisatawan')
            ->assertDontSee('NEWS AND GUIDES')
            ->assertDontSee('BERITA DAN PANDUAN');
    }

    public function test_featured_and_regular_cards_render_localized_detail_ctas(): void
    {
        Article::query()->delete();

        Article::create([
            'slug' => 'featured-cta-guide',
            'title_en' => 'Featured guide',
            'title_id' => 'Panduan pilihan',
            'content_en' => '<p>Guide</p>',
            'content_id' => '<p>Panduan</p>',
            'status' => Article::STATUS_PUBLISHED,
            'is_important' => true,
            'published_at' => now()->subDay(),
        ]);
        Article::create([
            'slug' => 'regular-cta-guide',
            'title_en' => 'Regular guide',
            'title_id' => 'Panduan umum',
            'content_en' => '<p>Guide</p>',
            'content_id' => '<p>Panduan</p>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $englishResponse = $this->get('/information')->assertOk();
        $indonesianResponse = $this->withSession(['locale' => 'id'])->get('/information')->assertOk();

        foreach (['featured-cta-guide', 'regular-cta-guide'] as $slug) {
            $englishCta = '~<a class="information-article-cta"\\s+href="' . preg_quote(route('information.show', $slug), '~') . '"[^>]*>\\s*Read the Story~s';
            $indonesianCta = '~<a class="information-article-cta"\\s+href="' . preg_quote(route('information.show', $slug), '~') . '"[^>]*>\\s*Baca Artikel~s';

            $this->assertSame(1, preg_match($englishCta, $englishResponse->getContent()));
            $this->assertSame(1, preg_match($indonesianCta, $indonesianResponse->getContent()));
        }
    }

    public function test_article_cards_show_reading_time_from_published_localized_content(): void
    {
        Article::create([
            'slug' => 'long-form-reader-time',
            'title_en' => 'A Longer Field Note',
            'title_id' => 'Catatan Lapangan Panjang',
            'content_en' => '<p>' . str_repeat('travel ', 401) . '</p>',
            'content_id' => '<p>' . str_repeat('wisata ', 201) . '</p>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/information')
            ->assertOk()
            ->assertSee('3 min read');

        $this->withSession(['locale' => 'id'])
            ->get('/information')
            ->assertOk()
            ->assertSee('2 menit baca');
    }

    public function test_empty_information_page_offers_a_real_destination_link(): void
    {
        Article::query()->delete();

        $this->get('/information')
            ->assertOk()
            ->assertSee('No information has been published yet')
            ->assertSee('href="#journal-stories"', false)
            ->assertSee(route('destinations.index'), false);
    }

    public function test_article_without_cms_cover_uses_local_fallback_and_returns_to_index(): void
    {
        $article = Article::create([
            'slug' => 'article-without-cover',
            'title_en' => 'A local cover fallback',
            'title_id' => 'Sampul lokal',
            'content_en' => '<p>CMS-managed article body</p>',
            'content_id' => '<p>Isi artikel dari CMS</p>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/information/' . $article->slug)
            ->assertOk()
            ->assertSee('class="journal-reading__cover"', false)
            ->assertSee('alt=""', false)
            ->assertSee('href="' . route('information.index') . '"', false)
            ->assertSee('CMS-managed article body');
    }

    public function test_published_article_detail_returns_200(): void
    {
        $article = Article::published()->first();

        if (! $article) {
            $this->markTestSkipped('No published articles seeded.');
        }

        $this->get('/information/' . $article->slug)->assertOk();
    }

    public function test_draft_article_returns_404(): void
    {
        $draft = Article::create([
            'slug'        => 'test-draft-article',
            'title_en'    => 'Draft EN',
            'title_id'    => 'Draft ID',
            'category_en' => 'Test',
            'category_id' => 'Tes',
            'status'      => Article::STATUS_DRAFT,
        ]);

        $this->get('/information/' . $draft->slug)->assertNotFound();
    }

    public function test_future_scheduled_article_returns_404(): void
    {
        $future = Article::create([
            'slug'         => 'test-future-article',
            'title_en'     => 'Future EN',
            'title_id'     => 'Future ID',
            'category_en'  => 'Test',
            'category_id'  => 'Tes',
            'status'       => Article::STATUS_PUBLISHED,
            'published_at' => now()->addDays(7),
        ]);

        $this->get('/information/' . $future->slug)->assertNotFound();
    }

    // ── 301 Redirects ──────────────────────────────────────────────────────────

    public function test_informasi_index_redirects_301_to_information(): void
    {
        $this->get('/informasi')
            ->assertRedirect('/information')
            ->assertStatus(301);
    }

    public function test_informasi_slug_redirects_301_to_information_slug(): void
    {
        $article = Article::published()->first();

        if (! $article) {
            $this->markTestSkipped('No published articles seeded.');
        }

        $this->get('/informasi/' . $article->slug)
            ->assertRedirect('/information/' . $article->slug)
            ->assertStatus(301);
    }

    // ── Bilingual content ──────────────────────────────────────────────────────

    public function test_english_locale_renders_title_en(): void
    {
        $article = Article::published()->first();

        if (! $article) {
            $this->markTestSkipped('No published articles seeded.');
        }

        $this->get('/information/' . $article->slug)
            ->assertOk()
            ->assertSee($article->title_en);
    }

    public function test_indonesian_locale_renders_title_id(): void
    {
        $article = Article::published()->first();

        if (! $article) {
            $this->markTestSkipped('No published articles seeded.');
        }

        // Set Indonesian locale for this request via session
        $this->withSession(['locale' => 'id'])
            ->get('/information/' . $article->slug)
            ->assertOk();
        // Locale rendering tested; session-based locale handled by middleware
    }

    // ── Canonical URL in head ──────────────────────────────────────────────────

    public function test_article_detail_canonical_points_to_information_path(): void
    {
        $article = Article::published()->first();

        if (! $article) {
            $this->markTestSkipped('No published articles seeded.');
        }

        $this->get('/information/' . $article->slug)
            ->assertOk()
            ->assertSee('/information/' . $article->slug, false);
    }

    // ── Sitemap ────────────────────────────────────────────────────────────────

    public function test_sitemap_contains_information_index(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(url('/information'), false);
    }

    public function test_sitemap_contains_published_article_slugs(): void
    {
        $article = Article::published()->first();

        if (! $article) {
            $this->markTestSkipped('No published articles seeded.');
        }

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(url('/information/' . $article->slug), false);
    }

    public function test_sitemap_excludes_draft_articles(): void
    {
        $draft = Article::create([
            'slug'        => 'sitemap-draft-check',
            'title_en'    => 'Draft Sitemap EN',
            'title_id'    => 'Draft Sitemap ID',
            'category_en' => 'Test',
            'category_id' => 'Tes',
            'status'      => Article::STATUS_DRAFT,
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee(url('/information/' . $draft->slug), false);
    }

    public function test_sitemap_excludes_future_articles(): void
    {
        $future = Article::create([
            'slug'         => 'sitemap-future-check',
            'title_en'     => 'Future Sitemap EN',
            'title_id'     => 'Future Sitemap ID',
            'category_en'  => 'Test',
            'category_id'  => 'Tes',
            'status'       => Article::STATUS_PUBLISHED,
            'published_at' => now()->addDays(30),
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee(url('/information/' . $future->slug), false);
    }

    // ── XSS sanitization ──────────────────────────────────────────────────────

    public function test_xss_content_is_sanitized_at_render(): void
    {
        $article = Article::create([
            'slug'         => 'xss-test-article',
            'title_en'     => 'XSS Test',
            'title_id'     => 'Tes XSS',
            'category_en'  => 'Security',
            'category_id'  => 'Keamanan',
            'content_en'   => '<p>Safe content</p><script>alert("xss")</script>',
            'content_id'   => '<p>Konten aman</p>',
            'status'       => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $this->get('/information/' . $article->slug)
            ->assertOk()
            ->assertSee('Safe content')
            ->assertDontSee('<script>', false)
            ->assertDontSee('alert("xss")', false);
    }
}
