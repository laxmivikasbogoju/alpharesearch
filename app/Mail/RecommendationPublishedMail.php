<?php

namespace App\Mail;

use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RecommendationPublishedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Recommendation $recommendation, public User $client) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New recommendation in your dashboard: '.$this->recommendation->instrumentLabel());
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.recommendation-published', with: [
            'rec' => $this->recommendation,
            'client' => $this->client,
            'url' => route('dashboard'),
        ]);
    }
}
