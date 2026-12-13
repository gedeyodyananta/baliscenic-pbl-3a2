<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_links_to_localized_forgot_and_reset_password_pages(): void
    {
        $this->withSession(['locale' => 'en'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'))
            ->assertSee('Forgot password?');

        $this->withSession(['locale' => 'en'])
            ->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset your password')
            ->assertSee('name="email"', false);

        $this->withSession(['locale' => 'id'])
            ->get(route('password.request'))
            ->assertOk()
            ->assertSee('Atur ulang kata sandi');

        $this->withSession(['locale' => 'en'])
            ->get(route('password.reset', ['token' => 'sample-token', 'email' => 'user@example.com']))
            ->assertOk()
            ->assertSee('Create a new password');

        $this->withSession(['locale' => 'id'])
            ->get(route('password.reset', ['token' => 'sample-token', 'email' => 'user@example.com']))
            ->assertOk()
            ->assertSee('Buat kata sandi baru')
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_reset_link_request_sends_laravels_mail_notification_and_a_generic_response(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'If an account matches that email, check the inbox for a password reset link.');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification, $channels) {
            return \in_array('mail', $channels, true) && filled($notification->token);
        });

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);

        $page = $this->get(route('password.request'))->assertOk()
            ->assertSee('data-site-notice data-type="info"', false);

        $this->assertSame(1, substr_count($page->getContent(), 'If an account matches that email'));
        $this->get(route('password.request'))->assertOk()->assertDontSee('If an account matches that email');
    }

    public function test_reset_email_uses_the_configured_https_application_url(): void
    {
        Notification::fake();
        config(['app.url' => 'https://baliscenic.web.id']);
        $user = $this->createUser();

        $this->from('http://localhost/forgot-password')
            ->post('http://localhost/forgot-password', ['email' => $user->email])
            ->assertRedirect('http://localhost/forgot-password');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, 'https://baliscenic.web.id/reset-password/')
                && str_contains($url, 'email='.urlencode($user->email));
        });
    }

    public function test_reset_email_and_status_are_localized_for_indonesian_users(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->withSession(['locale' => 'id'])
            ->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'Jika email tersebut terdaftar, cek kotak masuk untuk tautan reset kata sandi.');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Permintaan Atur Ulang Kata Sandi'
                && $mail->actionText === 'Atur Ulang Kata Sandi'
                && $mail->introLines[0] === 'Anda menerima email ini karena kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.';
        });
    }

    public function test_unknown_email_gets_the_same_generic_response_without_a_notification(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'unknown@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', 'If an account matches that email, check the inbox for a password reset link.');

        Notification::assertNothingSent();
    }

    public function test_reset_request_validates_email_and_localizes_the_error(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'not-an-email'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => 'Enter a valid email address.',
            ]);

        $this->withSession(['locale' => 'id'])
            ->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'bukan-email'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => 'Masukkan alamat email yang benar.',
            ]);
    }

    public function test_valid_reset_changes_the_password_and_the_token_cannot_be_reused(): void
    {
        Notification::fake();
        $user = $this->createUser();
        $oldSession = \App\Support\AccountSession::snapshot($user);
        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->assertNotEmpty($token);
        $credentials = [
            'email' => $user->email,
            'token' => $token,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ];

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), $credentials)
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Your password has been updated. Sign in with your new password.');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), $credentials)
            ->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors([
                'email' => 'This reset link is invalid or has expired. Request a new one.',
            ]);

        $this->actingAs($user->fresh())->withSession([\App\Support\AccountSession::KEY => $oldSession])
            ->get(route('profile.index'))->assertRedirect(route('login'));
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        Notification::fake();
        $user = $this->createUser();
        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->travel(61)->minutes();

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'email' => $user->email,
                'token' => $token,
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors([
                'email' => 'This reset link is invalid or has expired. Request a new one.',
            ]);

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_reset_password_confirmation_is_validated(): void
    {
        Notification::fake();
        $user = $this->createUser();
        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'email' => $user->email,
                'token' => $token,
                'password' => 'new-password-123',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors([
                'password_confirmation' => 'The password confirmation does not match.',
            ]);
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Password Reset User',
            'email' => 'password-reset@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
    }
}
