<?php

use App\Enums\KraStatus;
use App\Enums\PaymentStatus;
use App\Enums\RiskCategory;
use App\Mail\PaymentReceivedMail;
use App\Mail\PaymentRejectedMail;
use App\Mail\PaymentSubmittedMail;
use App\Mail\PaymentVerifiedMail;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Recommendation;
use App\Models\Subscription;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\Payments\PaymentVerificationService;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([CmsPageSeeder::class, PlanSeeder::class]);
    Mail::fake();
    Storage::fake('local');

    $this->plan = Plan::where('slug', 'equity-swing-quarterly')->first();
    $this->fno = Plan::where('slug', 'derivatives-monthly')->first();
    $this->admin = User::factory()->admin()->create();
});

function submitPayment($test, Plan $plan, array $overrides = [])
{
    return $test->post(route('checkout.store', $plan), $overrides + [
        'reference_id' => 'cef 1234 5678',
        'paid_on' => now()->toDateString(),
        'amount_paid' => $plan->total_fee,
        'screenshot' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        'declaration' => '1',
    ]);
}

it('requires a payment receipt upload', function () {
    submitPayment($this->actingAs(readyClient()), $this->plan, ['screenshot' => null])->assertSessionHasErrors('screenshot');
    expect(Payment::count())->toBe(0);
});

it('shows the invoice summary and CeFCoM instructions on checkout', function () {
    $this->actingAs(readyClient())->get(route('checkout.show', $this->plan))
        ->assertOk()
        ->assertSee('Invoice summary')
        ->assertSee(inr($this->plan->total_fee))
        ->assertSee('GST')->assertSee('Not applicable')
        ->assertSee('How to pay via CeFCoM')
        ->assertSee(config('ra.cefcom_info_url'));
});

it('blocks checkout until onboarding and KYC verification are complete', function () {
    $this->actingAs(User::factory()->create())->get(route('checkout.show', $this->plan))->assertRedirect(route('onboarding.index'));
    $this->actingAs(readyClient(['kra_status' => KraStatus::Pending]))->get(route('checkout.show', $this->plan))->assertRedirect(route('onboarding.index'));
});

it('creates a pending payment with a private screenshot and notifies staff and client', function () {
    $client = readyClient();

    submitPayment($this->actingAs($client), $this->plan, [
        'screenshot' => UploadedFile::fake()->image('receipt.png')->size(300),
    ])->assertRedirect();

    $payment = Payment::sole();
    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->reference_id)->toBe('CEF12345678')
        ->and($payment->method)->toBe('CEFCOM')
        ->and((float) $payment->total)->toBe((float) $this->plan->total_fee)
        ->and((float) $payment->gst)->toBe(0.0)
        ->and($payment->screenshot_path)->toStartWith("payments/{$client->id}/");

    Storage::disk('local')->assertExists($payment->screenshot_path);
    expect(file_exists(public_path($payment->screenshot_path)))->toBeFalse();

    Mail::assertQueued(PaymentSubmittedMail::class, fn ($m) => $m->hasTo(config('ra.notify_email')));
    Mail::assertQueued(PaymentReceivedMail::class, fn ($m) => $m->hasTo($client->email));

    // Owner can view the proof; a second submission for the same plan is redirected.
    $this->get(route('payments.proof', $payment))->assertOk();
    $this->get(route('checkout.show', $this->plan))->assertRedirect(route('payments.show', $payment));
});

it('validates amount, reference uniqueness, date and upload type/size', function () {
    $client = readyClient();
    Payment::factory()->for($this->plan)->create(['reference_id' => 'CEFTAKEN01']);

    submitPayment($this->actingAs($client), $this->plan, [
        'reference_id' => 'CEFTAKEN01',
        'amount_paid' => 100,
        'paid_on' => now()->addDay()->toDateString(),
        'screenshot' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
    ])->assertSessionHasErrors(['reference_id', 'amount_paid', 'paid_on', 'screenshot']);

    submitPayment($this, $this->plan, [
        'screenshot' => UploadedFile::fake()->image('big.jpg')->size(3000),
    ])->assertSessionHasErrors('screenshot');

    expect(Payment::where('user_id', $client->id)->count())->toBe(0);
});

it('requires a suitability acknowledgement when the plan exceeds the client risk profile', function () {
    $client = readyClient(['risk_category' => RiskCategory::Moderate]);

    $this->actingAs($client)->get(route('checkout.show', $this->fno))->assertOk()->assertSee('Suitability warning');
    submitPayment($this, $this->fno)->assertSessionHasErrors('suitability_ack');
    submitPayment($this, $this->fno, ['suitability_ack' => '1'])->assertSessionHasNoErrors();

    expect(Payment::sole()->suitability_acknowledged_at)->not->toBeNull();

    // Aggressive clients see no warning.
    $this->actingAs(readyClient(['risk_category' => RiskCategory::Aggressive]))
        ->get(route('checkout.show', $this->fno))->assertDontSee('Suitability warning');
});

it('verifies a payment → subscription active → invoice → recommendation visible', function () {
    $client = readyClient();
    $call = Recommendation::factory()->published()->create(['plan_id' => $this->plan->id, 'segment' => 'equity_cash', 'instrument' => 'TESTSYM', 'created_by' => $this->admin->id]);

    submitPayment($this->actingAs($client), $this->plan);
    $payment = Payment::sole();
    expect(Recommendation::visibleTo($client)->count())->toBe(0);

    $subscription = app(PaymentVerificationService::class)->verify($payment, $this->admin);

    $payment->refresh();
    expect($payment->status)->toBe(PaymentStatus::Verified)
        ->and($payment->verified_by)->toBe($this->admin->id)
        ->and($payment->invoice_no)->toMatch('#^'.config('ra.invoice_prefix').'/\d{4}-\d{2}/000001$#')
        ->and($subscription->isCurrentlyActive())->toBeTrue()
        ->and($subscription->ends_at->toDateString())->toBe(now()->addDays($this->plan->duration_days)->toDateString())
        ->and(Recommendation::visibleTo($client)->pluck('id')->all())->toBe([$call->id]);

    Storage::disk('local')->assertExists($payment->invoice_path);
    expect(Storage::disk('local')->get($payment->invoice_path))->toStartWith('%PDF');
    Mail::assertQueued(PaymentVerifiedMail::class, fn ($m) => $m->hasTo($client->email));

    // Audit trail records the admin as causer.
    expect(\Spatie\Activitylog\Models\Activity::where('description', 'Payment verified')->where('causer_id', $this->admin->id)->exists())->toBeTrue();

    // Client can download their invoice.
    $this->actingAs($client)->get(route('payments.invoice', $payment))->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('extends an existing subscription instead of overlapping it, and numbers invoices sequentially', function () {
    $client = readyClient();
    $service = app(PaymentVerificationService::class);

    $first = Payment::factory()->for($client)->for($this->plan)->create();
    $second = Payment::factory()->for($client)->for($this->plan)->create();

    $s1 = $service->verify($first, $this->admin);
    $s2 = $service->verify($second, $this->admin);

    expect($s2->starts_at->equalTo($s1->ends_at))->toBeTrue()
        ->and($s2->ends_at->equalTo($s1->ends_at->copy()->addDays($this->plan->duration_days)))->toBeTrue()
        ->and($first->fresh()->invoice_no)->toEndWith('/000001')
        ->and($second->fresh()->invoice_no)->toEndWith('/000002');

    // Verifying twice is refused.
    expect(fn () => $service->verify($first->fresh(), $this->admin))->toThrow(LogicException::class);
});

it('rejects a payment with a reason and lets the client resubmit', function () {
    $client = readyClient();
    submitPayment($this->actingAs($client), $this->plan);
    $payment = Payment::sole();

    expect(fn () => app(PaymentVerificationService::class)->reject($payment, $this->admin, '  '))->toThrow(InvalidArgumentException::class);
    app(PaymentVerificationService::class)->reject($payment, $this->admin, 'Reference not found in CeFCoM statement');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected)
        ->and(Subscription::count())->toBe(0);
    Mail::assertQueued(PaymentRejectedMail::class);

    $this->get(route('checkout.show', $this->plan))->assertOk();
    submitPayment($this, $this->plan, ['reference_id' => 'CEFNEW99999'])->assertSessionHasNoErrors();
});

it('only lets admins verify or reject', function () {
    $payment = Payment::factory()->for($this->plan)->create();

    expect(fn () => app(PaymentVerificationService::class)->verify($payment, readyClient()))->toThrow(InvalidArgumentException::class);
});

it('never lets a client see another client\'s payment, proof or invoice', function () {
    $owner = readyClient();
    $other = readyClient();

    $payment = Payment::factory()->for($owner)->for($this->plan)->create([
        'screenshot_path' => UploadedFile::fake()->image('r.png')->store('payments/'.$owner->id, 'local'),
    ]);
    app(PaymentVerificationService::class)->verify($payment, $this->admin);

    $this->actingAs($other);
    $this->get(route('payments.show', $payment))->assertForbidden();
    $this->get(route('payments.proof', $payment))->assertForbidden();
    $this->get(route('payments.invoice', $payment))->assertForbidden();
    $this->get(route('payments.index'))->assertDontSee($payment->reference_id);

    auth()->logout();
    $this->get(route('payments.invoice', $payment))->assertRedirect(route('login'));
});

it('regenerates a missing invoice PDF on download', function () {
    $client = readyClient();
    $payment = Payment::factory()->for($client)->for($this->plan)->create();
    app(PaymentVerificationService::class)->verify($payment, $this->admin);
    Storage::disk('local')->delete($payment->fresh()->invoice_path);

    $this->actingAs($client)->get(route('payments.invoice', $payment))->assertOk();
    expect(app(InvoiceService::class)->pathFor($payment->fresh()))->toBeString();
});

it('sends logged-in clients from a plan card straight to checkout', function () {
    $this->actingAs(readyClient())->get(route('subscribe', $this->plan))->assertRedirect(route('checkout.show', $this->plan));
});

it('renders the invoice PDF and sends the verified email from the queue, not in the admin request', function () {
    $client = readyClient();
    submitPayment($this->actingAs($client), $this->plan);
    $payment = Payment::sole();

    \Illuminate\Support\Facades\Queue::fake();
    app(PaymentVerificationService::class)->verify($payment, $this->admin);

    expect($payment->fresh()->invoice_path)->toBeNull(); // no dompdf work during the click
    \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\GenerateInvoiceAndNotify::class, fn ($job) => $job->paymentId === $payment->id);
    Mail::assertNotQueued(PaymentVerifiedMail::class);

    // The job stores the PDF, then queues the email with it attached.
    app()->call([new \App\Jobs\GenerateInvoiceAndNotify($payment->id), 'handle']);
    Storage::disk('local')->assertExists($payment->fresh()->invoice_path);
    Mail::assertQueued(PaymentVerifiedMail::class, fn ($m) => $m->hasTo($client->email));
});
