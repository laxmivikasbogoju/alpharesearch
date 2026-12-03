<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SubscribeController;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        $planId = $request->session()->get(SubscribeController::SESSION_KEY);

        return view('auth.register', [
            'intendedPlan' => $planId ? Plan::find($planId) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'mobile' => preg_replace('/[^\d]/', '', (string) $request->input('mobile')),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            // An unverified sign-up does not hold its email: registering again replaces it (see below).
            'email' => ['required', 'string', 'email:rfc', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (User::where('email', $value)->whereNotIn('id', User::abandonedSignups()->select('id'))->exists()) {
                    $fail('The email has already been taken.');
                }
            }],
            'mobile' => ['required', 'regex:/^(91)?[6-9]\d{9}$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'risk_ack' => ['accepted'],
        ], [
            'mobile.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'risk_ack.accepted' => 'Please confirm you understand that investments are subject to market risks.',
        ]);

        $user = DB::transaction(function () use ($request) {
            User::abandonedSignups()->where('email', $request->email)->first()?->deleteAbandonedSignup();

            return User::create([
                'name' => $request->name,
                'email' => $request->email,
                'mobile' => substr($request->mobile, -10),
                'password' => $request->password, // hashed by the model cast
            ]);
        });

        event(new Registered($user));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('onboarding.index');
    }
}
