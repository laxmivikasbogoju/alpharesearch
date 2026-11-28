<?php

namespace App\Mail;

use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ComplaintUpdatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Complaint $complaint, public ComplaintUpdate $update) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Update on your complaint '.$this->complaint->ticket_no.': '.$this->complaint->status->getLabel());
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.complaint-updated', with: [
            'complaint' => $this->complaint,
            'update' => $this->update,
            'url' => $this->complaint->user_id ? route('complaints.show', $this->complaint) : null,
        ]);
    }
}
