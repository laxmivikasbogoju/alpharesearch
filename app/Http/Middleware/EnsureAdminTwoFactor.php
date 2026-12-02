<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel: every admin must set up TOTP 2FA and pass the challenge once per session.
 * Registered in the panel's authMiddleware (after Filament's Authenticate).
 */
class EnsureAdminTwoFactor
{
    private const ALLOWED_ROUTES = [
        'filament.admin.2fa.setup',
        'filament.admin.2fa.challenge',
        'filament.admin.auth.logout',
    ];

    public function __construct(private TwoFactorService $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if (! $user || $request->routeIs(...self::ALLOWED_ROUTES) || $this->isLivewireCallFromAllowedPage($request)) {
            return $next($request);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('filament.admin.2fa.setup');
        }

        if (! $this->twoFactor->hasPassed($user)) {
            return redirect()->route('filament.admin.2fa.challenge');
        }

        return $next($request);
    }

    /** Livewire component updates for the 2FA pages post to /livewire/update; let those through. */
    private function isLivewireCallFromAllowedPage(Request $request): bool
    {
        if (! $request->is('livewire/update')) {
            return false;
        }

        $components = $request->input('components', []);
        foreach ($components as $component) {
            $snapshot = json_decode($component['snapshot'] ?? '{}', true);
            $name = $snapshot['memo']['name'] ?? '';
            if (! str_contains($name, 'two-factor')) {
                return false;
            }
        }

        return $components !== [];
    }
}
