<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $logger = app(\App\Services\LoginLogger::class);
        $agentParser = function (?string $ua) use ($logger) {
            $p = $logger->parseUserAgent((string) $ua);

            return trim(($p['browser'] ?? 'Unknown browser').' · '.($p['os'] ?? 'Unknown OS'));
        };

        $sessions = \Illuminate\Support\Facades\DB::table('sessions')
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn ($s) => (object) [
                'device' => $agentParser($s->user_agent),
                'ip' => $s->ip_address,
                'last_active' => \Illuminate\Support\Carbon::createFromTimestamp($s->last_activity, config('app.timezone')),
                'current' => $s->id === $request->session()->getId(),
            ]);

        return view('profile.edit', [
            'user' => $request->user(),
            'sessions' => $sessions,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->safe()->only(['email']));

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }
}
