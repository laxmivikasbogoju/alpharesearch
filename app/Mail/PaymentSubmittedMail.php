<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To staff: a client submitted a CeFCoM payment reference for verification. */
class PaymentSubmittedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Payment to verify: '.$this->payment->reference_id.' ('.inr($this->payment->total).')');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.payment-submitted', with: [
            'payment' => $this->payment->loadMissing(['user', 'plan']),
            'adminUrl' => url(config('ra.admin_path')),
        ]);
    }
}
