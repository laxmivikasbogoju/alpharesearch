<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To client: payment could not be verified, with the reason. */
class PaymentRejectedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Action needed: we could not verify payment '.$this->payment->reference_id);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-rejected', with: [
            'payment' => $this->payment->loadMissing(['user', 'plan']),
            'url' => route('payments.show', $this->payment),
        ]);
    }
}
