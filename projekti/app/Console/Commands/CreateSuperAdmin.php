<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create-super-admin';

    protected $description = 'Create the initial platform super administrator';

    public function handle(): int
    {
        if (User::withTrashed()->where('role', 'super_admin')->exists()) {
            $this->error('A super administrator already exists. This command can only bootstrap the first account.');

            return self::FAILURE;
        }

        $name = $this->ask('Administrator name');
        $email = $this->ask('Administrator email');
        $password = $this->secret('Password (minimum 12 characters)');

        if (! is_string($name) || trim($name) === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($password) || strlen($password) < 12
            || User::withTrashed()->where('email', $email)->exists()) {
            $this->error('Provide a valid name, unused email address, and password with at least 12 characters.');

            return self::INVALID;
        }

        User::create([
            'name' => trim($name),
            'email' => $email,
            'role' => 'super_admin',
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        $this->info('Super administrator account created.');

        return self::SUCCESS;
    }
}
