<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AccountSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_and_default_seeders_provision_no_administrators(): void
    {
        $this->seed();

        $this->assertDatabaseMissing('users', ['role' => User::ROLE_ADMIN]);
    }

    public function test_provisioning_creates_only_an_explicitly_requested_administrator(): void
    {
        $password = Hash::make(Str::random(32));
        $options = [
            'username' => 'travel-admin',
            '--name' => 'Travel administrator',
            '--email' => 'travel-admin@example.test',
        ];

        $this->artisan('admin:provision', $options)
            ->expectsQuestion('New administrator password', $password)
            ->expectsQuestion('Confirm administrator password', $password)
            ->assertSuccessful();

        $admin = User::where('username', 'travel-admin')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check($password, $admin->password));

        $this->artisan('admin:provision', $options)->assertFailed();
        $this->artisan('admin:provision', [
            'username' => 'second-admin',
            '--name' => 'Second Administrator',
            '--email' => 'second-admin@example.test',
        ])->assertFailed();
        $this->assertDatabaseCount('users', 1);

        $this->post(route('admin.login.post'), ['username' => $admin->username, 'password' => $password])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_rotation_preserves_the_admin_and_invalidates_the_previous_login(): void
    {
        $oldPassword = Str::random(32);
        $newPassword = Str::random(32);
        $admin = $this->createAdmin([
            'username' => 'existing-admin',
            'role' => User::ROLE_ADMIN,
            'password' => $oldPassword,
            'is_active' => true,
        ]);
        $customer = User::create([
            'name' => 'Existing customer',
            'username' => 'existing-customer',
            'email' => 'existing-customer@example.test',
            'password' => Str::random(32),
            'role' => User::ROLE_CUSTOMER,
        ]);
        $snapshot = AccountSession::snapshot($admin->refresh());
        $before = $admin->getRawOriginal();
        $customerBefore = $customer->refresh()->getRawOriginal();

        $this->artisan('admin:provision', ['username' => $customer->username, '--rotate-password' => true])
            ->assertFailed();
        $this->artisan('admin:provision', ['username' => $admin->username, '--rotate-password' => true])
            ->expectsQuestion('New administrator password', $newPassword)
            ->expectsQuestion('Confirm administrator password', $newPassword)
            ->assertSuccessful();

        $admin->refresh();
        $this->assertTrue(Hash::check($newPassword, $admin->password));
        $this->assertFalse(Hash::check($oldPassword, $admin->password));
        foreach (['id', 'name', 'username', 'email', 'role', 'is_active'] as $field) {
            $this->assertSame($before[$field], $admin->getRawOriginal($field));
        }
        $this->assertNotSame($before['auth_version'], $admin->auth_version);
        $this->assertNotSame($before['remember_token'], $admin->remember_token);
        $this->assertSame($customerBefore, $customer->fresh()->getRawOriginal());

        $this->actingAs($admin)->withSession([AccountSession::KEY => $snapshot])
            ->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
