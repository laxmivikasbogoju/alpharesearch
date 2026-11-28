<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs clients and admins out after ra.security.idle_timeout_minutes without a request.
 * The logout is recorded in the login log with reason "idle_timeout".
 *
 * Note: anything that polls the server (e.g. Livewire wire:poll) counts as activity, so polling
 * is disabled in the admin panel.
 */
class LogoutIdleSessions
{
    public const SESSION_KEY = 'last_activity_at';

    private const GUARDS = ['web', 'admin'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $session = $request->session();
        $signedIn = array_values(array_filter(self::GUARDS, fn (string $g) => Auth::guard($g)->check()));

        if ($signedIn === []) {
            $session->forget(self::SESSION_KEY);

            return $next($request);
        }

        $last = (int) $session->get(self::SESSION_KEY, 0);
        $timeout = max(1, (int) config('ra.security.idle_timeout_minutes')) * 60;

        if ($last > 0 && now()->getTimestamp() - $last > $timeout) {
            $request->attributes->set('logout_reason', 'idle_timeout');
            foreach ($signedIn as $guard) {
                Auth::guard($guard)->logout();
            }
            $session->invalidate();
            $session->regenerateToken();

            return $this->timedOutResponse($request, in_array('admin', $signedIn, true) && ! in_array('web', $signedIn, true));
        }

        $session->put(self::SESSION_KEY, now()->getTimestamp());

        return $next($request);
    }

    private function timedOutResponse(Request $request, bool $admin): Response
    {
        $message = 'You were signed out after '.config('ra.security.idle_timeout_minutes').' minutes of inactivity. Please log in again.';

        // Livewire / XHR: 419 makes Livewire prompt for a reload, which then lands on the login page.
        if ($request->hasHeader('X-Livewire') || $request->expectsJson()) {
            return response()->json(['message' => $message], 419);
        }

        if ($admin) {
            return redirect()->route('filament.admin.auth.login');
        }

        return redirect()->guest(route('login'))->with('status', $message);
    }
}
