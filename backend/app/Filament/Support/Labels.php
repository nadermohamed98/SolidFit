<?php

namespace App\Filament\Support;

/** Translated admin labels for stored values (goals, categories, statuses...), from lang/{en,ar}/admin.php. */
class Labels
{
    /** @return array<string, string> value => label */
    public static function options(string $group, ?array $values = null): array
    {
        $labels = __("admin.values.{$group}");
        if ($values === null) {
            return $labels;
        }

        return collect($values)->mapWithKeys(fn ($v) => [$v => $labels[$v] ?? $v])->all();
    }

    public static function value(string $group, ?string $value): string
    {
        if ($value === null || $value === '') {
            return __('admin.common.none');
        }

        return __("admin.values.{$group}")[$value] ?? $value;
    }

    public static function feature(string $key): string
    {
        return config("features.{$key}.label.".app()->getLocale()) ?? $key;
    }
}
