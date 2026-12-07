<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** OTP delivery configuration, edited by the super-admin in /admin. */
class OtpSettings extends Settings
{
    public bool $sms_enabled;

    public bool $whatsapp_enabled;

    /** log | twilio | generic_http */
    public string $sms_driver;

    /** log | twilio | whatsapp_cloud */
    public string $whatsapp_driver;

    public ?string $twilio_sid;

    public ?string $twilio_token;

    public ?string $twilio_sms_from;

    public ?string $twilio_whatsapp_from;

    public ?string $whatsapp_cloud_token;

    public ?string $whatsapp_cloud_phone_number_id;

    public ?string $whatsapp_cloud_template;

    public ?string $http_url;

    public string $http_method;

    /** @var array<string, string> */
    public array $http_headers;

    public ?string $http_body_template;

    public static function group(): string
    {
        return 'otp';
    }

    public static function encrypted(): array
    {
        return ['twilio_token', 'whatsapp_cloud_token', 'http_headers'];
    }
}
