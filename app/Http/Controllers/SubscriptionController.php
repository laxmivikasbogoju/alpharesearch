<?php

namespace App\Http\Controllers;

use App\Support\SubscriptionSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('subscriptions.index', [
            'summary' => SubscriptionSummary::for($user),
            'subscriptions' => $user->subscriptions()->with(['plan', 'payment'])->orderByDesc('ends_at')->get(),
        ]);
    }
}
