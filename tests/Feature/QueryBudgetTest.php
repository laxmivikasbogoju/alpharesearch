<?php

use App\Models\Plan;
use App\Models\Recommendation;
use App\Models\RecommendationFile;
use App\Models\RecommendationUpdate;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed([CmsPageSeeder::class, PlanSeeder::class]);
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create();
    $this->plan = Plan::where('slug', 'equity-swing-quarterly')->first();
});

/** Run a GET and return the SQL it executed. @return list<string> */
function queriesFor($test, string $uri, int $expectStatus = 200): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $test->get($uri)->assertStatus($expectStatus);
    $log = array_column(DB::getQueryLog(), 'query');
    DB::disableQueryLog();

    return $log;
}

function publishCalls(Plan $plan, User $admin, int $count): void
{
    Recommendation::factory()->count($count)->published(now()->subHour())->create([
        'plan_id' => $plan->id, 'segment' => $plan->segment, 'created_by' => $admin->id,
    ])->each(function (Recommendation $rec) use ($admin) {
        // Every card has a file and an update with its own file, so a lazy load would show up per row.
        $update = RecommendationUpdate::create(['recommendation_id' => $rec->id, 'note' => 'Booked partial profit.', 'created_by' => $admin->id]);
        foreach ([null, $update->id] as $updateId) {
            RecommendationFile::create([
                'recommendation_id' => $rec->id, 'recommendation_update_id' => $updateId, 'disk' => 'local',
                'path' => "research/{$rec->id}/note.pdf", 'original_name' => 'note.pdf', 'mime' => 'application/pdf',
                'size' => 13, 'uploaded_by' => $admin->id,
            ]);
        }
    });
}

it('keeps the dashboard within a fixed query budget that does not grow with recommendations', function () {
    $client = readyClient();
    Subscription::factory()->for($client)->for($this->plan)->create();
    $this->actingAs($client);

    publishCalls($this->plan, $this->admin, 3);
    $this->get('/dashboard')->assertOk(); // warm caches
    $withThree = queriesFor($this, '/dashboard');

    publishCalls($this->plan, $this->admin, 7);
    $withTen = queriesFor($this, '/dashboard');

    // subscriptions, plans, count + page of recommendations, their plans, files, updates, update files,
    // consents, pending payments. (Sessions/auth add their own on a real request; the test uses array sessions.)
    expect(count($withTen))->toBe(count($withThree))
        ->and(count($withTen))->toBeLessThanOrEqual(10)
        // Active subscriptions are loaded once and reused for the recommendation filter.
        ->and(collect($withTen)->filter(fn ($q) => str_contains($q, 'from "subscriptions"')))->toHaveCount(1);
});

it('checks consents once per onboarding and checkout request', function () {
    $client = readyClient();
    $this->actingAs($client);
    $this->get('/onboarding/agreements')->assertOk(); // warm caches

    foreach (['/onboarding/agreements', '/plans/'.$this->plan->slug.'/checkout'] as $uri) {
        $consentQueries = collect(queriesFor($this, $uri))->filter(fn ($q) => str_contains($q, 'from "consents"'));
        expect($consentQueries)->toHaveCount(1);
    }
});

it('checks the subscription at most once per gate on research downloads', function () {
    $client = readyClient();
    Subscription::factory()->for($client)->for($this->plan)->create();
    publishCalls($this->plan, $this->admin, 1);
    $file = RecommendationFile::whereNull('recommendation_update_id')->first();
    Storage::disk('local')->put($file->path, '%PDF-1.4 demo');

    $this->actingAs($client);
    $subscriptionQueries = collect(queriesFor($this, route('research.files.download', $file)))
        ->filter(fn ($q) => str_contains($q, 'from "subscriptions"'));

    // One for the `subscribed` middleware, one for the per-file policy.
    expect($subscriptionQueries)->toHaveCount(2);
});
