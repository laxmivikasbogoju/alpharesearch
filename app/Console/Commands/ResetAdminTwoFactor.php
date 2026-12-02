<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** For an admin who lost both the authenticator app and the recovery codes. Requires server (SSH) access. */
class ResetAdminTwoFactor extends Command
{
    protected $signature = 'ra:reset-admin-2fa {email}';

    protected $description = 'Remove an admin\'s two-factor setup so they must enrol again at next login';

    public function handle(): int
    {
        $admin = User::admins()->where('email', strtolower(trim($this->argument('email'))))->first();

        if (! $admin) {
            $this->error('No admin with that email.');

            return self::FAILURE;
        }

        if (! $this->confirm("Reset two-factor authentication for {$admin->email}?")) {
            return self::FAILURE;
        }

        $admin->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        activity('auth')->performedOn($admin)->log('Admin 2FA reset from the command line');

        $this->info('Done. The admin must set up 2FA again on next login.');

        return self::SUCCESS;
    }
}
