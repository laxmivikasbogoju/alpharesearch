<?php

use App\Models\User;
use App\Notifications\QueuedResetPassword as ResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'new-secret-pass-123',
            'password_confirmation' => 'new-secret-pass-123',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('password reset and verification emails are queued, not sent inside the request', function () {
    Queue::fake();
    $user = User::factory()->unverified()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
    $this->actingAs($user)->post('/email/verification-notification')->assertRedirect();

    expect(new ResetPassword('t'))->toBeInstanceOf(ShouldQueue::class)
        ->and(new QueuedVerifyEmail)->toBeInstanceOf(ShouldQueue::class);
    Queue::assertPushed(SendQueuedNotifications::class, fn ($job) => $job->notification instanceof ResetPassword);
    Queue::assertPushed(SendQueuedNotifications::class, fn ($job) => $job->notification instanceof QueuedVerifyEmail);
});

test('registration queues the verification email', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Queue Tester', 'email' => 'queue@example.com', 'mobile' => '+91 98765 43210',
        'password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123', 'risk_ack' => '1',
    ])->assertSessionHasNoErrors();

    Notification::assertSentTo(User::where('email', 'queue@example.com')->firstOrFail(), QueuedVerifyEmail::class);
});
