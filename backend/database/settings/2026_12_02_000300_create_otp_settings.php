<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('otp.sms_enabled', true);
        $this->migrator->add('otp.whatsapp_enabled', true);
        $this->migrator->add('otp.sms_driver', 'log');
        $this->migrator->add('otp.whatsapp_driver', 'log');

        $this->migrator->add('otp.twilio_sid', null);
        $this->migrator->addEncrypted('otp.twilio_token', null);
        $this->migrator->add('otp.twilio_sms_from', null);
        $this->migrator->add('otp.twilio_whatsapp_from', null);

        $this->migrator->addEncrypted('otp.whatsapp_cloud_token', null);
        $this->migrator->add('otp.whatsapp_cloud_phone_number_id', null);
        $this->migrator->add('otp.whatsapp_cloud_template', 'solidfit_login_code');

        $this->migrator->add('otp.http_url', null);
        $this->migrator->add('otp.http_method', 'POST');
        $this->migrator->addEncrypted('otp.http_headers', []);
        $this->migrator->add('otp.http_body_template', '{"to": "{phone}", "message": "{message}"}');
    }
};
