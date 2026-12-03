<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Breeze's verification email, sent from the database queue instead of inside the
 * registration / "resend" request (SMTPS can take seconds). The signed link is built
 * when the job runs, so it expires auth.verification.expire minutes after it is sent.
 */
class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct()
    {
        $this->afterCommit();
    }
}
