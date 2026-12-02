<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP two-factor authentication for admins (Google Authenticator / Authy / Microsoft Authenticator).
 * Secrets and (hashed) recovery codes are stored encrypted on the user.
 */
class TwoFactorService
{
    public const SESSION_KEY = 'admin_2fa_passed_user';

    public const RECOVERY_CODE_COUNT = 8;

    public function __construct(private Google2FA $google2fa) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $uri = $this->google2fa->getQRCodeUrl(ra_setting('brand').' Admin', $user->email, $secret);
        $renderer = new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($uri);
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        return preg_match('/^\d{6}$/', $code) === 1 && $this->google2fa->verifyKey($secret, $code, 1);
    }

    /**
     * Confirm setup with a valid code; returns the plain recovery codes (show once).
     *
     * @return list<string>|null null when the code is wrong
     */
    public function enable(User $user, string $secret, string $code): ?array
    {
        if (! $this->verifyCode($secret, $code)) {
            return null;
        }

        $codes = $this->makeRecoveryCodes();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes),
            'two_factor_confirmed_at' => now(),
        ])->save();

        activity('security')->performedOn($user)->causedBy($user)->log('Two-factor authentication enabled');

        return $codes;
    }

    /** @return list<string> */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->makeRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes)])->save();
        activity('security')->performedOn($user)->causedBy($user)->log('2FA recovery codes regenerated');

        return $codes;
    }

    /** Check a TOTP code or consume a one-time recovery code. */
    public function verifyLogin(User $user, string $input): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }

        if ($this->verifyCode($user->two_factor_secret, $input)) {
            return true;
        }

        $input = strtoupper(trim($input));
        $hashes = $user->two_factor_recovery_codes ?? [];
        foreach ($hashes as $i => $hash) {
            if (Hash::check($input, $hash)) {
                unset($hashes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();
                activity('security')->performedOn($user)->causedBy($user)->log('2FA recovery code used');

                return true;
            }
        }

        return false;
    }

    public function markPassed(User $user): void
    {
        session()->put(self::SESSION_KEY, $user->id);
    }

    public function hasPassed(User $user): bool
    {
        return session(self::SESSION_KEY) === $user->id;
    }

    /** @return list<string> */
    private function makeRecoveryCodes(): array
    {
        return collect(range(1, self::RECOVERY_CODE_COUNT))
            ->map(fn () => strtoupper(Str::random(5).'-'.Str::random(5)))
            ->all();
    }
}
