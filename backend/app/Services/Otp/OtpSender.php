<?php

namespace App\Services\Otp;

interface OtpSender
{
    /**
     * Deliver a one-time code to an E.164 phone number.
     *
     * @param  string  $channel  'sms' or 'whatsapp'
     *
     * @throws OtpDeliveryException when the provider rejects the message
     */
    public function send(string $phone, string $code, string $channel, string $locale): void;
}
