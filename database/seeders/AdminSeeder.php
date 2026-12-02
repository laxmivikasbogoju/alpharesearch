<?php

namespace Database\Seeders;

use App\Enums\KraStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('ra.seed_admin.email');
        $password = config('ra.seed_admin.password');

        if (! $email || ! $password) {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env before seeding.');
        }

        if (app()->isProduction() && strlen($password) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD must be at least 12 characters in production.');
        }

        $admin = User::firstOrNew(['email' => $email]);

        // Never overwrite an existing admin's password on re-seed.
        if (! $admin->exists) {
            $admin->password = $password;
        }

        $admin->name = $admin->name ?: config('ra.seed_admin.name');
        $admin->role = Role::Admin;
        $admin->kra_status = KraStatus::NotFound; // not applicable to staff
        $admin->is_active = true;
        $admin->email_verified_at ??= now();
        $admin->save();

        $this->command?->info("Admin ready: {$email} (2FA setup will be required on first panel login).");
    }
}
