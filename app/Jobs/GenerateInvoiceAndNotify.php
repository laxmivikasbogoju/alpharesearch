<?php

namespace App\Jobs;

use App\Mail\PaymentVerifiedMail;
use App\Models\Payment;
use App\Services\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * After an admin verifies a payment: render the invoice PDF (dompdf is slow, so not in the
 * admin's request) and then queue the "payment verified" email with the PDF attached.
 * If rendering fails the email is still sent; PaymentVerifiedMail and the download route
 * regenerate a missing PDF on demand via InvoiceService::pathFor().
 */
class GenerateInvoiceAndNotify implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $paymentId) {}

    public function handle(InvoiceService $invoices): void
    {
        $payment = Payment::with('user')->find($this->paymentId);
        if (! $payment || ! $payment->isVerified()) {
            return;
        }

        try {
            $invoices->store($payment);
        } catch (Throwable $e) {
            Log::error('Invoice PDF generation failed', ['payment' => $payment->id, 'error' => $e->getMessage()]);
        }

        Mail::to($payment->user->email)->queue(new PaymentVerifiedMail($payment->fresh()));
    }
}
