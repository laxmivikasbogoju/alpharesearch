<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Route middleware `subscribed`: the client must hold at least one currently active subscription. */
class EnsureActiveSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasActiveSubscription()) {
            if ($request->expectsJson()) {
                abort(403, 'An active subscription is required.');
            }

            return redirect()->route('dashboard')->with('status', 'An active subscription is required to access research.');
        }

        return $next($request);
    }
}
