<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeadRequest;
use App\Mail\NewLeadMail;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    public function store(StoreLeadRequest $request): RedirectResponse
    {
        $success = redirect()->to(route('home').'#contact')
            ->with('lead_status', 'Thank you. We will call you back within one working day.');

        // Honeypot filled: pretend success, store nothing.
        if ($request->isSpam()) {
            Log::info('Lead honeypot triggered', ['ip' => $request->ip()]);

            return $success;
        }

        $lead = Lead::create([
            ...$request->safe()->only(['name', 'phone', 'email', 'plan_id', 'message']),
            'consent' => true,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
        ]);

        Mail::to(config('ra.notify_email'))->queue(new NewLeadMail($lead));

        return $success;
    }
}
