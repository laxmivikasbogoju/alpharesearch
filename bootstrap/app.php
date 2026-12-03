<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only trust X-Forwarded-* from proxies listed in TRUSTED_PROXIES (e.g. a CDN). Empty on plain
        // shared hosting, so login-log IPs cannot be spoofed with headers.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        $middleware->prepend(\App\Http\Middleware\ForceHttps::class);
        // Dev-only query/time profiler (no-op unless APP_DEBUG=true). Outermost so it sees every query.
        $middleware->prepend(\App\Http\Middleware\ProfileRequest::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        // Invalidate other sessions when the password changes or "log out other devices" is used.
        $middleware->authenticateSessions();

        $middleware->web(append: [
            \App\Http\Middleware\LogoutIdleSessions::class,
            \App\Http\Middleware\EnsureAccountIsActive::class,
        ]);

        $middleware->alias([
            'onboarded' => \App\Http\Middleware\EnsureOnboarded::class,
            'subscribed' => \App\Http\Middleware\EnsureActiveSubscription::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
