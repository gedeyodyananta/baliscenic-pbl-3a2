<?php

namespace Tests;

use App\Models\User;
use App\Support\AccountSession;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function createAdmin(array $attributes = []): User
    {
        return User::create($attributes + [
            'name' => 'Test administrator',
            'username' => 'admin-'.Str::lower(Str::random(14)),
            'password' => Str::random(40),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    public function actingAs(Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);

        if ($user instanceof User) {
            $this->withSession([AccountSession::KEY => AccountSession::snapshot($user)]);
        }

        return $this;
    }
}
