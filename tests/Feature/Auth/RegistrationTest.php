<?php

use App\Enums\LoginEvent;
use App\Enums\Role;
use App\Models\LoginLog;
use App\Models\User;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertOk()->assertSee('Full name (as per PAN)');
});

test('new users can register, become clients and are sent to onboarding', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'Test@Example.com',
        'mobile' => '+91 98765 43210',
        'password' => 'secret-pass-123',
        'password_confirmation' => 'secret-pass-123',
        'risk_ack' => '1',
    ]);

    $this->assertAuthenticated('web');
    $response->assertRedirect(route('onboarding.index'));

    $user = User::sole();
    expect($user->email)->toBe('test@example.com')
        ->and($user->mobile)->toBe('9876543210')
        ->and($user->role)->toBe(Role::Client)
        ->and($user->hasVerifiedEmail())->toBeFalse();

    // The automatic sign-in after registration is logged.
    expect(LoginLog::where('user_id', $user->id)->where('event', LoginEvent::Success)->exists())->toBeTrue();
});

test('registration enforces password policy, mobile format and risk acknowledgement', function () {
    $this->post('/register', [
        'name' => 'Test User', 'email' => 'a@example.com', 'mobile' => '12345',
        'password' => 'short', 'password_confirmation' => 'short',
    ])->assertSessionHasErrors(['mobile', 'password', 'risk_ack']);

    $this->assertGuest();
});

test('unverified users are sent to email verification before onboarding', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get('/onboarding')->assertRedirect(route('verification.notice'));
});

function registrationData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test User', 'email' => 'taken@example.com', 'mobile' => '9876543210',
        'password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123', 'risk_ack' => '1',
    ], $overrides);
}

test('an unverified sign-up does not block its email: registering again replaces it', function () {
    $old = User::factory()->unverified()->create(['email' => 'taken@example.com', 'name' => 'Old Attempt']);

    $this->post('/register', registrationData(['name' => 'New Attempt']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('onboarding.index'));

    $user = User::sole();
    expect($user->id)->not->toBe($old->id)
        ->and($user->name)->toBe('New Attempt');
    $this->assertAuthenticatedAs($user, 'web');
});

test('verified accounts, and accounts that were verified before an email change, keep their email', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $this->post('/register', registrationData())->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    // A client who changed their email is unverified again, but must not be replaceable.
    $changed = User::factory()->create(['email' => 'changed@example.com']);
    $changed->forceFill(['email_verified_at' => null])->save();
    $this->post('/register', registrationData(['email' => 'changed@example.com']))->assertSessionHasErrors('email');

    // Admins are never replaceable.
    User::factory()->admin()->unverified()->create(['email' => 'admin@example.com']);
    $this->post('/register', registrationData(['email' => 'admin@example.com']))->assertSessionHasErrors('email');

    expect(User::count())->toBe(3);
    $this->assertGuest('web');
});

test('ra:prune-unverified-users deletes only old, never-verified client sign-ups', function () {
    $old = User::factory()->unverified()->create(['created_at' => now()->subDays(8)]);
    $recent = User::factory()->unverified()->create(['created_at' => now()->subDays(2)]);
    $verified = User::factory()->create(['created_at' => now()->subDays(30)]);
    $changedEmail = User::factory()->create(['created_at' => now()->subDays(30)]);
    $changedEmail->forceFill(['email_verified_at' => null])->save();

    $this->artisan('ra:prune-unverified-users')->expectsOutputToContain('Deleted 1')->assertSuccessful();

    expect(User::find($old->id))->toBeNull()
        ->and(User::find($recent->id))->not->toBeNull()
        ->and(User::find($verified->id))->not->toBeNull()
        ->and(User::find($changedEmail->id))->not->toBeNull();
});
