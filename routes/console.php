<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduler — driven by ONE cron entry on Hostinger (hPanel → Advanced → Cron Jobs, every minute):
|   cd /home/USER/alpharesearch && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
|--------------------------------------------------------------------------
| Times are Asia/Kolkata (app timezone).
| Login logs and the audit log are never pruned: SEBI requires records to be kept for at least 5 years.
*/

// Queue worker for shared hosting (no supervisor): drains the database queue every minute, then exits.
Schedule::command('queue:work --stop-when-empty --tries=3 --backoff=60 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->name('queue-worker');

// Subscriptions
Schedule::command('ra:expire-subscriptions')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('ra:send-renewal-reminders')->dailyAt('09:00')->withoutOverlapping();

// Monthly complaint statistics for the public disclosure (SEBI: updated by the 7th of each month).
Schedule::command('ra:complaint-stats')->monthlyOn(1, '00:30')->withoutOverlapping();

// Backups (spatie/laravel-backup): database + private uploads, emailed on success/failure.
Schedule::command('backup:clean')->dailyAt('01:30')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('03:00');

// Housekeeping
Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:30'); // keep failed jobs 30 days
Schedule::command('auth:clear-resets')->dailyAt('03:40');
Schedule::command('ra:prune-unverified-users')->dailyAt('03:50')->withoutOverlapping(); // frees emails of abandoned sign-ups
