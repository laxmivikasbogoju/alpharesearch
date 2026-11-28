<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** "Log out other devices" for clients. */
class OtherSessionsController extends Controller
{
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('otherSessions', [
            'password' => ['required', 'string', 'current_password:web'],
        ]);

        $user = $request->user();

        // Re-hashes the password so AuthenticateSession rejects every other session ...
        Auth::guard('web')->logoutOtherDevices($request->string('password'));

        // ... and removes their rows from the database session store straight away.
        $removed = DB::table('sessions')
            ->where('user_id', $user->getAuthIdentifier())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        activity('auth')->causedBy($user)->performedOn($user)
            ->withProperties(['sessions_removed' => $removed])
            ->log('Logged out other devices');

        return back()->with('status', 'other-sessions-logged-out');
    }
}
