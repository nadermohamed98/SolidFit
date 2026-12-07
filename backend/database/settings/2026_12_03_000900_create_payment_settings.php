<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.instapay_enabled', true);
        $this->migrator->add('payments.instapay_address', null);
        $this->migrator->add('payments.instapay_phone', null);
        $this->migrator->add('payments.account_name', null);
        $this->migrator->add('payments.instapay_link', null);
        $this->migrator->add('payments.review_hours', 6);
        $this->migrator->add('payments.instructions_en', null);
        $this->migrator->add('payments.instructions_ar', null);
    }
};
