<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Support\Labels;
use App\Models\MealPlan;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MealPlansRelationManager extends RelationManager
{
    protected static string $relationship = 'mealPlans';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.users.relations.meal_plans');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('admin.f.when'))->dateTime(),
                TextColumn::make('status')->label(__('admin.f.status'))->badge()
                    ->formatStateUsing(fn ($state) => Labels::value('plan_status', $state))
                    ->color(fn ($state) => match ($state) {
                        MealPlan::STATUS_READY => 'success',
                        MealPlan::STATUS_FAILED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('est_weekly_cost_egp')->label(__('admin.f.est_cost'))->numeric()->placeholder(__('admin.common.none')),
                TextColumn::make('attempts')->label(__('admin.f.attempts')),
                TextColumn::make('model')->label(__('admin.f.model'))->placeholder(__('admin.common.none')),
                TextColumn::make('error')->label(__('admin.f.error'))->placeholder(__('admin.common.none')),
            ]);
    }
}
