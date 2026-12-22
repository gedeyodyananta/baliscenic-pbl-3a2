<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\User;
use App\Support\AccountSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_rotates_remember_token_and_rejects_a_stale_session(): void
    {
        $customer = $this->customer();
        $oldSnapshot = AccountSession::snapshot($customer);
        $this->actingAs($customer)->post(route('profile.password.update'), [
            'current_password' => 'password123', 'password' => 'new-security-password',
            'password_confirmation' => 'new-security-password',
        ])->assertRedirect(route('profile.index'))->assertSessionHas('success');
        $updated = $customer->fresh();
        $this->assertTrue(Hash::check('new-security-password', $updated->password));
        $this->assertNotSame('test-remember-token', $updated->remember_token);
        $this->get(route('profile.index'))->assertOk();
        $this->actingAs($updated)->withSession([AccountSession::KEY => $oldSnapshot])
            ->get(route('profile.index'))->assertRedirect(route('login'));
    }

    public function test_legacy_sessions_require_credentials_even_with_an_old_password_snapshot(): void
    {
        $customer = $this->customer();
        Auth::setUser($customer);
        $this->withSession(['password_hash_web' => Auth::guard()->hashPasswordForCookie($customer->password)])
            ->get(route('profile.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.submit'), ['email' => $customer->email, 'password' => 'password123'])
            ->assertRedirect(route('profile.index'))->assertSessionHas(AccountSession::KEY);
        $this->get(route('profile.index'))->assertOk();
    }

    public function test_access_round_trips_invalidate_the_original_session(): void
    {
        $customer = $this->customer();
        $first = AccountSession::snapshot($customer);
        $customer->update(['is_active' => false]);
        $customer->update(['is_active' => true]);
        $this->actingAs($customer)->withSession([AccountSession::KEY => $first])
            ->get(route('profile.index'))->assertRedirect(route('login'));

        $admin = $this->createAdmin();
        $first = AccountSession::snapshot($admin);
        $admin->update(['role' => User::ROLE_CUSTOMER]);
        $admin->update(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->withSession([AccountSession::KEY => $first])
            ->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_customer_keeps_their_session_when_admin_access_is_denied(): void
    {
        $customer = $this->customer();
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('admin.logout'))->assertForbidden();
        $this->assertAuthenticatedAs($customer);
        $this->get(route('profile.index'))->assertOk();
    }

    public function test_remember_me_restores_a_fresh_login_and_is_invalidated_on_account_changes(): void
    {
        $customer = $this->customer();
        $cookieName = Auth::guard()->getRecallerName();
        $legacy = implode('|', [$customer->id, $customer->remember_token, Auth::guard()->hashPasswordForCookie($customer->password)]);
        $this->withCookie($cookieName, $legacy)->get(route('profile.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        $login = $this->post(route('login.submit'), [
            'email' => $customer->email, 'password' => 'password123', 'remember' => true,
        ])->assertRedirect(route('profile.index'));
        $remember = $login->getCookie($cookieName)->getValue();

        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($cookieName, $remember)->get(route('profile.index'))
            ->assertOk()->assertSessionHas(AccountSession::KEY);

        $customer->refresh()->update(['email' => 'updated-security@example.test']);
        $this->flushSession();
        Auth::forgetGuards();
        $this->get(route('profile.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_cannot_delete_a_customer_with_booking_history_or_log_out_via_get(): void
    {
        $customer = $this->customer();
        $admin = $this->createAdmin();
        $destination = Destination::create(['name' => 'Security fixture', 'slug' => 'security-fixture', 'ticket_price' => 10000]);
        $booking = Booking::create([
            'booking_code' => 'BS-SECURITY', 'user_id' => $customer->id, 'destination_id' => $destination->id,
            'customer_name' => $customer->name, 'email' => $customer->email, 'phone' => '081234567890',
            'visit_date' => '2026-12-01', 'ticket_quantity' => 1, 'total_amount' => 10000, 'status' => Booking::STATUS_COMPLETED,
        ]);
        $this->actingAs($admin)->get('/admin/logout')->assertMethodNotAllowed();
        $this->assertAuthenticatedAs($admin);
        $this->delete('/admin/users/'.$customer->id)->assertNotFound();
        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
        $this->assertDatabaseHas('users', ['id' => $customer->id]);
    }

    public function test_customer_access_requires_confirmation_and_records_each_transition_once(): void
    {
        $customer = $this->customer();
        $admin = $this->createAdmin();
        $before = $customer->fresh()->getRawOriginal();
        $session = AccountSession::snapshot($customer);
        $access = route('admin.users.access', $customer);
        $payload = ['action' => 'suspend', 'reason' => 'Support request', 'confirm' => '1'];

        $this->actingAs($customer)->patchJson($access, $payload)->assertForbidden();
        $this->actingAs($admin)->post('/admin/users/'.$customer->id.'/toggle')->assertNotFound();
        $this->patchJson($access, ['action' => 'suspend'])->assertUnprocessable()->assertJsonValidationErrors(['reason', 'confirm']);
        $this->patchJson($access, $payload + ['email' => 'another@example.test', 'role' => User::ROLE_ADMIN])->assertUnprocessable();
        $this->assertDatabaseCount('customer_access_events', 0);
        $this->patch($access, $payload)->assertRedirect(route('admin.users.details', $customer));
        $this->patch($access, $payload)->assertRedirect();
        $this->assertDatabaseCount('customer_access_events', 1);
        $this->assertDatabaseHas('customer_access_events', [
            'customer_id' => $customer->id, 'actor_id' => $admin->id, 'is_active' => false, 'reason' => 'Support request',
        ]);
        $this->assertFalse($customer->fresh()->is_active);

        $this->patch($access, ['action' => 'reactivate', 'reason' => 'Request resolved', 'confirm' => '1'])->assertRedirect();
        $this->assertDatabaseCount('customer_access_events', 2);
        $after = $customer->fresh();
        $this->assertTrue($after->is_active);
        foreach (['name', 'email', 'username', 'role', 'password'] as $field) {
            $this->assertSame($before[$field], $after->getRawOriginal($field));
        }
        $this->assertNotSame($before['remember_token'], $after->remember_token);
        $this->actingAs($after)->withSession([AccountSession::KEY => $session])->get(route('profile.index'))->assertRedirect(route('login'));
    }

    public function test_sign_in_limits_repeated_credentials_without_blocking_another_account(): void
    {
        $url = route('login.submit');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post($url, ['email' => 'limited@example.test', 'password' => 'invalid-password'])->assertRedirect();
        }
        $this->post($url, ['email' => 'limited@example.test', 'password' => 'invalid-password'])->assertTooManyRequests();
        $this->post($url, ['email' => 'different@example.test', 'password' => 'invalid-password'])->assertRedirect();
    }

    private function customer(): User
    {
        $customer = User::create([
            'name' => 'Security customer', 'email' => 'security-customer@example.test',
            'password' => Hash::make('password123'), 'role' => User::ROLE_CUSTOMER, 'is_active' => true,
        ]);
        $customer->forceFill(['remember_token' => 'test-remember-token'])->save();

        return $customer;
    }
}
