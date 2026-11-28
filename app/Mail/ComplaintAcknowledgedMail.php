<?php

namespace App\Mail;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To client: acknowledgement with ticket number and escalation path. */
class ComplaintAcknowledgedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Complaint $complaint) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Complaint received: ticket '.$this->complaint->ticket_no);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.complaint-acknowledged', with: [
            'complaint' => $this->complaint,
            'url' => $this->complaint->user_id ? route('complaints.show', $this->complaint) : null,
        ]);
    }
}
