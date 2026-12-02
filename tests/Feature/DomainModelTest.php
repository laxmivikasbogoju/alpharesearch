<?php

use App\Enums\Role;
use App\Models\Complaint;
use App\Models\Plan;
use App\Models\Recommendation;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('encrypts PAN at rest, masks it for display and keeps a lookup hash', function () {
    $user = User::factory()->create(['pan' => 'ABCDE1234F']);

    $raw = DB::table('users')->where('id', $user->id)->value('pan');
    expect($raw)->not->toContain('ABCDE1234F')
        ->and($user->fresh()->pan)->toBe('ABCDE1234F')
        ->and($user->masked_pan)->toBe('ABCDE****F')
        ->and($user->pan_hash)->toBe(User::hashPan('abcde 1234f'));
});

it('does not allow role escalation through mass assignment', function () {
    $user = User::create([
        'name' => 'X', 'email' => 'x@example.com', 'password' => 'secret-pass-123',
        'role' => 'admin', 'is_active' => false,
    ]);

    expect($user->fresh()->role)->toBe(Role::Client);
});

it('only lets active admins into the Filament panel', function () {
    $panel = filament()->getPanel('admin');

    expect(User::factory()->admin()->create()->canAccessPanel($panel))->toBeTrue()
        ->and(User::factory()->admin()->inactive()->create()->canAccessPanel($panel))->toBeFalse()
        ->and(User::factory()->create()->canAccessPanel($panel))->toBeFalse();
});

it('scopes recommendations to the client\'s active subscriptions', function () {
    $equity = Plan::factory()->create(['segment' => 'equity_cash']);
    $fno = Plan::factory()->create(['segment' => 'fno']);
    $admin = User::factory()->admin()->create();

    $equityCall = Recommendation::factory()->published()->create(['plan_id' => $equity->id, 'segment' => 'equity_cash', 'created_by' => $admin->id]);
    $segmentWide = Recommendation::factory()->published()->create(['plan_id' => null, 'segment' => 'equity_cash', 'created_by' => $admin->id]);
    $fnoCall = Recommendation::factory()->published()->create(['plan_id' => $fno->id, 'segment' => 'fno', 'created_by' => $admin->id]);
    $draft = Recommendation::factory()->create(['plan_id' => $equity->id, 'segment' => 'equity_cash', 'created_by' => $admin->id]);

    $active = User::factory()->onboarded()->create();
    Subscription::factory()->for($active)->for($equity)->create();

    $expired = User::factory()->onboarded()->create();
    Subscription::factory()->for($expired)->for($equity)->expired()->create();

    expect(Recommendation::visibleTo($active)->pluck('id')->sort()->values()->all())
        ->toBe(collect([$equityCall->id, $segmentWide->id])->sort()->values()->all())
        ->and($active->canViewRecommendation($fnoCall))->toBeFalse()
        ->and(Recommendation::visibleTo($expired)->count())->toBe(0)
        ->and($draft->isPublished())->toBeFalse();
});

it('freezes published recommendations and blocks hard deletes', function () {
    $rec = Recommendation::factory()->published()->create();

    expect(fn () => $rec->update(['stop_loss' => 1]))->toThrow(LogicException::class);
    expect(fn () => $rec->forceDelete())->toThrow(LogicException::class);

    // Status may still change (tracked via update entries in the admin flow).
    $rec->refresh()->update(['status' => 'target_hit']);
    expect($rec->fresh()->status->value)->toBe('target_hit');
});

it('generates sequential complaint ticket numbers', function () {
    $a = Complaint::factory()->create();
    $b = Complaint::factory()->create();

    expect($a->ticket_no)->toMatch('/^GRV-\d{6}-0001$/')
        ->and($b->ticket_no)->toMatch('/^GRV-\d{6}-0002$/');
});

it('formats rupees with Indian digit grouping', function () {
    expect(inr(123456.5))->toBe('₹1,23,456.50')
        ->and(inr(999))->toBe('₹999.00')
        ->and(inr(10000000, 0))->toBe('₹1,00,00,000');
});
