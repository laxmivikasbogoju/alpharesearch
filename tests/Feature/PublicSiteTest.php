<?php

use App\Http\Controllers\DisclaimerController;
use App\Mail\NewLeadMail;
use App\Models\CmsPage;
use App\Models\DisclaimerAcknowledgement;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\Setting;
use App\Support\HtmlSanitizer;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed([PlanSeeder::class, CmsPageSeeder::class]);
    config(['ra.sebi_reg_no' => 'INH000123456', 'ra.bse_enlistment_no' => '9876']);
});

it('renders the landing page with all sections and registration numbers', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('SEBI Registered Research Analyst')
        ->assertSee('INH000123456')
        ->assertSee('9876')
        ->assertSee('Login')
        ->assertSee('Investor Disclaimer')
        ->assertSee('I Acknowledge &amp; Proceed', false)
        ->assertSee('id="about"', false)
        ->assertSee('id="plans"', false)
        ->assertSee('id="compliance"', false)
        ->assertSee('id="disclosures"', false)
        ->assertSee('id="contact"', false)
        ->assertSee('scores.sebi.gov.in')
        ->assertSee('smartodr.in')
        ->assertSee('Complaints Status')
        ->assertSee("Number of Client's Complaints", false)
        ->assertSee('Trend of Monthly Disposal of Complaints')
        ->assertSee('Trend of Annual Disposal of Complaints')
        ->assertSee('Registration granted by SEBI');

    foreach (Plan::all() as $plan) {
        $response->assertSee($plan->name)->assertSee(inr($plan->total_fee, 0));
    }
});

it('renders every regulatory page at its own URL with tokens replaced', function (string $uri) {
    $this->get($uri)->assertOk()->assertSee('INH000123456')->assertDontSee('[[');
})->with(['/disclosures', '/investor-charter', '/terms', '/privacy', '/refund-policy', '/mitc', '/disclaimer', '/complaints-status']);

it('never exposes non-public config values through CMS tokens', function () {
    config(['ra.seed_admin.password' => 'super-secret-pass']);
    CmsPage::where('slug', 'terms')->first()->update(['body' => '<p>[[seed_admin.password]] [[brand]]</p>']);

    $this->get('/terms')->assertOk()->assertDontSee('super-secret-pass');
});

it('uses admin setting overrides over .env values', function () {
    Setting::create(['key' => 'sebi_reg_no', 'value' => 'INH000999999']);

    $this->get('/')->assertSee('INH000999999')->assertDontSee('INH000123456');
});

it('sanitises CMS html', function () {
    $dirty = '<p onclick="x()">Hi <script>alert(1)</script><a href="javascript:alert(1)">bad</a> <a href="https://sebi.gov.in">ok</a></p><iframe src="//evil"></iframe>';
    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('javascript:')
        ->not->toContain('iframe')
        ->toContain('href="https://sebi.gov.in"')
        ->toContain('rel="noopener noreferrer"');
});

it('logs the disclaimer acknowledgement and sets a 30-day cookie', function () {
    $response = $this->postJson('/disclaimer/acknowledge');

    $response->assertOk()->assertCookie(DisclaimerController::COOKIE);
    $ack = DisclaimerAcknowledgement::sole();
    expect($ack->ip)->toBe('127.0.0.1')
        ->and($ack->version)->toBe(config('ra.disclaimer_version'))
        ->and($ack->anon_id)->toBeUuid();

    $cookie = collect($response->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === DisclaimerController::COOKIE);
    expect($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(29)->timestamp);
});

it('hides the disclaimer gate once acknowledged for the current version', function () {
    $value = (string) \Illuminate\Support\Str::uuid().'|'.config('ra.disclaimer_version');

    $this->withCookie(DisclaimerController::COOKIE, $value)->get('/')->assertDontSee('I Acknowledge &amp; Proceed', false);

    // A version bump shows it again.
    config(['ra.disclaimer_version' => '2099-01']);
    $this->withCookie(DisclaimerController::COOKIE, $value)->get('/')->assertSee('I Acknowledge &amp; Proceed', false);
});

it('stores a callback lead and queues an email to the admin', function () {
    Mail::fake();
    $plan = Plan::first();

    $this->post('/callback', [
        'name' => 'Asha Verma', 'phone' => '98765 43210', 'email' => 'Asha@Example.com',
        'plan_id' => $plan->id, 'message' => 'Call after 6', 'consent' => '1',
    ])->assertRedirect(route('home').'#contact')->assertSessionHas('lead_status');

    $lead = Lead::sole();
    expect($lead->phone)->toBe('9876543210')->and($lead->email)->toBe('asha@example.com')->and($lead->plan_id)->toBe($plan->id);
    Mail::assertQueued(NewLeadMail::class, fn ($m) => $m->hasTo(config('ra.notify_email')));
});

it('validates the lead form and requires consent', function () {
    $this->post('/callback', ['name' => 'A', 'phone' => '12345'])
        ->assertSessionHasErrors(['name', 'phone', 'consent']);

    expect(Lead::count())->toBe(0);
});

it('silently drops honeypot submissions', function () {
    Mail::fake();

    $this->post('/callback', ['name' => 'Bot', 'phone' => '9876543210', 'consent' => '1', 'website' => 'http://spam'])
        ->assertRedirect()->assertSessionHas('lead_status');

    expect(Lead::count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rate limits the lead form', function () {
    Mail::fake();
    RateLimiter::clear('leads:127.0.0.1');
    $payload = ['name' => 'Ravi Kumar', 'phone' => '9876543210', 'consent' => '1'];

    foreach (range(1, 3) as $i) {
        $this->post('/callback', $payload)->assertSessionHasNoErrors();
    }
    $this->post('/callback', $payload)->assertSessionHasErrors('lead');

    expect(Lead::count())->toBe(3);
});

it('sends guests choosing a plan to registration and remembers the plan', function () {
    $plan = Plan::first();

    $this->get(route('subscribe', $plan))
        ->assertRedirect(route('register'))
        ->assertSessionHas('intended_plan_id', $plan->id);
});
