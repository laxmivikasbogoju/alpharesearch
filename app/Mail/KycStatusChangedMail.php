<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To client: their KRA/KYC status was updated by the compliance team. */
class KycStatusChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $client) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your KYC status: '.$this->client->kra_status->getLabel());
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.kyc-status', with: [
            'client' => $this->client,
            'url' => route('onboarding.index'),
        ]);
    }
}
