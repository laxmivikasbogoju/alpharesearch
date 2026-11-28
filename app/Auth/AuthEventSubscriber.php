<?php

namespace App\Auth;

use App\Enums\LoginEvent;
use App\Models\User;
use App\Services\LoginLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Auth;

/**
 * Records every login success, failure, lockout and logout (client and admin guards) in login_logs.
 * Lives outside app/Listeners on purpose so event auto-discovery doesn't register it twice.
 */
class AuthEventSubscriber
{
    public function __construct(private LoginLogger $logger) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;

        $this->logger->log(LoginEvent::Success, $event->guard, $user, $user?->email, $event->remember ? 'remember_me' : null);

        $user?->forceFill(['last_login_at' => now(), 'last_login_ip' => request()->ip()])->saveQuietly();
    }

    public function handleFailed(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;
        $email = $event->credentials['email'] ?? null;

        // The admin login constrains the lookup (role/is_active), so a refused account arrives with user = null.
        if (! $user && $email && array_diff_key($event->credentials, array_flip(['email', 'password']))) {
            $existing = User::where('email', strtolower($email))->first();
            if ($existing) {
                $reason = ! $existing->is_active ? 'inactive' : (! $existing->isAdmin() ? 'not_admin' : 'wrong_password');
                $this->logger->log(LoginEvent::Failed, $event->guard, $existing, $email, $reason);

                return;
            }
        }

        $this->logger->log(LoginEvent::Failed, $event->guard, $user, $email, $this->failureReason($event, $user));
    }

    public function handleLockout(Lockout $event): void
    {
        $email = (string) $event->request->input('email');
        $user = $email !== '' ? User::where('email', strtolower($email))->first() : null;

        $this->logger->log(LoginEvent::Locked, $this->guardFor($event), $user, $email, 'throttled');
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        // Middleware that signs users out (idle timeout, deactivation) tags the request with a reason.
        $reason = request()->attributes->get('logout_reason');

        $this->logger->log(LoginEvent::Logout, $event->guard, $event->user, $event->user->email, $reason);
    }

    private function failureReason(Failed $event, ?User $user): string
    {
        if (! $user) {
            return 'unknown_email';
        }

        $provider = Auth::guard($event->guard)->getProvider();
        if (! $provider->validateCredentials($user, $event->credentials)) {
            return 'wrong_password';
        }

        // Password was right, so an attemptWhen() callback rejected the user.
        if (! $user->is_active) {
            return 'inactive';
        }

        return $event->guard === 'web' && ! $user->isClient() ? 'not_client' : 'not_admin';
    }

    private function guardFor(Lockout $event): string
    {
        $adminPath = trim((string) config('ra.admin_path'), '/');

        return $event->request->is($adminPath, $adminPath.'/*') ? 'admin' : 'web';
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Lockout::class => 'handleLockout',
            Logout::class => 'handleLogout',
        ];
    }
}
