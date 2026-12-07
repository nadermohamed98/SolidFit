<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Start cheap: Claude Haiku 5.5 ($0.10 / $0.50 per million input / output tokens).
        $this->migrator->add('ai.provider', 'anthropic');
        $this->migrator->add('ai.model', 'claude-haiku-5-5');
        $this->migrator->add('ai.temperature', null);
        $this->migrator->add('ai.max_tokens', 16000);
        $this->migrator->add('ai.timeout_seconds', 180);
        $this->migrator->add('ai.effort', 'low');
        $this->migrator->add('ai.input_price_per_mtok', 0.10);
        $this->migrator->add('ai.output_price_per_mtok', 0.50);
        $this->migrator->add('ai.plan_generations_per_month', 3);

        // Keys can also come from .env the first time, so local testing works before the admin page is used.
        $this->migrator->addEncrypted('ai.anthropic_key', env('ANTHROPIC_API_KEY') ?: null);
        $this->migrator->addEncrypted('ai.openai_key', env('OPENAI_API_KEY') ?: null);
        $this->migrator->addEncrypted('ai.deepseek_key', env('DEEPSEEK_API_KEY') ?: null);
        $this->migrator->addEncrypted('ai.gemini_key', env('GEMINI_API_KEY') ?: null);
        $this->migrator->addEncrypted('ai.openrouter_key', env('OPENROUTER_API_KEY') ?: null);
    }
};
