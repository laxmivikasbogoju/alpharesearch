<?php

namespace App\Filament\Pages\Auth;

use App\Services\TwoFactorService;
use Filament\Facades\Filament;
use Filament\Pages\SimplePage;

/** First-login TOTP enrolment for admins (also used to regenerate recovery codes). */
class TwoFactorSetup extends SimplePage
{
    protected static string $view = 'filament.pages.auth.two-factor-setup';

    public string $code = '';

    /** @var list<string>|null shown once after enabling/regenerating */
    public ?array $recoveryCodes = null;

    public function mount(): void
    {
        if (! session()->has('admin_2fa_pending_secret')) {
            session()->put('admin_2fa_pending_secret', app(TwoFactorService::class)->generateSecret());
        }
    }

    public function getTitle(): string
    {
        return 'Two-factor authentication';
    }

    public function getHeading(): string
    {
        return 'Two-factor authentication';
    }

    public function enable(TwoFactorService $twoFactor): void
    {
        $this->validate(['code' => ['required', 'digits:6']]);
        $user = Filament::auth()->user();

        $codes = $twoFactor->enable($user, session('admin_2fa_pending_secret'), $this->code);
        if ($codes === null) {
            $this->addError('code', 'That code is not valid. Check the time on your phone and try again.');

            return;
        }

        session()->forget('admin_2fa_pending_secret');
        $twoFactor->markPassed($user);
        $this->recoveryCodes = $codes;
        $this->code = '';
    }

    public function regenerate(TwoFactorService $twoFactor): void
    {
        $user = Filament::auth()->user();
        abort_unless($user->hasTwoFactorEnabled() && $twoFactor->hasPassed($user), 403);
        $this->recoveryCodes = $twoFactor->regenerateRecoveryCodes($user);
    }

    public function continueToPanel(): void
    {
        $this->redirect(Filament::getUrl());
    }

    protected function getViewData(): array
    {
        $user = Filament::auth()->user();
        $secret = session('admin_2fa_pending_secret');

        return [
            'enabled' => $user->hasTwoFactorEnabled(),
            'secret' => $secret,
            'qr' => $user->hasTwoFactorEnabled() ? null : app(TwoFactorService::class)->qrCodeSvg($user, $secret),
        ];
    }
}
