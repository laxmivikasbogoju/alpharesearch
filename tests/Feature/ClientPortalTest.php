<?php

use App\Enums\ComplaintStatus;
use App\Enums\RecommendationStatus;
use App\Mail\ComplaintAcknowledgedMail;
use App\Mail\NewComplaintMail;
use App\Models\Complaint;
use App\Models\Plan;
use App\Models\Recommendation;
use App\Models\RecommendationFile;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([CmsPageSeeder::class, PlanSeeder::class]);
    Storage::fake('local');
    Mail::fake();

    $this->admin = User::factory()->admin()->create();
    $this->swing = Plan::where('slug', 'equity-swing-quarterly')->first();
    $this->fno = Plan::where('slug', 'derivatives-monthly')->first();

    $this->swingCall = Recommendation::factory()->published(now()->subDays(2))->create([
        'plan_id' => $this->swing->id, 'segment' => 'equity_cash', 'instrument' => 'SWINGCALL', 'created_by' => $this->admin->id,
    ]);
    $this->closedCall = Recommendation::factory()->published(now()->subDays(20))->create([
        'plan_id' => $this->swing->id, 'segment' => 'equity_cash', 'instrument' => 'CLOSEDCALL', 'status' => RecommendationStatus::Closed, 'created_by' => $this->admin->id,
    ]);
    $this->fnoCall = Recommendation::factory()->published()->create([
        'plan_id' => $this->fno->id, 'segment' => 'fno', 'instrument' => 'FNOCALL', 'created_by' => $this->admin->id,
    ]);
    $this->draft = Recommendation::factory()->create([
        'plan_id' => $this->swing->id, 'segment' => 'equity_cash', 'instrument' => 'DRAFTCALL', 'created_by' => $this->admin->id,
    ]);
});

function subscribe(User $user, Plan $plan, string $state = 'active'): Subscription
{
    return match ($state) {
        'expired' => Subscription::factory()->for($user)->for($plan)->expired()->create(),
        'expiring' => Subscription::factory()->for($user)->for($plan)->create(['starts_at' => now()->subDays(28), 'ends_at' => now()->addDays(3)]),
        default => Subscription::factory()->for($user)->for($plan)->create(),
    };
}

function attachFile(Recommendation $rec): RecommendationFile
{
    Storage::disk('local')->put("research/{$rec->id}/note.pdf", '%PDF-1.4 demo');

    return RecommendationFile::create([
        'recommendation_id' => $rec->id, 'disk' => 'local', 'path' => "research/{$rec->id}/note.pdf",
        'original_name' => 'note.pdf', 'mime' => 'application/pdf', 'size' => 13, 'uploaded_by' => $rec->created_by,
    ]);
}

it('shows a locked state with no research to clients without a subscription', function () {
    $this->actingAs(readyClient())->get('/dashboard')
        ->assertOk()
        ->assertSee('Not subscribed')
        ->assertSee('Subscribe to view research')
        ->assertDontSee('SWINGCALL')->assertDontSee('FNOCALL');
});

it('hides research once the subscription has expired', function () {
    $client = readyClient();
    subscribe($client, $this->swing, 'expired');

    $this->actingAs($client)->get('/dashboard')
        ->assertSee('Expired')
        ->assertSee('Your subscription has expired')
        ->assertDontSee('SWINGCALL');
});

it('shows only published research for the client\'s active plans, with disclosure footer and timeline', function () {
    $client = readyClient();
    subscribe($client, $this->swing);
    $this->swingCall->updates()->create(['type' => 'update', 'note' => 'Trail stop-loss to cost.', 'created_by' => $this->admin->id]);

    $this->actingAs($client)->get('/dashboard')
        ->assertOk()
        ->assertSee('Active')
        ->assertSee('SWINGCALL')->assertSee('CLOSEDCALL')
        ->assertDontSee('FNOCALL')->assertDontSee('DRAFTCALL')
        ->assertSee('Trail stop-loss to cost.')
        ->assertSee('Disclosure:')
        ->assertSee(ra_setting('sebi_reg_no'))
        ->assertSee('Registration granted by SEBI');
});

it('shows "Expiring in N days" close to the end date', function () {
    $client = readyClient();
    subscribe($client, $this->swing, 'expiring');

    $this->actingAs($client)->get('/dashboard')->assertSee('Expiring in 3 days')->assertSee('SWINGCALL');
});

it('filters research by status, segment and date range', function () {
    $client = readyClient(['risk_category' => \App\Enums\RiskCategory::Aggressive]);
    subscribe($client, $this->swing);
    subscribe($client, $this->fno);
    $this->actingAs($client);

    $this->get('/dashboard?status=closed')->assertSee('CLOSEDCALL')->assertDontSee('SWINGCALL');
    $this->get('/dashboard?segment=fno')->assertSee('FNOCALL')->assertDontSee('SWINGCALL');
    $this->get('/dashboard?from='.now()->subDays(5)->toDateString().'&to='.now()->toDateString())
        ->assertSee('SWINGCALL')->assertDontSee('CLOSEDCALL');

    // Segment the client isn't subscribed to is rejected.
    $this->get('/dashboard?segment=commodity')->assertSessionHasErrors('segment');
});

it('serves research PDFs only to subscribers of that plan', function () {
    $file = attachFile($this->swingCall);
    $fnoFile = attachFile($this->fnoCall);

    $subscriber = readyClient();
    subscribe($subscriber, $this->swing);
    $this->actingAs($subscriber)->get(route('research.files.download', $file))
        ->assertOk()->assertDownload('note.pdf');
    $this->get(route('research.files.download', $fnoFile))->assertForbidden();

    // No subscription at all → bounced by the `subscribed` middleware.
    $this->actingAs(readyClient())->get(route('research.files.download', $file))->assertRedirect(route('dashboard'));

    // Expired subscriber → bounced too.
    $expired = readyClient();
    subscribe($expired, $this->swing, 'expired');
    $this->actingAs($expired)->get(route('research.files.download', $file))->assertRedirect(route('dashboard'));

    // Guests → login.
    auth()->logout();
    $this->get(route('research.files.download', $file))->assertRedirect(route('login'));
});

it('blocks downloads for drafts and withdrawn (soft-deleted) recommendations', function () {
    $client = readyClient();
    subscribe($client, $this->swing);
    $draftFile = attachFile($this->draft);
    $withdrawnFile = attachFile($this->swingCall);
    $this->swingCall->forceFill(['delete_reason' => 'Withdrawn', 'deleted_by' => $this->admin->id])->saveQuietly();
    $this->swingCall->delete();

    $this->actingAs($client);
    $this->get(route('research.files.download', $draftFile))->assertForbidden();
    $this->get(route('research.files.download', $withdrawnFile))->assertForbidden();
    $this->get('/dashboard')->assertDontSee('SWINGCALL');
});

it('lets a client raise and track a complaint with a ticket number', function () {
    $client = readyClient();

    $this->actingAs($client)->post(route('complaints.store'), [
        'category' => 'service', 'subject' => 'Invoice missing', 'description' => 'I paid last week but did not get my invoice by email.',
    ])->assertRedirect();

    $complaint = Complaint::sole();
    expect($complaint->ticket_no)->toStartWith('GRV-')
        ->and($complaint->user_id)->toBe($client->id)
        ->and($complaint->status)->toBe(ComplaintStatus::Received)
        ->and($complaint->acknowledged_at)->not->toBeNull()
        ->and($complaint->updates()->count())->toBe(1);

    Mail::assertQueued(ComplaintAcknowledgedMail::class, fn ($m) => $m->hasTo($client->email));
    Mail::assertQueued(NewComplaintMail::class, fn ($m) => $m->hasTo(config('ra.notify_email')));

    $this->get(route('complaints.show', $complaint))->assertOk()->assertSee($complaint->ticket_no)->assertSee('SEBI SCORES');
    $this->get(route('complaints.index'))->assertSee($complaint->ticket_no);

    // Internal staff notes stay hidden from the client.
    $complaint->updates()->create(['note' => 'INTERNAL-ONLY note', 'visible_to_client' => false]);
    $this->get(route('complaints.show', $complaint))->assertDontSee('INTERNAL-ONLY note');
});

it('validates complaints and keeps them private to their owner', function () {
    $this->actingAs(readyClient())->post(route('complaints.store'), ['category' => 'nope', 'subject' => 'x', 'description' => 'short'])
        ->assertSessionHasErrors(['category', 'subject', 'description']);

    $other = Complaint::factory()->create(['user_id' => readyClient()->id]);
    $this->get(route('complaints.show', $other))->assertForbidden();
});

it('renders the subscription and profile & KYC pages with masked PAN', function () {
    $client = readyClient(['pan' => 'ABCPV1234K']);
    subscribe($client, $this->swing);

    $this->actingAs($client)->get(route('subscriptions.index'))->assertOk()->assertSee($this->swing->name)->assertSee('days left');
    $this->get(route('profile.kyc'))->assertOk()->assertSee('ABCPV****K')->assertDontSee('ABCPV1234K')->assertSee('Agreements accepted');
});
