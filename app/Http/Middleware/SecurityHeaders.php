<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds CSP, HSTS, X-Frame-Options, Referrer-Policy and related headers to every response.
 *
 * Client/public pages: scripts only from this origin or with the per-request nonce (Vite tags get it
 * automatically). 'unsafe-eval' is required by Alpine.js, which evaluates x-data/x-show expressions.
 * Admin console (Filament/Livewire): Filament emits inline <script> tags without nonces, so the admin
 * policy additionally allows 'unsafe-inline' for scripts. Both still forbid any third-party script host.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By'); // added by PHP itself (expose_php), not by the Response
        }

        if ($request->isSecure() && config('ra.security.hsts_max_age') > 0) {
            $headers->set('Strict-Transport-Security', 'max-age='.config('ra.security.hsts_max_age'));
        }

        // Skip while the Vite dev server is running (its scripts come from another origin).
        if (config('ra.security.csp') && ! Vite::isRunningHot() && ! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->policy($this->isAdminRequest($request), $nonce, $request->isSecure()));
        }

        return $response;
    }

    private function isAdminRequest(Request $request): bool
    {
        $path = trim((string) config('ra.admin_path'), '/');

        return $request->is($path, $path.'/*', 'livewire/*', 'filament/*');
    }

    private function policy(bool $admin, string $nonce, bool $secure): string
    {
        $script = $admin
            ? "'self' 'unsafe-inline' 'unsafe-eval'"
            : "'self' 'nonce-{$nonce}' 'unsafe-eval'";

        return implode('; ', array_filter([
            "default-src 'self'",
            "script-src {$script}",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "media-src 'self'",
            "frame-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            $secure ? 'upgrade-insecure-requests' : null,
        ]));
    }
}
