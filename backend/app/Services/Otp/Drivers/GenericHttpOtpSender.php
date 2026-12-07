<?php

namespace App\Services\Otp\Drivers;

use App\Services\Otp\OtpDeliveryException;
use App\Services\Otp\OtpMessage;
use App\Services\Otp\OtpSender;
use Illuminate\Support\Facades\Http;

/**
 * For local SMS gateways (e.g. Egyptian providers) that take a simple HTTP request.
 * The body template is JSON with placeholders {phone}, {phone_local}, {message}, {code}.
 */
class GenericHttpOtpSender implements OtpSender
{
    public function __construct(
        private string $url,
        private string $method,
        private array $headers,
        private string $bodyTemplate,
    ) {}

    public function send(string $phone, string $code, string $channel, string $locale): void
    {
        $vars = [
            '{phone}' => $phone,
            '{phone_local}' => preg_replace('/^\+20/', '0', $phone),
            '{message}' => OtpMessage::text($code, $locale),
            '{code}' => $code,
        ];

        $template = json_decode($this->bodyTemplate, true) ?: [];
        array_walk_recursive($template, function (&$value) use ($vars) {
            if (is_string($value)) {
                $value = strtr($value, $vars);
            }
        });

        $request = Http::withHeaders($this->headers)->timeout(15);
        $response = strtoupper($this->method) === 'GET'
            ? $request->get($this->url, $template)
            : $request->post($this->url, $template);

        if ($response->failed()) {
            throw new OtpDeliveryException('SMS gateway: HTTP '.$response->status());
        }
    }
}
