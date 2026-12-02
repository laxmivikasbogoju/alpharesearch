<?php

namespace App\Services\Otp;

/** Delivers a one-time code to a mobile number. Implement this for an SMS gateway (MSG91, Twilio, etc.). */
interface OtpSender
{
    public function send(string $mobile, string $code): void;
}
