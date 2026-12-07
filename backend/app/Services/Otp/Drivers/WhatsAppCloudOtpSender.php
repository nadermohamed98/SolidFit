<?php

namespace App\Services\Otp\Drivers;

use App\Services\Otp\OtpDeliveryException;
use App\Services\Otp\OtpSender;
use Illuminate\Support\Facades\Http;

/**
 * Meta WhatsApp Cloud API. Requires an approved "authentication" template with
 * one body parameter (the code) and a copy-code button. SMS is not supported here.
 */
class WhatsAppCloudOtpSender implements OtpSender
{
    public function __construct(
        private string $accessToken,
        private string $phoneNumberId,
        private string $templateName,
    ) {}

    public function send(string $phone, string $code, string $channel, string $locale): void
    {
        $response = Http::withToken($this->accessToken)
            ->timeout(15)
            ->post("https://graph.facebook.com/v21.0/{$this->phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => ltrim($phone, '+'),
                'type' => 'template',
                'template' => [
                    'name' => $this->templateName,
                    'language' => ['code' => $locale === 'ar' ? 'ar' : 'en'],
                    'components' => [
                        ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
                        ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]],
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new OtpDeliveryException('WhatsApp: '.$response->json('error.message', $response->body()));
        }
    }
}
