<?php

namespace App\Filament\Resources\MealFeedback\Pages;

use App\Filament\Resources\MealFeedback\MealFeedbackResource;
use App\Filament\Widgets\FeedbackOverview;
use Filament\Resources\Pages\ListRecords;

class ListMealFeedback extends ListRecords
{
    protected static string $resource = MealFeedbackResource::class;

    protected function getHeaderWidgets(): array
    {
        return [FeedbackOverview::class];
    }
}
