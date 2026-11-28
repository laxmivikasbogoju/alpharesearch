<?php

namespace App\Services\Otp;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Optional mobile verification. Disabled unless MOBILE_OTP_DRIVER is set (see config/ra.php).
 * Codes are stored hashed in cache, expire after ttl_minutes and allow max_attempts tries.
 */
class MobileOtpService
{
    public function __construct(private ?OtpSender $sender) {}

    public function enabled(): bool
    {
        return $this->sender !== null;
    }

    public function send(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        Cache::put($this->key($user), [
            'hash' => Hash::make($code),
            'mobile' => $user->mobile,
            'attempts' => 0,
        ], now()->addMinutes(config('ra.mobile_otp.ttl_minutes')));

        $this->sender?->send((string) $user->mobile, $code);
    }

    public function verify(User $user, string $code): bool
    {
        $entry = Cache::get($this->key($user));

        if (! $entry || $entry['mobile'] !== $user->mobile || $entry['attempts'] >= config('ra.mobile_otp.max_attempts')) {
            return false;
        }

        if (! Hash::check($code, $entry['hash'])) {
            $entry['attempts']++;
            Cache::put($this->key($user), $entry, now()->addMinutes(config('ra.mobile_otp.ttl_minutes')));

            return false;
        }

        Cache::forget($this->key($user));
        $user->forceFill(['mobile_verified_at' => now()])->save();

        return true;
    }

    private function key(User $user): string
    {
        return 'mobile-otp:'.$user->id;
    }
}
