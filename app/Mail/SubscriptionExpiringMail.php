<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** To client: subscription ends soon (sent 7 days and 1 day before). */
class SubscriptionExpiringMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription, public int $daysLeft) {}

    public function envelope(): Envelope
    {
        $when = $this->daysLeft <= 1 ? 'tomorrow' : "in {$this->daysLeft} days";

        return new Envelope(subject: 'Your '.$this->subscription->plan->name.' subscription ends '.$when);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.subscription-expiring', with: [
            'subscription' => $this->subscription,
            'daysLeft' => $this->daysLeft,
            'url' => route('checkout.show', $this->subscription->plan),
        ]);
    }
}
