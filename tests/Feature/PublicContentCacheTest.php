<?php

use App\Models\CmsPage;
use App\Models\ComplaintStat;
use App\Models\Plan;
use App\Models\Setting;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed([PlanSeeder::class, CmsPageSeeder::class]);
});

it('shows an edited CMS page body on the home page and its own page on the next request', function () {
    $this->get('/')->assertOk()->assertDontSee('Freshly edited disclaimer wording');
    $this->get('/disclaimer')->assertOk()->assertDontSee('Freshly edited disclaimer wording');

    $page = CmsPage::findBySlug('disclaimer');
    $page->update(['body' => '<p>Freshly edited disclaimer wording for [[brand]].</p><script>alert(1)</script>']);

    $this->get('/')->assertOk()
        ->assertSee('Freshly edited disclaimer wording for '.e(ra_setting('brand')), false)
        ->assertDontSee('<script>alert(1)</script>', false); // still sanitised
    $this->get('/disclaimer')->assertOk()->assertSee('Freshly edited disclaimer wording');
});

it('re-renders CMS tokens on the next request when a Setting changes', function () {
    $this->get('/')->assertOk()->assertDontSee('Acme Research Labs');

    Setting::updateOrCreate(['key' => 'brand'], ['value' => 'Acme Research Labs']);
    $this->get('/')->assertOk()->assertSee('Acme Research Labs');
    $this->get('/terms')->assertOk()->assertSee('Acme Research Labs');

    Setting::where('key', 'brand')->get()->each->delete(); // back to the .env/config value
    $this->get('/terms')->assertOk()->assertDontSee('Acme Research Labs');
});

it('shows plan changes on the home page on the next request', function () {
    $plan = Plan::active()->first();
    $this->get('/')->assertSee($plan->name);

    $plan->update(['name' => 'Renamed Momentum Plan']);
    $this->get('/')->assertSee('Renamed Momentum Plan');

    $plan->update(['is_active' => false]);
    $this->get('/')->assertDontSee('Renamed Momentum Plan');
});

it('shows complaint statistics changes on the next request', function () {
    $stat = ComplaintStat::create([
        'month' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
        'pending_at_start' => 0, 'received' => 4321, 'resolved' => 0, 'pending_at_end' => 4321, 'pending_over_3_months' => 0,
    ]);
    $this->get('/')->assertSee('4321');
    $this->get('/complaints-status')->assertSee('4321');

    $stat->update(['received' => 8765, 'pending_at_end' => 8765]);
    $this->get('/')->assertSee('8765')->assertDontSee('4321');
    $this->get('/complaints-status')->assertSee('8765');
});

it('computes the annual trend from loaded rows exactly like the query version', function () {
    foreach (range(14, 1) as $m) {
        ComplaintStat::create([
            'month' => now()->subMonthsNoOverflow($m)->startOfMonth()->toDateString(),
            'pending_at_start' => $m, 'received' => $m * 2, 'resolved' => $m, 'pending_at_end' => $m + 1, 'pending_over_3_months' => 0,
        ]);
    }

    expect(ComplaintStat::annualTrendFrom(ComplaintStat::orderByDesc('month')->get())->all())
        ->toBe(ComplaintStat::annualTrend()->all());
});

it('serves a warm home page without database queries', function () {
    $this->get('/')->assertOk(); // warms the cache

    DB::enableQueryLog();
    $this->get('/')->assertOk();

    expect(DB::getQueryLog())->toBe([]);
});
