<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Log;

/** Development/testing sender: writes the OTP to the application log. Never use in production. */
class LogOtpSender implements OtpSender
{
    public function send(string $mobile, string $code): void
    {
        Log::info("Mobile OTP for {$mobile}: {$code}");
    }
}
