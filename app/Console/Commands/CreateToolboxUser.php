<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateToolboxUser extends Command
{
    protected $signature = 'toolbox:create-user
                            {username : Unique login username}
                            {--name= : Display name (defaults to username)}
                            {--email= : Optional email address}
                            {--password= : Password (will prompt securely if omitted)}
                            {--role=admin : User role (e.g. admin, staff)}';

    protected $description = 'Create or update an authenticated FPCA Tech Toolbox user';

    public function handle(): int
    {
        $username = trim((string) $this->argument('username'));
        if ($username === '') {
            $this->error('Username cannot be empty.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $username));
        $email = $this->option('email') !== null ? trim((string) $this->option('email')) : null;
        if ($email === '') {
            $email = null;
        }

        $role = trim((string) ($this->option('role') ?: 'admin'));
        $password = (string) ($this->option('password') ?? '');

        if ($password === '') {
            $password = (string) $this->secret('Enter password for '.$username);
            if ($password === '') {
                $this->error('Password cannot be empty.');

                return self::FAILURE;
            }
        }

        $user = User::query()->updateOrCreate(
            ['username' => $username],
            [
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password,
            ],
        );

        $action = $user->wasRecentlyCreated ? 'Created' : 'Updated';
        $this->info("{$action} toolbox user \"{$user->username}\" (role: {$user->role}).");

        return self::SUCCESS;
    }
}
