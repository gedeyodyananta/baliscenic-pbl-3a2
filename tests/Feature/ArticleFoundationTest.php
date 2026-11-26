<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Database\Seeders\ArticleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ArticleFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_can_be_created_and_persisted(): void
    {
        $article = Article::create([
            'slug' => 'bali-highland-guide',
            'title_en' => 'Bali Highland Guide',
            'title_id' => 'Panduan Dataran Tinggi Bali',
            'excerpt_en' => 'Short summary.',
            'excerpt_id' => 'Ringkasan singkat.',
            'content_en' => '<p>English body</p>',
            'content_id' => '<p>Konten Indonesia</p>',
            'category_en' => 'Guide',
            'category_id' => 'Panduan',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'slug' => 'bali-highland-guide',
            'status' => Article::STATUS_PUBLISHED,
        ]);
    }

    public function test_article_slug_must_be_unique(): void
    {
        Article::create([
            'slug' => 'unique-slug',
            'title_en' => 'First',
            'title_id' => 'Pertama',
            'status' => Article::STATUS_DRAFT,
        ]);

        $this->expectException(QueryException::class);

        Article::create([
            'slug' => 'unique-slug',
            'title_en' => 'Second',
            'title_id' => 'Kedua',
            'status' => Article::STATUS_DRAFT,
        ]);
    }

    public function test_article_belongs_to_author_user(): void
    {
        $author = User::create([
            'name' => 'Editor',
            'username' => 'editor-user',
            'email' => 'editor@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $article = Article::create([
            'slug' => 'authored-article',
            'title_en' => 'Authored',
            'title_id' => 'Ditulis',
            'status' => Article::STATUS_DRAFT,
            'user_id' => $author->id,
        ]);

        $this->assertTrue($article->author->is($author));
    }

    public function test_published_scope_excludes_drafts_null_and_future_articles(): void
    {
        $published = Article::create([
            'slug' => 'published-now',
            'title_en' => 'Published',
            'title_id' => 'Terbit',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        Article::create([
            'slug' => 'draft-article',
            'title_en' => 'Draft',
            'title_id' => 'Draf',
            'status' => Article::STATUS_DRAFT,
            'published_at' => now()->subDay(),
        ]);

        Article::create([
            'slug' => 'published-without-date',
            'title_en' => 'No Date',
            'title_id' => 'Tanpa Tanggal',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => null,
        ]);

        Article::create([
            'slug' => 'future-article',
            'title_en' => 'Future',
            'title_id' => 'Mendatang',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->addDay(),
        ]);

        $results = Article::published()->pluck('slug')->all();

        $this->assertSame([$published->slug], $results);
    }

    public function test_localized_helpers_return_active_locale_and_fallback(): void
    {
        $article = Article::create([
            'slug' => 'bilingual-article',
            'title_en' => 'English Title',
            'title_id' => 'Judul Indonesia',
            'excerpt_en' => 'English Excerpt',
            'excerpt_id' => '',
            'content_en' => '<p>English Content</p>',
            'content_id' => '<p>Konten Indonesia</p>',
            'category_en' => 'Travel Tips',
            'category_id' => 'Tips Perjalanan',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $this->assertSame('English Title', $article->localizedTitle('en'));
        $this->assertSame('Judul Indonesia', $article->localizedTitle('id'));
        $this->assertSame('English Excerpt', $article->localizedExcerpt('id'));
        $this->assertSame('<p>Konten Indonesia</p>', $article->localizedContent('id'));
        $this->assertSame('Tips Perjalanan', $article->localizedCategory('id'));
    }

    public function test_article_seeder_is_idempotent_and_preserves_existing_edits(): void
    {
        $this->seed(ArticleSeeder::class);
        $this->assertDatabaseCount('articles', 3);

        $article = Article::where('slug', 'tips-wisata-alam-bali')->firstOrFail();
        $article->update(['title_en' => 'Admin Edited Title']);

        $this->seed(ArticleSeeder::class);

        $this->assertDatabaseCount('articles', 3);
        $this->assertSame('Admin Edited Title', $article->fresh()->title_en);
    }
}
