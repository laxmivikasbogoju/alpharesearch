<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionExpiringMail;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Emails clients 7 days and 1 day before a subscription ends. Each reminder is sent once
 * (reminder_7_sent_at / reminder_1_sent_at). Skipped when the client has already renewed
 * (a later subscription to the same plan is queued) or the account is inactive.
 */
class SendRenewalReminders extends Command
{
    protected $signature = 'ra:send-renewal-reminders';

    protected $description = 'Send 7-day and 1-day subscription expiry reminders';

    public function handle(): int
    {
        $sent = 0;

        Subscription::query()
            ->currentlyActive()
            ->where('ends_at', '<=', now()->addDays(7))
            ->where(fn ($query) => $query->whereNull('reminder_7_sent_at')->orWhere(
                fn ($q2) => $q2->whereNull('reminder_1_sent_at')->where('ends_at', '<=', now()->addDay())
            ))
            ->with(['user', 'plan'])
            ->lazyById()
            ->each(function (Subscription $sub) use (&$sent) {
                if (! $sub->user?->is_active || $this->hasRenewed($sub)) {
                    return;
                }

                $oneDay = $sub->ends_at->lte(now()->addDay());
                $column = $oneDay ? 'reminder_1_sent_at' : 'reminder_7_sent_at';

                if ($sub->{$column} !== null) {
                    return;
                }

                Mail::to($sub->user)->queue(new SubscriptionExpiringMail($sub, $sub->daysRemaining()));

                // Timestamps only (not audited fields): a 1-day reminder also covers the 7-day one.
                $sub->forceFill($oneDay
                    ? ['reminder_1_sent_at' => now(), 'reminder_7_sent_at' => $sub->reminder_7_sent_at ?? now()]
                    : ['reminder_7_sent_at' => now()]
                )->saveQuietly();

                $sent++;
            });

        $this->info("Queued {$sent} reminder(s).");

        return self::SUCCESS;
    }

    private function hasRenewed(Subscription $sub): bool
    {
        return Subscription::query()
            ->where('user_id', $sub->user_id)
            ->where('plan_id', $sub->plan_id)
            ->whereKeyNot($sub->getKey())
            ->where('status', $sub->status)
            ->where('ends_at', '>', $sub->ends_at)
            ->exists();
    }
}
