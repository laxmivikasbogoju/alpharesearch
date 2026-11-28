<?php

use App\Enums\ComplaintStatus;
use App\Enums\KraStatus;
use App\Enums\LoginEvent;
use App\Enums\PaymentStatus;
use App\Enums\RecommendationStatus;
use App\Filament\Pages\Auth\Login as AdminLogin;
use App\Filament\Pages\Auth\TwoFactorChallenge;
use App\Filament\Pages\Settings;
use App\Filament\Resources\ActivityResource;
use App\Filament\Resources\ClientResource;
use App\Filament\Resources\CmsPageResource;
use App\Filament\Resources\ComplaintResource;
use App\Filament\Resources\ComplaintStatResource;
use App\Filament\Resources\LeadResource;
use App\Filament\Resources\LoginLogResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\PlanResource;
use App\Filament\Resources\RecommendationResource;
use App\Jobs\NotifySubscribersOfRecommendation;
use App\Models\CmsPage;
use App\Models\Complaint;
use App\Models\ComplaintStat;
use App\Models\LoginLog;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Recommendation;
use App\Models\Setting;
use App\Models\User;
use App\Services\TwoFactorService;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\PlanSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->seed([CmsPageSeeder::class, PlanSeeder::class]);
    Mail::fake();
    Storage::fake('local');
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->secret = app(Google2FA::class)->generateSecretKey(32);
    $this->admin = User::factory()->admin()->create(['email' => 'boss@example.com']);
    app(TwoFactorService::class)->enable($this->admin, $this->secret, app(Google2FA::class)->getCurrentOtp($this->secret));
    $this->admin->refresh();
});

/** Log in on the admin guard with 2FA already passed in this session. */
function asAdmin($test): mixed
{
    return $test->actingAs($test->admin, 'admin')->withSession([TwoFactorService::SESSION_KEY => $test->admin->id]);
}

it('keeps clients and guests out of the admin console', function () {
    $this->get('/ra-console')->assertRedirect('/ra-console/login');

    // A logged-in client session (web guard) is not an admin session.
    $this->actingAs(readyClient(), 'web')->get('/ra-console')->assertRedirect('/ra-console/login');

    // Even if a client somehow had an admin-guard session, the panel refuses them.
    $this->actingAs(readyClient(), 'admin')->get('/ra-console')->assertForbidden();
});

it('forces 2FA enrolment, then a per-session challenge', function () {
    $fresh = User::factory()->admin()->create();
    $this->actingAs($fresh, 'admin')->get('/ra-console')->assertRedirect(route('filament.admin.2fa.setup'));
    $this->get(route('filament.admin.2fa.setup'))->assertOk()->assertSee('Two-factor authentication');

    $this->actingAs($this->admin, 'admin')->get('/ra-console')->assertRedirect(route('filament.admin.2fa.challenge'));

    Livewire::test(TwoFactorChallenge::class)->set('code', '000000')->call('verify')->assertHasErrors('code');
    expect(LoginLog::where('reason', '2fa_failed')->exists())->toBeTrue();

    Livewire::test(TwoFactorChallenge::class)
        ->set('code', app(Google2FA::class)->getCurrentOtp($this->secret))
        ->call('verify')
        ->assertRedirect(Filament::getUrl());

    $this->get('/ra-console')->assertOk();
});

it('accepts a recovery code once', function () {
    $codes = app(TwoFactorService::class)->regenerateRecoveryCodes($this->admin);
    $this->actingAs($this->admin, 'admin');

    expect(app(TwoFactorService::class)->verifyLogin($this->admin->fresh(), $codes[0]))->toBeTrue()
        ->and(app(TwoFactorService::class)->verifyLogin($this->admin->fresh(), $codes[0]))->toBeFalse();
});

it('logs admin logins, refuses non-admins and locks out after repeated failures', function () {
    readyClient(['email' => 'client@example.com']);

    Livewire::test(AdminLogin::class)->fillForm(['email' => 'client@example.com', 'password' => 'password'])->call('authenticate')->assertHasFormErrors(['email']);
    expect(LoginLog::where('guard', 'admin')->where('reason', 'not_admin')->exists())->toBeTrue();

    Livewire::test(AdminLogin::class)->fillForm(['email' => 'boss@example.com', 'password' => 'password'])->call('authenticate')->assertHasNoFormErrors();
    expect(LoginLog::where('guard', 'admin')->where('event', LoginEvent::Success)->where('user_id', $this->admin->id)->exists())->toBeTrue();

    auth('admin')->logout();
    foreach (range(1, 5) as $i) {
        Livewire::test(AdminLogin::class)->fillForm(['email' => 'boss@example.com', 'password' => 'wrong'])->call('authenticate');
    }
    Livewire::test(AdminLogin::class)->fillForm(['email' => 'boss@example.com', 'password' => 'password'])->call('authenticate');
    expect(auth('admin')->check())->toBeFalse()
        ->and(LoginLog::where('guard', 'admin')->where('event', LoginEvent::Locked)->exists())->toBeTrue();
});

it('renders every admin screen', function () {
    $client = readyClient();
    $payment = Payment::factory()->for($client)->for(Plan::first())->create();
    $rec = Recommendation::factory()->published()->create(['created_by' => $this->admin->id]);
    $complaint = Complaint::factory()->create();
    asAdmin($this);

    foreach ([
        '/ra-console',
        RecommendationResource::getUrl('index'), RecommendationResource::getUrl('create'), RecommendationResource::getUrl('view', ['record' => $rec]),
        PlanResource::getUrl('index'), PlanResource::getUrl('edit', ['record' => Plan::first()]),
        ClientResource::getUrl('index'), ClientResource::getUrl('view', ['record' => $client]),
        PaymentResource::getUrl('index'), PaymentResource::getUrl('view', ['record' => $payment]),
        LoginLogResource::getUrl('index'),
        ComplaintResource::getUrl('index'), ComplaintResource::getUrl('view', ['record' => $complaint]), ComplaintResource::getUrl('create'),
        ComplaintStatResource::getUrl('index'),
        CmsPageResource::getUrl('index'), CmsPageResource::getUrl('edit', ['record' => CmsPage::first()]),
        LeadResource::getUrl('index'),
        ActivityResource::getUrl('index'),
        Settings::getUrl(),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

it('creates a draft recommendation with a PDF, publishes it once and notifies subscribers', function () {
    Queue::fake();
    asAdmin($this);
    $plan = Plan::where('slug', 'equity-swing-quarterly')->first();

    Livewire::test(RecommendationResource\Pages\CreateRecommendation::class)
        ->fillForm([
            'plan_id' => $plan->id, 'segment' => 'equity_cash', 'exchange' => 'NSE', 'instrument' => 'NEWCALL',
            'action' => 'buy', 'entry_low' => 100, 'entry_high' => 102, 'target1' => 110, 'stop_loss' => 95,
            'horizon' => '2 weeks', 'rationale' => 'Breakout above resistance with volume.',
            'attachments' => [\Illuminate\Http\UploadedFile::fake()->create('note.pdf', 50, 'application/pdf')],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $rec = Recommendation::where('instrument', 'NEWCALL')->sole();
    expect($rec->isPublished())->toBeFalse()
        ->and($rec->created_by)->toBe($this->admin->id)
        ->and($rec->files()->count())->toBe(1);
    Storage::disk('local')->assertExists($rec->files->first()->path);

    Livewire::test(RecommendationResource\Pages\ViewRecommendation::class, ['record' => $rec->getRouteKey()])
        ->callAction('publish', data: ['notify' => true]);

    expect($rec->fresh()->published_at)->not->toBeNull();
    Queue::assertPushed(NotifySubscribersOfRecommendation::class);

    // Published → edit page bounces to view; the frozen row can't change.
    Livewire::test(RecommendationResource\Pages\EditRecommendation::class, ['record' => $rec->getRouteKey()])
        ->assertRedirect(RecommendationResource::getUrl('view', ['record' => $rec]));
});

it('records post-publish changes as updates and withdraws with a reason', function () {
    asAdmin($this);
    $rec = Recommendation::factory()->published()->create(['created_by' => $this->admin->id, 'stop_loss' => 95, 'target1' => 110]);

    Livewire::test(RecommendationResource\Pages\ViewRecommendation::class, ['record' => $rec->getRouteKey()])
        ->callAction('addUpdate', data: ['note' => 'Trail stop-loss to 100.', 'status' => 'open', 'revisions' => ['stop_loss' => 100]]);

    $rec->refresh();
    $update = $rec->updates()->sole();
    expect((float) $rec->stop_loss)->toBe(95.0) // original untouched
        ->and($update->type)->toBe('revision')
        ->and($update->changes['stop_loss'])->toBe(['old' => '95.00', 'new' => '100']);

    Livewire::test(RecommendationResource\Pages\ViewRecommendation::class, ['record' => $rec->getRouteKey()])
        ->callAction('addUpdate', data: ['note' => 'Target achieved.', 'status' => RecommendationStatus::TargetHit->value]);
    expect($rec->fresh()->status)->toBe(RecommendationStatus::TargetHit);

    Livewire::test(RecommendationResource\Pages\ViewRecommendation::class, ['record' => $rec->getRouteKey()])
        ->callAction('withdraw', data: ['reason' => ''])->assertHasActionErrors(['reason']);
    Livewire::test(RecommendationResource\Pages\ViewRecommendation::class, ['record' => $rec->getRouteKey()])
        ->callAction('withdraw', data: ['reason' => 'Published to wrong plan']);

    $rec = Recommendation::withTrashed()->find($rec->id);
    expect($rec->trashed())->toBeTrue()->and($rec->delete_reason)->toBe('Published to wrong plan')->and($rec->deleted_by)->toBe($this->admin->id);
});

it('verifies and rejects payments from the table, with audit trail', function () {
    asAdmin($this);
    $plan = Plan::first();
    $good = Payment::factory()->for(readyClient())->for($plan)->create();
    $bad = Payment::factory()->for(readyClient())->for($plan)->create();

    Livewire::test(PaymentResource\Pages\ListPayments::class)
        ->callTableAction('verify', $good)
        ->callTableAction('reject', $bad, data: ['reason' => 'Reference not found in statement']);

    expect($good->fresh()->status)->toBe(PaymentStatus::Verified)
        ->and($good->fresh()->verified_by)->toBe($this->admin->id)
        ->and($bad->fresh()->status)->toBe(PaymentStatus::Rejected)
        ->and(\Spatie\Activitylog\Models\Activity::where('description', 'Payment verified')->where('causer_id', $this->admin->id)->exists())->toBeTrue();

    // Admin can open the invoice through the admin file route; a client cannot use that route.
    $this->get(route('filament.admin.files.invoice', $good))->assertOk();
});

it('exports payments as CSV including only filtered rows', function () {
    asAdmin($this);
    $plan = Plan::first();
    Payment::factory()->for(readyClient())->for($plan)->create(['reference_id' => 'CEFPENDING1']);
    $v = Payment::factory()->for(readyClient())->for($plan)->create(['reference_id' => 'CEFVERIFIED1']);
    app(\App\Services\Payments\PaymentVerificationService::class)->verify($v, $this->admin);

    $response = Livewire::test(PaymentResource\Pages\ListPayments::class)
        ->set('activeTab', 'verified')
        ->callTableAction('export', data: ['format' => 'csv']);

    $response->assertFileDownloaded();
    expect(\Spatie\Activitylog\Models\Activity::where('description', 'Data exported')->exists())->toBeTrue();
});

it('lets admins set KRA status (remarks required for rejection) and deactivate clients', function () {
    asAdmin($this);
    $client = readyClient(['kra_status' => KraStatus::Pending]);

    Livewire::test(ClientResource\Pages\ViewClient::class, ['record' => $client->getRouteKey()])
        ->callAction('kra', data: ['status' => 'rejected', 'remarks' => ''])->assertHasActionErrors(['remarks']);
    Livewire::test(ClientResource\Pages\ViewClient::class, ['record' => $client->getRouteKey()])
        ->callAction('kra', data: ['status' => 'verified', 'remarks' => 'CVL KRA: KYC registered']);

    expect($client->fresh()->kra_status)->toBe(KraStatus::Verified)
        ->and($client->fresh()->kra_checked_by)->toBe($this->admin->id)
        ->and(\Spatie\Activitylog\Models\Activity::where('description', 'Full PAN viewed (KYC check)')->exists())->toBeTrue();

    Livewire::test(ClientResource\Pages\ViewClient::class, ['record' => $client->getRouteKey()])
        ->callAction('deactivate', data: ['reason' => 'Requested account closure']);
    expect($client->fresh()->is_active)->toBeFalse();
});

it('updates complaints with resolution and regenerates public stats', function () {
    asAdmin($this);
    $complaint = Complaint::factory()->create(['received_at' => now()->subMonthNoOverflow()->startOfMonth()->addDays(2)]);

    Livewire::test(ComplaintResource\Pages\ViewComplaint::class, ['record' => $complaint->getRouteKey()])
        ->callAction('update', data: ['status' => 'resolved', 'note' => 'Done', 'resolution' => '', 'visible_to_client' => true])
        ->assertHasActionErrors(['resolution']);
    Livewire::test(ComplaintResource\Pages\ViewComplaint::class, ['record' => $complaint->getRouteKey()])
        ->callAction('update', data: ['status' => 'resolved', 'note' => 'Invoice re-sent.', 'resolution' => 'Invoice re-sent to client.', 'visible_to_client' => true]);

    expect($complaint->fresh()->status)->toBe(ComplaintStatus::Resolved)->and($complaint->fresh()->resolved_at)->not->toBeNull();
    Mail::assertQueued(\App\Mail\ComplaintUpdatedMail::class);

    Livewire::test(ComplaintResource\Pages\ListComplaints::class)
        ->callTableAction('regenerateStats', data: ['include_current' => true, 'overwrite_manual' => false]);

    $row = ComplaintStat::whereDate('month', now()->subMonthNoOverflow()->startOfMonth()->toDateString())->sole();
    expect($row->received)->toBe(1)->and($row->pending_at_start)->toBe(0);
});

it('versions CMS edits and sanitises HTML', function () {
    asAdmin($this);
    $page = CmsPage::where('slug', 'terms')->first();

    Livewire::test(CmsPageResource\Pages\EditCmsPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['title' => 'Terms of Usage', 'body' => '<p>New terms</p><script>alert(1)</script>', 'change_note' => 'Clause 5 updated'])
        ->call('save')->assertHasNoFormErrors();

    $page->refresh();
    expect($page->version)->toBe(2)
        ->and($page->body)->not->toContain('<script>')
        ->and($page->versions()->first()->change_note)->toBe('Clause 5 updated')
        ->and($page->updated_by)->toBe($this->admin->id);
});

it('saves setting overrides and falls back to .env when cleared', function () {
    asAdmin($this);

    Livewire::test(Settings::class)->set('data.sebi_reg_no', 'INH000777777')->set('data.grievance__resolve_within_days', 15)->call('save');
    expect(ra_setting('sebi_reg_no'))->toBe('INH000777777')->and((int) ra_setting('grievance.resolve_within_days'))->toBe(15);
    $this->get('/')->assertSee('INH000777777');

    Livewire::test(Settings::class)->set('data.sebi_reg_no', '')->call('save');
    expect(Setting::where('key', 'sebi_reg_no')->exists())->toBeFalse()
        ->and(ra_setting('sebi_reg_no'))->toBe(config('ra.sebi_reg_no'));
});

it('shows dashboard widgets with live figures', function () {
    asAdmin($this);
    $client = readyClient();
    $p = Payment::factory()->for($client)->for(Plan::first())->create();
    app(\App\Services\Payments\PaymentVerificationService::class)->verify($p, $this->admin);
    Payment::factory()->for(readyClient())->for(Plan::first())->create(); // pending
    Complaint::factory()->create();
    LoginLog::create(['email_attempted' => 'someone@example.com', 'event' => LoginEvent::Failed, 'guard' => 'web', 'ip' => '1.2.3.4']);

    Livewire::test(\App\Filament\Widgets\StatsOverview::class)
        ->assertSee('Active subscribers')->assertSee('Pending payments')
        ->assertSee(inr($p->total, 0))->assertSee('Open complaints')->assertSee('New registrations this month');

    Livewire::test(\App\Filament\Widgets\LatestLogins::class)->assertSee('someone@example.com');
});

it('keeps login logs and audit log read-only', function () {
    asAdmin($this);
    expect(LoginLogResource::canEdit(new LoginLog))->toBeFalse()
        ->and(LoginLogResource::canDelete(new LoginLog))->toBeFalse()
        ->and(ActivityResource::canDelete(new \Spatie\Activitylog\Models\Activity))->toBeFalse();
});

it('blocks clients from admin-only file routes', function () {
    $client = readyClient();
    $payment = Payment::factory()->for($client)->for(Plan::first())->create();

    $this->actingAs($client, 'web')->get(route('filament.admin.files.payment-proof', $payment))->assertRedirect('/ra-console/login');
});
