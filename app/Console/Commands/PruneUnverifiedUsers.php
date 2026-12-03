<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Deletes client sign-ups whose email was never verified (each deletion is audit-logged). */
class PruneUnverifiedUsers extends Command
{
    protected $signature = 'ra:prune-unverified-users {--days=7 : Delete sign-ups older than this many days}';

    protected $description = 'Delete client sign-ups that never verified their email';

    public function handle(): int
    {
        $count = 0;

        User::abandonedSignups()
            ->where('created_at', '<=', now()->subDays(max(1, (int) $this->option('days'))))
            ->lazyById()
            ->each(function (User $user) use (&$count) {
                $user->deleteAbandonedSignup();
                $count++;
            });

        $this->info("Deleted {$count} unverified sign-up(s).");

        return self::SUCCESS;
    }
}
