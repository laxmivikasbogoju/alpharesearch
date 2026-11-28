<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Console\Command;

/** Marks active subscriptions whose end date has passed as expired (each change is audit-logged). */
class ExpireSubscriptions extends Command
{
    protected $signature = 'ra:expire-subscriptions';

    protected $description = 'Mark subscriptions past their end date as expired';

    public function handle(): int
    {
        $count = 0;

        Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->where('ends_at', '<=', now())
            ->lazyById()
            ->each(function (Subscription $sub) use (&$count) {
                $sub->update(['status' => SubscriptionStatus::Expired]);
                $count++;
            });

        $this->info("Expired {$count} subscription(s).");

        return self::SUCCESS;
    }
}
