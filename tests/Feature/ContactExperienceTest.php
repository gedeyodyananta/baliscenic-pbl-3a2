<?php

namespace Tests\Feature;

use App\Mail\ContactInquiryMail;
use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ContactExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
    }

    public function test_contact_page_uses_the_shared_public_navigation_and_editorial_hero(): void
    {
        $html = $this->get(route('contact'))
            ->assertOk()
            ->assertSee('images/home-hero-coastal-landscape.webp', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertSee('data-tone="ivory"', false)
            ->assertSee('id="homeNavigationTrigger"', false)
            ->assertSee('id="homeNavigationPanel"', false)
            ->assertSee(route('information.index'), false)
            ->assertSee('mailto:baliscenic1@gmail.com', false)
            ->assertDontSee('Jalan Raya Penelokan')
            ->assertDontSee('stewards@baliscenic.com')
            ->getContent();

        preg_match('/<nav class="home-navigation-links"[^>]*>(.*?)<\/nav>/s', $html, $navigation);

        $this->assertNotEmpty($navigation[1] ?? null);
        $this->assertSame(
            implode(' ', [
                __('app.nav_home'),
                __('app.nav_destinations'),
                __('app.nav_about'),
                __('app.nav_information'),
                __('app.nav_contact'),
            ]),
            \Illuminate\Support\Str::squish(strip_tags($navigation[1]))
        );
    }

    public function test_contact_page_localizes_support_and_assistance_in_indonesian(): void
    {
        $this->post(route('lang.switch', 'id'));

        $response = $this->get(route('contact'))
            ->assertOk()
            ->assertSee(__('app.contact_hero_title'))
            ->assertSee(__('app.contact_explore_title'))
            ->assertSee('baliscenic1@gmail.com')
            ->assertSee('https://wa.me/62881081111791', false);

        $this->assertStringNotContainsString('Contact support for your Bali journey', $response->getContent());
    }

    public function test_contact_page_features_the_latest_three_published_information_articles(): void
    {
        Article::query()->delete();

        $articles = [];
        foreach (['coastal-guide', 'forest-guide', 'waterfall-guide', 'older-guide'] as $index => $slug) {
            $articles[] = Article::create([
                'slug' => $slug,
                'title_en' => 'Published article ' . ($index + 1),
                'title_id' => 'Artikel terbit ' . ($index + 1),
                'excerpt_en' => 'Existing English excerpt ' . ($index + 1),
                'excerpt_id' => 'Ringkasan bahasa Indonesia ' . ($index + 1),
                'content_en' => '<p>Existing content.</p>',
                'content_id' => '<p>Konten yang ada.</p>',
                'category_en' => 'Field Notes',
                'category_id' => 'Catatan',
                'status' => Article::STATUS_PUBLISHED,
                'published_at' => now()->subDays($index + 1),
            ]);
        }

        Article::create([
            'slug' => 'draft-guide',
            'title_en' => 'Draft article',
            'title_id' => 'Artikel draf',
            'content_en' => '<p>Draft.</p>',
            'content_id' => '<p>Draf.</p>',
            'status' => Article::STATUS_DRAFT,
        ]);
        Article::create([
            'slug' => 'future-guide',
            'title_en' => 'Future article',
            'title_id' => 'Artikel mendatang',
            'content_en' => '<p>Future.</p>',
            'content_id' => '<p>Mendatang.</p>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->get(route('contact'))->assertOk();
        $html = $response->getContent();

        $response->assertSee(__('app.contact_explore_title'))
            ->assertSee(__('app.contact_explore_all_articles'))
            ->assertSee(route('information.index'), false)
            ->assertDontSee('contact-booking');
        $this->assertSame(3, substr_count($html, 'class="contact-explore-story '));
        $this->assertStringNotContainsString('Published article 4', $html);
        $this->assertStringNotContainsString('Draft article', $html);
        $this->assertStringNotContainsString('Future article', $html);

        foreach (array_slice($articles, 0, 3) as $index => $article) {
            $response->assertSee('Published article ' . ($index + 1))
                ->assertSee('Existing English excerpt ' . ($index + 1))
                ->assertSee('href="' . route('information.show', ['slug' => $article->slug, 'from' => 'contact']) . '"', false)
                ->assertSee('class="contact-explore-story__cover"', false);

            $this->get(route('information.show', $article->slug))->assertOk();
        }
    }

    public function test_contact_waterfall_article_uses_existing_waterfall_photography_without_a_cover(): void
    {
        Storage::fake('public');
        $article = Article::create([
            'slug' => 'destinasi-air-terjun-bali',
            'title_en' => '5 Hidden Waterfalls in Bali You Must Visit',
            'title_id' => '5 Air Terjun Tersembunyi di Bali',
            'content_en' => '<p>Waterfalls in Bali.</p>',
            'content_id' => '<p>Air terjun di Bali.</p>',
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $urls = [route('contact'), route('information.index'), route('information.show', $article->slug)];
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('src="' . asset('images/destinations/twin-waterfalls.webp') . '"', false);
        }

        $article->update(['cover_image' => 'articles/waterfalls.webp']);
        $this->get(route('information.show', $article->slug))
            ->assertOk()
            ->assertSee('src="' . asset('images/destinations/twin-waterfalls.webp') . '"', false);

        Storage::disk('public')->put($article->cover_image, file_get_contents(public_path('images/destinations/twin-waterfalls.webp')));
        $uploadedUrl = Storage::disk('public')->url($article->cover_image);
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('src="' . $uploadedUrl . '"', false);
        }
    }

    public function test_contact_form_can_preselect_supported_subjects_from_query(): void
    {
        foreach (['booking', 'payment', 'destination'] as $topic) {
            $this->get(route('contact', ['subject' => $topic]) . '#contact-form')
                ->assertOk()
                ->assertSee('value="' . $topic . '" selected', false);
        }
    }

    public function test_contact_form_sends_a_localized_email_to_the_verified_support_address(): void
    {
        Mail::fake();

        $response = $this->post(route('contact.submit'), [
            'nama' => 'QA Tester',
            'email' => 'qa@example.com',
            'telepon' => '+6281234567890',
            'subjek' => 'payment',
            'booking_ref' => 'BS-1234',
            'pesan' => 'I need help with my payment.',
            'persetujuan' => '1',
        ]);

        $response->assertRedirect(route('contact'))
            ->assertSessionHas('success', __('app.contact_success'));

        Mail::assertSent(ContactInquiryMail::class, function (ContactInquiryMail $mail): bool {
            return $mail->hasTo('baliscenic1@gmail.com')
                && $mail->hasReplyTo('qa@example.com')
                && $mail->inquiry['email'] === 'qa@example.com'
                && $mail->inquiry['nama'] === 'QA Tester'
                && $mail->inquiry['subjek'] === 'payment'
                && $mail->inquiry['booking_ref'] === 'BS-1234'
                && $mail->inquiry['pesan'] === 'I need help with my payment.';
        });
    }

    public function test_contact_phone_is_optional_and_only_valid_strings_are_saved(): void
    {
        Mail::fake();
        $url = route('contact.submit');
        $payload = [
            'nama' => 'QA Tester',
            'email' => 'qa@example.com',
            'pesan' => 'Please help with my visit.',
            'persetujuan' => '1',
        ];

        foreach ([null, '081234567890', '+442079460958'] as $phone) {
            $this->postJson($url, $payload + ['telepon' => $phone])->assertOk();
            $this->assertDatabaseHas('contact_inquiries', ['phone' => $phone]);
        }

        $invalidNumbers = [' ', '0812 3456 7890', '08AB34567890', '++6281234567890', '+123', '0812345678901234', 81234567890];
        foreach ($invalidNumbers as $index => $phone) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.($index + 1)])
                ->postJson($url, $payload + ['telepon' => $phone])
                ->assertUnprocessable()
                ->assertJsonPath('errors.telepon.0', __('app.phone_invalid', [], 'en'));
        }
        $this->assertDatabaseCount('contact_inquiries', 3);
        Mail::assertSentCount(3);
    }

    public function test_inline_contact_submission_keeps_validation_and_mail_feedback(): void
    {
        Mail::fake();
        $url = route('contact.submit');
        $payload = ['nama' => 'QA Tester', 'email' => 'qa@example.com', 'pesan' => 'Please help with my visit.'];

        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('persetujuan');
        $this->postJson($url, $payload + ['persetujuan' => '1'])->assertOk()->assertJsonPath('message', __('app.contact_success'));
        Mail::assertSent(ContactInquiryMail::class, 1);

        config(['mail.default' => 'log']);
        $this->postJson($url, $payload + ['persetujuan' => '1'])->assertStatus(503)->assertJsonPath('message', __('app.contact_error'));
        Mail::assertSent(ContactInquiryMail::class, 1);
    }

    public function test_contact_inbox_and_dashboard_track_unread_messages(): void
    {
        Mail::fake();
        $this->postJson(route('contact.submit'), [
            'nama' => 'Inbox customer', 'email' => 'inquiry@example.test',
            'pesan' => 'A private booking question.', 'persetujuan' => '1',
        ])->assertOk();
        $inquiry = \App\Models\ContactInquiry::sole();
        $this->assertNull($inquiry->read_at);

        $this->get(route('admin.system-feedback.inquiries'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->createAdmin())->getJson(route('admin.activity-counts'))->assertJsonPath('feedback', 1);
        $this->get(route('admin.dashboard', ['month' => '2026-01']))->assertDontSeeText('A private booking question.');
        $url = route('admin.system-feedback.inquiries', ['unread' => 1]);
        $this->get($url)->assertSeeText('A private booking question.');
        $this->from($url)->patch(route('admin.system-feedback.inquiries.read', $inquiry))->assertRedirect($url);
        $this->get($url)->assertDontSeeText('A private booking question.');
        $this->get(route('admin.system-feedback.inquiries'))->assertSeeText('A private booking question.');
        $this->getJson(route('admin.activity-counts'))->assertJsonPath('feedback', 0);
    }

    public function test_contact_form_limits_submissions_to_five_per_minute_per_ip(): void
    {
        Mail::fake();
        $submission = [
            'nama' => 'QA Tester',
            'email' => 'qa@example.com',
            'pesan' => 'Please help with my booking.',
            'persetujuan' => '1',
        ];

        foreach (range(1, 5) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.55'])
                ->post(route('contact.submit'), $submission)
                ->assertRedirect(route('contact'));
        }

        $this->actingAs(User::create([
            'name' => 'Contact Throttle Customer',
            'email' => 'contact-throttle@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]))
            ->withServerVariables(['REMOTE_ADDR' => '192.0.2.55'])
            ->post(route('contact.submit'), $submission)
            ->assertTooManyRequests();

        Mail::assertSent(ContactInquiryMail::class, 5);
    }

    public function test_contact_email_content_uses_the_selected_locale(): void
    {
        app()->setLocale('id');

        $mail = new ContactInquiryMail([
            'nama' => 'Pengunjung',
            'email' => 'pengunjung@example.com',
            'subjek' => 'payment',
            'pesan' => 'Saya ingin bertanya tentang pembayaran.',
        ]);

        $this->assertSame('Dukungan Bali Scenic: Pertanyaan pembayaran', $mail->envelope()->subject);
        $this->assertStringContainsString('Pertanyaan baru untuk dukungan pelanggan', $mail->render());
    }

    public function test_mail_transport_failure_keeps_input_and_offers_verified_contact_links(): void
    {
        $pendingMail = Mockery::mock(PendingMail::class);
        Mail::shouldReceive('to')->once()->with('baliscenic1@gmail.com')->andReturn($pendingMail);
        $pendingMail->shouldReceive('send')
            ->once()
            ->with(Mockery::type(ContactInquiryMail::class))
            ->andThrow(new RuntimeException('Transport unavailable'));

        $this->from(route('contact'))->post(route('contact.submit'), [
            'nama' => 'QA Tester',
            'email' => 'qa@example.com',
            'pesan' => 'Please keep this message if email fails.',
            'persetujuan' => '1',
        ])->assertRedirect(route('contact'))
            ->assertSessionHas('error', __('app.contact_error'))
            ->assertSessionHas('_old_input.pesan', 'Please keep this message if email fails.');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee(__('app.contact_error'))
            ->assertSee('mailto:baliscenic1@gmail.com', false)
            ->assertSee('https://wa.me/62881081111791', false);
    }

    public function test_log_mailer_does_not_claim_that_an_inquiry_was_delivered(): void
    {
        config(['mail.default' => 'log']);

        $this->post(route('contact.submit'), [
            'nama' => 'QA Tester',
            'email' => 'qa@example.com',
            'pesan' => 'Please deliver this message.',
            'persetujuan' => '1',
        ])->assertRedirect(route('contact'))
            ->assertSessionHas('error', __('app.contact_error'))
            ->assertSessionMissing('success');
    }

    public function test_contact_form_requires_consent_and_keeps_validation_errors_near_fields(): void
    {
        $this->from(route('contact'))->post(route('contact.submit'), [
            'email' => 'not-an-email',
            'pesan' => 'I need help.',
        ])->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['nama', 'email', 'persetujuan']);

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="nama-error"', false)
            ->assertSee('id="email-error"', false);
    }
}
