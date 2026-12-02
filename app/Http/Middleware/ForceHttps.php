<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Permanently redirects plain-http requests to https when ra.security.force_https is on (production default). */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('ra.security.force_https') && ! $request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
