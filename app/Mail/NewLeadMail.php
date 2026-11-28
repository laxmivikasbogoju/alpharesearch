<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewLeadMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New callback request: '.$this->lead->name);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-lead', with: [
            'lead' => $this->lead->loadMissing('plan'),
            'adminUrl' => url(config('ra.admin_path')),
        ]);
    }
}
