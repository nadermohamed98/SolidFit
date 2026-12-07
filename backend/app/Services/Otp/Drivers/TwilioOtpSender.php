<?php

namespace App\Services\Otp\Drivers;

use App\Services\Otp\OtpDeliveryException;
use App\Services\Otp\OtpMessage;
use App\Services\Otp\OtpSender;
use Illuminate\Support\Facades\Http;

/** Twilio Programmable Messaging: SMS, or WhatsApp via the "whatsapp:" address prefix. */
class TwilioOtpSender implements OtpSender
{
    public function __construct(
        private string $accountSid,
        private string $authToken,
        private string $smsFrom,
        private string $whatsappFrom,
    ) {}

    public function send(string $phone, string $code, string $channel, string $locale): void
    {
        $whatsapp = $channel === 'whatsapp';

        $response = Http::asForm()
            ->withBasicAuth($this->accountSid, $this->authToken)
            ->timeout(15)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", [
                'From' => $whatsapp ? "whatsapp:{$this->whatsappFrom}" : $this->smsFrom,
                'To' => $whatsapp ? "whatsapp:{$phone}" : $phone,
                'Body' => OtpMessage::text($code, $locale),
            ]);

        if ($response->failed()) {
            throw new OtpDeliveryException('Twilio: '.$response->json('message', $response->body()));
        }
    }
}
