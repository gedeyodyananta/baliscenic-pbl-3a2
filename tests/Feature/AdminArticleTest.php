<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminArticleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Article Admin',
            'username' => 'article-admin',
            'email' => 'article-admin@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->customer = User::create([
            'name' => 'Regular Customer',
            'email' => 'customer-article@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    public function test_guest_and_customer_cannot_access_admin_articles(): void
    {
        $this->get('/admin/articles')->assertRedirect('/admin/login');
        $this->actingAs($this->customer)->get('/admin/articles')->assertForbidden();
    }

    public function test_admin_can_view_and_filter_articles(): void
    {
        Article::create([
            'slug' => 'forest-walk',
            'title_en' => 'Forest Walk',
            'title_id' => 'Jalan Hutan',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        Article::create([
            'slug' => 'draft-notes',
            'title_en' => 'Draft Notes',
            'title_id' => 'Catatan Draf',
            'status' => Article::STATUS_DRAFT,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/articles?status=published&search=Forest')
            ->assertOk()
            ->assertSee('Jalan Hutan')
            ->assertDontSee('Catatan Draf');
    }

    public function test_draft_allows_incomplete_bilingual_content_but_published_requires_both(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/articles', [
                'title_en' => 'Draft Only Title',
                'status' => Article::STATUS_DRAFT,
            ])
            ->assertRedirect(route('admin.articles.index'));

        $this->assertDatabaseHas('articles', ['title_en' => 'Draft Only Title', 'status' => Article::STATUS_DRAFT]);

        $this->actingAs($this->admin)
            ->from('/admin/articles/create')
            ->post('/admin/articles', [
                'title_en' => 'Missing ID',
                'content_en' => '<p>Body</p>',
                'status' => Article::STATUS_PUBLISHED,
            ])
            ->assertRedirect('/admin/articles/create')
            ->assertSessionHasErrors(['title_id', 'content_id']);

        $this->get('/admin/articles/create')
            ->assertOk()
            ->assertSee('id="title_id-error"', false)
            ->assertSee('aria-describedby="title_id-error"', false)
            ->assertSee('id="content_id-error"', false)
            ->assertSee('type="datetime-local" id="published_at" name="published_at" class="adm-form-control" lang="id"', false)
            ->assertSee('document.querySelector(\'[aria-invalid="true"]\')?.focus()', false)
            ->assertSee('Perbaiki kesalahan pada formulir berikut.')
            ->assertSee('id="admConfirmModal"', false);
    }

    public function test_admin_can_create_update_cover_and_delete_article(): void
    {
        Storage::fake('public');

        $cover = UploadedFile::fake()->image('cover.jpg', 2400, 1800);

        $this->actingAs($this->admin)
            ->post('/admin/articles', [
                'title_en' => 'Bali Waterfalls',
                'title_id' => 'Air Terjun Bali',
                'content_en' => '<p>English body</p>',
                'content_id' => '<p>Konten Indonesia</p>',
                'status' => Article::STATUS_PUBLISHED,
                'is_important' => '1',
                'cover_image' => $cover,
            ])
            ->assertRedirect(route('admin.articles.index'));

        $article = Article::where('slug', 'bali-waterfalls')->firstOrFail();
        $this->assertTrue($article->is_important);
        $this->assertNotNull($article->cover_image);
        Storage::disk('public')->assertExists($article->cover_image);
        $this->assertStringEndsWith('.webp', $article->cover_image);
        [$width, $height, $type] = getimagesize(Storage::disk('public')->path($article->cover_image));
        $this->assertSame([1920, 1440, IMAGETYPE_WEBP], [$width, $height, $type]);
        $originalPath = $article->cover_image;

        $this->actingAs($this->admin)
            ->put('/admin/articles/'.$article->id, [
                'title_en' => 'Bali Waterfalls Updated',
                'title_id' => 'Air Terjun Bali Diperbarui',
                'content_en' => '<p>Updated EN</p>',
                'content_id' => '<p>Updated ID</p>',
                'status' => Article::STATUS_PUBLISHED,
            ])
            ->assertRedirect(route('admin.articles.index'));

        $this->assertSame($originalPath, $article->fresh()->cover_image);
        $this->assertFalse($article->fresh()->is_important);

        $this->actingAs($this->admin)
            ->delete('/admin/articles/'.$article->id)
            ->assertRedirect(route('admin.articles.index'));

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
        Storage::disk('public')->assertMissing($originalPath);
    }

    public function test_article_html_content_is_sanitized_against_xss(): void
    {
        $dirty = '<p>Safe <strong>text</strong></p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">Bad</a><a href="https://baliscenic.com">Good</a>';

        $this->actingAs($this->admin)
            ->post('/admin/articles', [
                'title_en' => 'Sanitized Article',
                'title_id' => 'Artikel Aman',
                'content_en' => $dirty,
                'content_id' => $dirty,
                'status' => Article::STATUS_PUBLISHED,
            ])
            ->assertRedirect(route('admin.articles.index'));

        $article = Article::where('slug', 'sanitized-article')->firstOrFail();

        $this->assertStringContainsString('<p>Safe <strong>text</strong></p>', $article->content_en);
        $this->assertStringContainsString('https://baliscenic.com', $article->content_en);
        $this->assertStringNotContainsString('<script', $article->content_en);
        $this->assertStringNotContainsString('onerror', $article->content_en);
        $this->assertStringNotContainsString('javascript:', $article->content_en);
    }
}
