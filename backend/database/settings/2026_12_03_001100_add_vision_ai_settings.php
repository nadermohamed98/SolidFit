<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // A second model only for reading photos (InBody reports), because the main model may be text-only.
        // Gemini 2.5 Flash: about $0.30 / $2.50 per million input / output tokens.
        $this->migrator->add('ai.vision_provider', 'gemini');
        $this->migrator->add('ai.vision_model', 'gemini-2.5-flash');
        $this->migrator->add('ai.vision_input_price_per_mtok', 0.30);
        $this->migrator->add('ai.vision_output_price_per_mtok', 2.50);
    }
};
