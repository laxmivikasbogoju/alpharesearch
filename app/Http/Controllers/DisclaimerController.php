<?php

namespace App\Http\Controllers;

use App\Models\DisclaimerAcknowledgement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DisclaimerController extends Controller
{
    public const COOKIE = 'ra_disclaimer';

    public const COOKIE_MINUTES = 60 * 24 * 30; // 30 days

    /** True if the visitor's cookie acknowledges the current disclaimer version. */
    public static function isAcknowledged(Request $request): bool
    {
        $value = (string) $request->cookie(self::COOKIE, '');

        return Str::endsWith($value, '|'.config('ra.disclaimer_version'))
            && Str::isUuid(Str::before($value, '|'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        // Re-use the visitor's anonymous id across version bumps.
        $existing = Str::before((string) $request->cookie(self::COOKIE, ''), '|');
        $anonId = Str::isUuid($existing) ? $existing : (string) Str::uuid();
        $version = (string) config('ra.disclaimer_version');

        DisclaimerAcknowledgement::create([
            'anon_id' => $anonId,
            'user_id' => $request->user()?->id,
            'version' => $version,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
            'acknowledged_at' => now(),
        ]);

        $cookie = cookie(self::COOKIE, $anonId.'|'.$version, self::COOKIE_MINUTES, secure: null, httpOnly: true, sameSite: 'lax');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true])->withCookie($cookie);
        }

        return redirect()->to(url()->previous(route('home')))->withCookie($cookie);
    }
}
