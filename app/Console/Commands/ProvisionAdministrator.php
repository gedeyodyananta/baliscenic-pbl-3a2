<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProvisionAdministrator extends Command
{
    protected $signature = 'admin:provision {username}
        {--name= : Name of a new administrator}
        {--email= : Email of a new administrator}
        {--rotate-password : Change the password of an existing administrator}
        {--password-stdin : Read one password line from standard input}';

    protected $description = 'Create an administrator or rotate an existing administrator password';

    public function handle(): int
    {
        if (PHP_SAPI !== 'cli') {
            return self::FAILURE;
        }

        $username = $this->argument('username');
        $rotate = $this->option('rotate-password');
        $attributes = ['username' => $username, 'name' => $this->option('name'), 'email' => $this->option('email')];
        $existing = User::where('username', $username)->first();

        if ($rotate && ! $existing?->isAdmin()) {
            $this->error('An existing administrator is required for password rotation.');

            return self::FAILURE;
        }
        if (! $rotate && User::where('role', User::ROLE_ADMIN)->exists()) {
            $this->error('An administrator already exists. Use password rotation for the existing account.');

            return self::FAILURE;
        }
        if (! $rotate && ($existing || Validator::make($attributes, [
            'username' => ['required', 'alpha_dash:ascii', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
        ])->fails())) {
            $this->error('Provide an unused username and email, and a name for the new administrator.');

            return self::FAILURE;
        }

        $password = $this->readPassword();
        if ($password === null || ! mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 16
            || strlen($password) > 72 || preg_match('/[\x00-\x1f\x7f]/', $password)) {
            $this->error('Provide matching passwords of at least 16 characters and at most 72 bytes without control characters.');

            return self::FAILURE;
        }

        try {
            if ($rotate) {
                if (! $this->rotatePassword($existing, $password)) {
                    $this->error('The account must still be an administrator and the password must be different.');

                    return self::FAILURE;
                }
            } elseif (! $this->createAdministrator($attributes, $password)) {
                $this->error('An administrator already exists. Use password rotation for the existing account.');

                return self::FAILURE;
            }
        } catch (QueryException) {
            $this->error('The administrator could not be saved. Check database availability and account uniqueness.');

            return self::FAILURE;
        }

        $this->info($rotate ? 'Administrator password rotated and prior sessions invalidated.' : 'Administrator created.');

        return self::SUCCESS;
    }

    private function createAdministrator(array $attributes, string $password): bool
    {
        $hashedPassword = Hash::make($password);

        return DB::transaction(function () use ($attributes, $hashedPassword): bool {
            if (User::where('role', User::ROLE_ADMIN)->lockForUpdate()->get(['id'])->isNotEmpty()) {
                return false;
            }

            User::create($attributes + [
                'password' => $hashedPassword,
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ]);

            return true;
        }, 3);
    }

    private function readPassword(): ?string
    {
        if ($this->option('password-stdin')) {
            $line = fgets(STDIN, 75);

            return $line === false ? null : rtrim($line, "\r\n");
        }
        if (! $this->input->isInteractive()) {
            return null;
        }

        $password = $this->secret('New administrator password', false);
        $confirmation = $this->secret('Confirm administrator password', false);

        return $password === $confirmation ? $password : null;
    }

    private function rotatePassword(User $existing, string $password): bool
    {
        return DB::transaction(function () use ($existing, $password): bool {
            $user = User::whereKey($existing->id)->lockForUpdate()->first();
            if (! $user?->isAdmin() || $user->username !== $existing->username || Hash::check($password, $user->password)) {
                return false;
            }

            return $user->update(['password' => Hash::make($password)]);
        }, 3);
    }
}
