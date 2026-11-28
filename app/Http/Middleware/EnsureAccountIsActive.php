<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs out a client whose account was deactivated by an admin (checked on every web request). */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && (! $user->is_active || ! $user->isClient())) {
            $request->attributes->set('logout_reason', 'deactivated');
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is not active. Please contact '.ra_setting('email').'.',
            ]);
        }

        return $next($request);
    }
}
