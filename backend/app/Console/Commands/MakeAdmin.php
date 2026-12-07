<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class MakeAdmin extends Command
{
    protected $signature = 'solidfit:make-admin {--email=} {--name=} {--role=super_admin}';

    protected $description = 'Create or update an admin account for /admin (email + password login)';

    public function handle(): int
    {
        $email = $this->option('email') ?: text('Email', required: true, validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Invalid email');
        $name = $this->option('name') ?: text('Name', default: 'Admin');
        $pass = password('Password (min 10 chars)', required: true, validate: fn ($v) => strlen($v) >= 10 ? null : 'At least 10 characters');
        $role = in_array($this->option('role'), [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true) ? $this->option('role') : User::ROLE_SUPER_ADMIN;

        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $pass,
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->info("Admin {$user->email} ({$role}) is ready. Log in at ".rtrim(config('app.url'), '/').'/admin');

        return self::SUCCESS;
    }
}
