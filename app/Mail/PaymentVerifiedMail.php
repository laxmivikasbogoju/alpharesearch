<?php

namespace App\Mail;

use App\Models\Payment;
use App\Services\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To client: payment verified, subscription active; invoice PDF attached. */
class PaymentVerifiedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Payment verified: your '.$this->payment->plan->name.' subscription is active');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-verified', with: [
            'payment' => $this->payment->loadMissing(['user', 'plan', 'subscription']),
            'url' => route('dashboard'),
        ]);
    }

    public function attachments(): array
    {
        $path = app(InvoiceService::class)->pathFor($this->payment);

        return [
            Attachment::fromStorageDisk('local', $path)
                ->as('Invoice-'.str_replace('/', '-', $this->payment->invoice_no).'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
