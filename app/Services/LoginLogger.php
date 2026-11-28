<?php

namespace App\Services;

use App\Enums\LoginEvent;
use App\Models\LoginLog;
use App\Models\User;
use DeviceDetector\ClientHints;
use DeviceDetector\DeviceDetector;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/** Writes append-only rows to login_logs with a parsed user agent. */
class LoginLogger
{
    public function __construct(private Request $request) {}

    public function log(LoginEvent $event, string $guard, ?User $user = null, ?string $email = null, ?string $reason = null): LoginLog
    {
        $ua = (string) $this->request->userAgent();

        return LoginLog::create([
            'user_id' => $user?->id,
            'guard' => $guard,
            'email_attempted' => $email !== null ? Str::limit(Str::lower(trim($email)), 250, '') : $user?->email,
            'event' => $event,
            'reason' => $reason,
            'ip' => $this->request->ip(),
            'user_agent' => Str::limit($ua, 1000, ''),
            ...$this->parseUserAgent($ua),
        ]);
    }

    /** @return array{browser: ?string, os: ?string, device: ?string} */
    public function parseUserAgent(string $ua): array
    {
        if ($ua === '') {
            return ['browser' => null, 'os' => null, 'device' => null];
        }

        try {
            $dd = new DeviceDetector($ua, ClientHints::factory($_SERVER));
            $dd->discardBotInformation();
            $dd->parse();

            if ($dd->isBot()) {
                return ['browser' => 'Bot', 'os' => null, 'device' => 'bot'];
            }

            $client = $dd->getClient();
            $os = $dd->getOs();

            return [
                'browser' => is_array($client) && ! empty($client['name']) ? trim($client['name'].' '.($client['version'] ?? '')) : null,
                'os' => is_array($os) && ! empty($os['name']) ? trim($os['name'].' '.($os['version'] ?? '')) : null,
                'device' => $dd->getDeviceName() ?: null,
            ];
        } catch (Throwable) {
            return ['browser' => null, 'os' => null, 'device' => null];
        }
    }
}
