<?php

namespace App\Services\Otp\Drivers;

use App\Services\Otp\OtpSender;
use Illuminate\Support\Facades\Log;

/** Development driver: writes the code to storage/logs/laravel.log instead of sending it. */
class LogOtpSender implements OtpSender
{
    public function send(string $phone, string $code, string $channel, string $locale): void
    {
        Log::info("[OTP] {$channel} to {$phone}: {$code}");
    }
}
