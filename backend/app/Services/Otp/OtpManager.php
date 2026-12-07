<?php

namespace App\Services\Otp;

use App\Services\Otp\Drivers\GenericHttpOtpSender;
use App\Services\Otp\Drivers\LogOtpSender;
use App\Services\Otp\Drivers\TwilioOtpSender;
use App\Services\Otp\Drivers\WhatsAppCloudOtpSender;
use App\Settings\OtpSettings;
use InvalidArgumentException;

/** Picks the sender for a channel from the admin-controlled OTP settings. */
class OtpManager
{
    public function __construct(private OtpSettings $settings) {}

    public function channelEnabled(string $channel): bool
    {
        return match ($channel) {
            'sms' => $this->settings->sms_enabled,
            'whatsapp' => $this->settings->whatsapp_enabled,
            default => false,
        };
    }

    public function enabledChannels(): array
    {
        return array_values(array_filter(['whatsapp', 'sms'], fn ($c) => $this->channelEnabled($c)));
    }

    public function senderFor(string $channel): OtpSender
    {
        $driver = $channel === 'whatsapp' ? $this->settings->whatsapp_driver : $this->settings->sms_driver;
        $s = $this->settings;

        return match ($driver) {
            'log' => new LogOtpSender,
            'twilio' => new TwilioOtpSender(
                (string) $s->twilio_sid, (string) $s->twilio_token,
                (string) $s->twilio_sms_from, (string) $s->twilio_whatsapp_from,
            ),
            'whatsapp_cloud' => new WhatsAppCloudOtpSender(
                (string) $s->whatsapp_cloud_token, (string) $s->whatsapp_cloud_phone_number_id,
                (string) $s->whatsapp_cloud_template,
            ),
            'generic_http' => new GenericHttpOtpSender(
                (string) $s->http_url, $s->http_method, $s->http_headers, (string) $s->http_body_template,
            ),
            default => throw new InvalidArgumentException("Unknown OTP driver [{$driver}]"),
        };
    }
}
