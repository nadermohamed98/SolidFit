<?php

namespace App\Filament\Widgets;

use App\Models\AiUsage;
use App\Models\MealPlan;
use App\Settings\AiSettings;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AiUsageThisMonth extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getHeading(): ?string
    {
        return __('admin.stats.ai_heading');
    }

    protected function getStats(): array
    {
        $since = now()->startOfMonth();
        $usage = AiUsage::where('created_at', '>=', $since);
        $calls = (clone $usage)->count();
        $failed = (clone $usage)->where('success', false)->count();
        $cost = (float) (clone $usage)->sum('cost_usd');
        $plans = MealPlan::where('created_at', '>=', $since)->where('status', MealPlan::STATUS_READY)->count();
        $settings = app(AiSettings::class);

        return [
            Stat::make(__('admin.stats.ai_cost'), '$'.number_format($cost, 2))
                ->icon('heroicon-o-currency-dollar')
                ->description("{$settings->provider} / {$settings->model}"),
            Stat::make(__('admin.stats.ai_calls'), number_format($calls))
                ->icon('heroicon-o-cpu-chip')
                ->description($failed ? __('admin.stats.failed', ['count' => $failed]) : __('admin.stats.no_failures'))
                ->color($failed ? 'warning' : 'success'),
            Stat::make(__('admin.stats.plans_built'), number_format($plans))
                ->icon('heroicon-o-sparkles')
                ->description($plans ? __('admin.stats.per_plan', ['cost' => '$'.number_format($cost / $plans, 3)]) : __('admin.common.none')),
        ];
    }
}
