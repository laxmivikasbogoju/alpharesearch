<?php

use App\Enums\LoginEvent;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

const CHROME_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

beforeEach(fn () => RateLimiter::clear('login:'));

it('logs a successful login with parsed user agent and updates last login', function () {
    $user = User::factory()->create(['email' => 'client@example.com']);

    $this->withHeader('User-Agent', CHROME_UA)
        ->post('/login', ['email' => 'Client@Example.com', 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user, 'web');

    $log = LoginLog::sole();
    expect($log->event)->toBe(LoginEvent::Success)
        ->and($log->user_id)->toBe($user->id)
        ->and($log->guard)->toBe('web')
        ->and($log->ip)->toBe('127.0.0.1')
        ->and($log->browser)->toStartWith('Chrome')
        ->and($log->os)->toStartWith('Windows')
        ->and($log->device)->toBe('desktop')
        ->and($user->fresh()->last_login_at)->not->toBeNull();
});

it('logs failed logins with a reason, including unknown emails', function () {
    $user = User::factory()->create(['email' => 'client@example.com']);

    $this->post('/login', ['email' => 'client@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'whatever'])->assertSessionHasErrors('email');

    $this->assertGuest();
    $logs = LoginLog::orderBy('id')->get();
    expect($logs)->toHaveCount(2)
        ->and($logs[0]->event)->toBe(LoginEvent::Failed)
        ->and($logs[0]->user_id)->toBe($user->id)
        ->and($logs[0]->reason)->toBe('wrong_password')
        ->and($logs[1]->user_id)->toBeNull()
        ->and($logs[1]->email_attempted)->toBe('nobody@example.com')
        ->and($logs[1]->reason)->toBe('unknown_email');
});

it('locks out after 5 failed attempts within 15 minutes and logs the lockout', function () {
    User::factory()->create(['email' => 'client@example.com']);

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => 'client@example.com', 'password' => 'wrong']);
    }

    // Even the correct password is refused while locked.
    $this->post('/login', ['email' => 'client@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toStartWith('Too many login attempts');
    $this->assertGuest();

    expect(LoginLog::where('event', LoginEvent::Failed)->count())->toBe(5)
        ->and(LoginLog::where('event', LoginEvent::Locked)->where('email_attempted', 'client@example.com')->exists())->toBeTrue();

    // Lock lifts after 15 minutes.
    $this->travel(16)->minutes();
    $this->post('/login', ['email' => 'client@example.com', 'password' => 'password'])->assertRedirect(route('dashboard'));
});

it('refuses deactivated accounts and admins on the client login and logs why', function () {
    User::factory()->inactive()->create(['email' => 'off@example.com']);
    User::factory()->admin()->create(['email' => 'boss@example.com']);

    $this->post('/login', ['email' => 'off@example.com', 'password' => 'password'])->assertSessionHasErrors(['email' => trans('auth.failed')]);
    $this->post('/login', ['email' => 'boss@example.com', 'password' => 'password'])->assertSessionHasErrors(['email' => trans('auth.failed')]);

    $this->assertGuest();
    expect(LoginLog::pluck('reason')->all())->toBe(['inactive', 'not_client']);
});

it('logs logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/');

    expect(LoginLog::where('event', LoginEvent::Logout)->where('user_id', $user->id)->exists())->toBeTrue();
});

it('signs out a client whose account is deactivated mid-session', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/dashboard')->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest('web');
});
