<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The temporary monthly plan cap is replaced by the plan quotas (plan_features.meal_plan_generation). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('ai.plan_generations_per_month');
    }

    public function down(): void
    {
        $this->migrator->add('ai.plan_generations_per_month', 3);
    }
};
