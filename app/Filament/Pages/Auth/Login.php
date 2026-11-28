<?php

namespace App\Filament\Pages\Auth;

use App\Enums\LoginEvent;
use App\Models\User;
use App\Services\LoginLogger;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Admin login:
 *  - only active admins can authenticate (enforced in the credentials query);
 *  - 5 failed attempts per email+IP in 15 minutes → locked out (logged as "locked");
 *  - success/failure are logged by AuthEventSubscriber (guard "admin"); 2FA follows.
 */
class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();
        $email = Str::lower(trim((string) ($data['email'] ?? '')));
        $key = 'admin-login:'.$email.'|'.request()->ip();
        $max = (int) config('ra.login_lockout.max_attempts');
        $decay = (int) config('ra.login_lockout.decay_minutes') * 60;

        if (RateLimiter::tooManyAttempts($key, $max)) {
            app(LoginLogger::class)->log(LoginEvent::Locked, 'admin', User::where('email', $email)->first(), $email, 'throttled');
            $seconds = RateLimiter::availableIn($key);
            Notification::make()
                ->title('Too many login attempts')
                ->body('Please try again in '.ceil($seconds / 60).' minutes.')
                ->danger()
                ->send();

            return null;
        }

        if (! Filament::auth()->attempt($this->getCredentialsFromFormData($data), false)) {
            RateLimiter::hit($key, $decay);
            $this->throwFailureValidationException();
        }

        RateLimiter::clear($key);
        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'email' => Str::lower(trim((string) $data['email'])),
            'password' => $data['password'],
            // Constrain the user lookup: only active admins can log in here.
            'role' => 'admin',
            'is_active' => true,
        ];
    }

    protected function getRememberFormComponent(): \Filament\Forms\Components\Component
    {
        // "Remember me" is disabled for admins (2FA is enforced per session).
        return parent::getRememberFormComponent()->hidden();
    }
}
