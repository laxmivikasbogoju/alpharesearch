<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To staff: a client submitted PAN for KRA verification. Contains masked PAN only. */
class KycPendingReviewMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $client) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'KYC pending review: '.$this->client->name);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.kyc-pending', with: [
            'client' => $this->client,
            'adminUrl' => url(config('ra.admin_path')),
        ]);
    }
}
