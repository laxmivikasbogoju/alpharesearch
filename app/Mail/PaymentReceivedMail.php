<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To client: acknowledgement that their payment details were received and are pending verification. */
class PaymentReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'We received your payment details: '.$this->payment->reference_id);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-received', with: [
            'payment' => $this->payment->loadMissing(['user', 'plan']),
            'url' => route('payments.show', $this->payment),
        ]);
    }
}
