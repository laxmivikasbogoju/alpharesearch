<?php

namespace App\Console\Commands;

use App\Enums\KraStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Creates an admin account. Refuses an email that is already registered (clients are never promoted). */
class MakeAdmin extends Command
{
    protected $signature = 'ra:make-admin {email} {--name=}';

    protected $description = 'Create an admin account for the admin console (prompts for the password)';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $name = $this->option('name') ?: $this->ask('Full name');
        $password = $this->secret('Password (min 12 characters, letters and numbers)');

        $validator = Validator::make(
            ['email' => $email, 'name' => $name, 'password' => $password],
            [
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', Password::min(12)->letters()->numbers()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $admin->forceFill([
            'role' => Role::Admin,
            'kra_status' => KraStatus::NotFound,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        activity('auth')->performedOn($admin)->log('Admin account created from the command line');

        $this->info("Admin {$email} created. Two-factor setup is required on first login.");

        return self::SUCCESS;
    }
}
