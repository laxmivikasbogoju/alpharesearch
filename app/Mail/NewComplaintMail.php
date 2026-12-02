<?php

namespace App\Mail;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To staff: a new client complaint was raised. */
class NewComplaintMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Complaint $complaint) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New complaint '.$this->complaint->ticket_no.': '.$this->complaint->subject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-complaint', with: [
            'complaint' => $this->complaint,
            'adminUrl' => url(config('ra.admin_path')),
            'resolveBy' => $this->complaint->received_at->copy()->addDays((int) ra_setting('grievance.resolve_within_days')),
        ]);
    }
}
