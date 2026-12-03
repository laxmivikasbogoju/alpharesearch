<?php

use App\Enums\ComplaintStatus;
use App\Enums\SubscriptionStatus;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Complaint;
use App\Models\ComplaintStat;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;
use Spatie\Activitylog\Models\Activity;

it('registers every scheduled job on the single cron entry', function () {
    $events = collect(app(Schedule::class)->events())
        ->mapWithKeys(fn ($e) => [preg_replace('/^.*artisan[\'"]? /', '', $e->command) => $e->expression]);

    expect($events)
        ->toHaveKey('ra:expire-subscriptions', '5 0 * * *')
        ->toHaveKey('ra:send-renewal-reminders', '0 9 * * *')
        ->toHaveKey('ra:complaint-stats', '30 0 1 * *')
        ->toHaveKey('backup:run', '0 2 * * *')
        ->toHaveKey('backup:clean', '30 1 * * *')
        ->toHaveKey('queue:prune-failed --hours=720', '30 3 * * *')
        ->toHaveKey('ra:prune-unverified-users', '50 3 * * *')
        ->and($events->keys()->first(fn ($c) => str_starts_with($c, 'queue:work --stop-when-empty')))->not->toBeNull();

    // Login logs must be kept for 5+ years: nothing prunes them.
    expect($events->keys()->filter(fn ($c) => str_contains($c, 'activitylog:clean') || str_contains($c, 'model:prune')))->toBeEmpty();
});

it('expires subscriptions past their end date', function () {
    $ended = Subscription::factory()->create(['starts_at' => now()->subDays(31), 'ends_at' => now()->subMinute()]);
    $running = Subscription::factory()->create();

    $this->artisan('ra:expire-subscriptions')->expectsOutputToContain('Expired 1')->assertSuccessful();

    expect($ended->fresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and($running->fresh()->status)->toBe(SubscriptionStatus::Active)
        ->and(Activity::where('subject_type', Subscription::class)->where('subject_id', $ended->id)->where('event', 'updated')->exists())->toBeTrue();
});

it('sends 7-day and 1-day renewal reminders once each', function () {
    Mail::fake();
    $sub = Subscription::factory()->create(['starts_at' => now()->subDays(24), 'ends_at' => now()->addDays(6)->addHours(2)]);
    $far = Subscription::factory()->create(['ends_at' => now()->addDays(20)]);

    $this->artisan('ra:send-renewal-reminders')->assertSuccessful();
    Mail::assertQueued(SubscriptionExpiringMail::class, fn ($m) => $m->subscription->is($sub) && $m->daysLeft === 7 && $m->hasTo($sub->user->email));
    Mail::assertQueuedCount(1);
    expect($sub->fresh()->reminder_7_sent_at)->not->toBeNull()->and($sub->fresh()->reminder_1_sent_at)->toBeNull();

    $this->artisan('ra:send-renewal-reminders');
    Mail::assertQueuedCount(1); // no duplicate

    $this->travelTo($sub->ends_at->copy()->subHours(20));
    $this->artisan('ra:send-renewal-reminders');
    Mail::assertQueuedCount(2);
    Mail::assertQueued(SubscriptionExpiringMail::class, fn ($m) => $m->daysLeft === 1);
    expect($sub->fresh()->reminder_1_sent_at)->not->toBeNull();

    $this->artisan('ra:send-renewal-reminders');
    Mail::assertQueuedCount(2);
    Mail::assertNotQueued(SubscriptionExpiringMail::class, fn ($m) => $m->subscription->is($far));

    $mail = new SubscriptionExpiringMail($sub->fresh(), 1);
    expect($mail->envelope()->subject)->toContain('ends tomorrow');
    $mail->assertSeeInHtml('Renew subscription')->assertSeeInHtml('CeFCoM');
});

it('skips reminders for clients who already renewed or are deactivated', function () {
    Mail::fake();
    $plan = Plan::factory()->create();
    $renewed = Subscription::factory()->for($plan)->create(['ends_at' => now()->addDays(5)]);
    Subscription::factory()->for($plan)->for($renewed->user)->create(['starts_at' => $renewed->ends_at, 'ends_at' => $renewed->ends_at->copy()->addDays(30)]);

    $inactive = Subscription::factory()->create(['ends_at' => now()->addDays(3)]);
    $inactive->user->forceFill(['is_active' => false])->save();

    $this->artisan('ra:send-renewal-reminders');

    Mail::assertNothingQueued();
});

it('snapshots last month\'s complaint statistics on the 1st, keeping manual rows', function () {
    $this->travelTo(now()->startOfMonth()->setTime(0, 30));
    $lastMonth = now()->subMonthNoOverflow()->startOfMonth();

    Complaint::factory()->count(2)->create(['received_at' => $lastMonth->copy()->addDays(3)]);
    Complaint::factory()->create([
        'received_at' => $lastMonth->copy()->addDays(5),
        'resolved_at' => $lastMonth->copy()->addDays(9),
        'status' => ComplaintStatus::Resolved,
    ]);

    $this->artisan('ra:complaint-stats')->expectsOutputToContain('Wrote 1')->assertSuccessful();

    $row = ComplaintStat::whereDate('month', $lastMonth->toDateString())->first();
    expect($row->received)->toBe(3)->and($row->resolved)->toBe(1)->and($row->pending_at_end)->toBe(2);

    $row->update(['received' => 99, 'is_manual' => true]);
    $this->artisan('ra:complaint-stats');
    expect($row->fresh()->received)->toBe(99);

    $this->artisan('ra:complaint-stats', ['--month' => 'not-a-month'])->assertExitCode(2);
});

it('drains the database queue from the scheduler', function () {
    config(['queue.default' => 'database']);
    Mail::to('client@example.com')->queue(new SubscriptionExpiringMail(Subscription::factory()->create(), 7));
    expect(DB::table('jobs')->count())->toBe(1);

    // --memory: the whole test suite shares one process, so the default 128 MB limit is already used up.
    $this->artisan('queue:work', ['--stop-when-empty' => true, '--tries' => 3, '--memory' => 2048])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0)->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('creates admins and resets admin 2FA from the command line', function () {
    $this->artisan('ra:make-admin', ['email' => 'Ops@Example.com', '--name' => 'Ops'])
        ->expectsQuestion('Password (min 12 characters, letters and numbers)', 'short')
        ->assertFailed();

    $this->artisan('ra:make-admin', ['email' => 'Ops@Example.com', '--name' => 'Ops'])
        ->expectsQuestion('Password (min 12 characters, letters and numbers)', 'Long-Enough-Pass-1')
        ->assertSuccessful();

    $admin = App\Models\User::where('email', 'ops@example.com')->firstOrFail();
    expect($admin->isAdmin())->toBeTrue()->and($admin->canAccessPanel(Filament\Facades\Filament::getPanel('admin')))->toBeTrue();

    $admin->forceFill(['two_factor_secret' => 'SECRET', 'two_factor_confirmed_at' => now()])->save();
    $this->artisan('ra:reset-admin-2fa', ['email' => 'ops@example.com'])
        ->expectsConfirmation('Reset two-factor authentication for ops@example.com?', 'yes')
        ->assertSuccessful();
    expect($admin->fresh()->two_factor_confirmed_at)->toBeNull();

    $client = readyClient();
    $this->artisan('ra:reset-admin-2fa', ['email' => $client->email])->assertFailed();
});
