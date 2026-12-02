<?php

namespace App\Filament\Pages\Auth;

use App\Enums\LoginEvent;
use App\Services\LoginLogger;
use App\Services\TwoFactorService;
use Filament\Facades\Filament;
use Filament\Pages\SimplePage;
use Illuminate\Support\Facades\RateLimiter;

/** Per-session TOTP / recovery-code challenge after admin password login. */
class TwoFactorChallenge extends SimplePage
{
    protected static string $view = 'filament.pages.auth.two-factor-challenge';

    public string $code = '';

    public function mount(): void
    {
        $user = Filament::auth()->user();
        if (! $user->hasTwoFactorEnabled()) {
            $this->redirectRoute('filament.admin.2fa.setup');
        } elseif (app(TwoFactorService::class)->hasPassed($user)) {
            $this->redirect(Filament::getUrl());
        }
    }

    public function getTitle(): string
    {
        return 'Verify it\'s you';
    }

    public function getHeading(): string
    {
        return 'Verify it\'s you';
    }

    public function verify(TwoFactorService $twoFactor, LoginLogger $logger): void
    {
        $this->validate(['code' => ['required', 'string', 'max:20']]);
        $user = Filament::auth()->user();
        $key = '2fa:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $logger->log(LoginEvent::Locked, 'admin', $user, $user->email, '2fa_throttled');
            Filament::auth()->logout();
            session()->invalidate();
            session()->regenerateToken();
            $this->redirect(Filament::getLoginUrl());

            return;
        }

        if (! $twoFactor->verifyLogin($user, $this->code)) {
            RateLimiter::hit($key, 15 * 60);
            $logger->log(LoginEvent::Failed, 'admin', $user, $user->email, '2fa_failed');
            $this->addError('code', 'Invalid code.');
            $this->code = '';

            return;
        }

        RateLimiter::clear($key);
        $twoFactor->markPassed($user);
        session()->regenerate();
        $this->redirect(Filament::getUrl());
    }
}
