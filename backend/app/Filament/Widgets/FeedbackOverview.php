<?php

namespace App\Filament\Widgets;

use App\Models\MealFeedback;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Average plan rating, share of liked meals and the most common complaint over the last 30 days. */
class FeedbackOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected function getHeading(): ?string
    {
        return __('admin.feedback.stats_heading');
    }

    protected function getStats(): array
    {
        $recent = MealFeedback::where('updated_at', '>=', now()->subDays(30));
        $plans = (clone $recent)->whereNull('meal_id');
        $meals = (clone $recent)->whereNotNull('meal_id');
        $planCount = (clone $plans)->count();
        $mealCount = (clone $meals)->count();
        $liked = (clone $meals)->where('rating', 1)->count();

        $complaint = (clone $meals)->where('rating', -1)->whereNotNull('reasons')->pluck('reasons')
            ->flatten()->countBy()->sortDesc()->keys()->first();

        return [
            Stat::make(__('admin.feedback.avg_plan'), $planCount ? number_format((float) (clone $plans)->avg('rating'), 1).' / 5' : '—')
                ->icon('heroicon-o-star')
                ->description(trans_choice('admin.feedback.ratings_count', $planCount, ['count' => $planCount])),
            Stat::make(__('admin.feedback.liked_meals'), $mealCount ? round($liked / $mealCount * 100).'%' : '—')
                ->icon('heroicon-o-hand-thumb-up')
                ->description(trans_choice('admin.feedback.ratings_count', $mealCount, ['count' => $mealCount]))
                ->color($mealCount && $liked / $mealCount < 0.6 ? 'warning' : 'success'),
            Stat::make(__('admin.feedback.top_complaint'), $complaint ? __("admin.feedback.reasons.{$complaint}") : '—')
                ->icon('heroicon-o-exclamation-circle')
                ->description(__('admin.feedback.last_30')),
        ];
    }
}
