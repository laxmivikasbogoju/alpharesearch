<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "My Payments" for clients. Files are streamed from the private disk after an ownership check. */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        return view('payments.index', [
            'payments' => $request->user()->payments()->with(['plan', 'subscription'])->latest()->paginate(15),
        ]);
    }

    public function show(Payment $payment): View
    {
        Gate::authorize('view', $payment);

        return view('payments.show', ['payment' => $payment->load(['plan', 'subscription'])]);
    }

    public function proof(Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment);
        abort_unless($payment->screenshot_path && Storage::disk('local')->exists($payment->screenshot_path), 404);

        return Storage::disk('local')->response($payment->screenshot_path, 'payment-proof-'.$payment->id.'.'.pathinfo($payment->screenshot_path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
        ]);
    }

    public function invoice(Payment $payment, InvoiceService $invoices): StreamedResponse
    {
        Gate::authorize('downloadInvoice', $payment);

        $path = $invoices->pathFor($payment);

        return Storage::disk('local')->download($path, 'Invoice-'.str_replace('/', '-', $payment->invoice_no).'.pdf', [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
