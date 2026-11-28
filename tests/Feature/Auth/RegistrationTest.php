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
