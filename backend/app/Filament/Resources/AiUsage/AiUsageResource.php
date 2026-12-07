<?php

namespace App\Filament\Resources\AiUsage;

use App\Filament\Resources\AiUsage\Pages\ListAiUsage;
use App\Filament\Support\Member;
use App\Models\AiUsage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Read-only log of every AI call with tokens and estimated cost. */
class AiUsageResource extends Resource
{
    protected static ?string $model = AiUsage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'ai-usage';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    public static function getModelLabel(): string
    {
        return __('admin.ai_usage.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.ai_usage.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label(__('admin.f.when'))->dateTime()->sortable(),
                TextColumn::make('feature')->label(__('admin.f.feature'))->badge(),
                Member::column(),
                TextColumn::make('model')->label(__('admin.f.model'))->description(fn (AiUsage $u) => $u->provider),
                TextColumn::make('input_tokens')->label(__('admin.f.input_tokens'))->numeric()
                    ->summarize(Sum::make()->label(__('admin.ai_usage.total'))),
                TextColumn::make('output_tokens')->label(__('admin.f.output_tokens'))->numeric()
                    ->summarize(Sum::make()->label(__('admin.ai_usage.total'))),
                TextColumn::make('cost_usd')->label(__('admin.f.cost_usd'))->money('USD', decimalPlaces: 4)->sortable()
                    ->summarize(Sum::make()->label(__('admin.ai_usage.total'))->money('USD', decimalPlaces: 2)),
                TextColumn::make('duration_ms')->label(__('admin.f.duration_ms'))->numeric()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('success')->label(__('admin.f.success'))->boolean(),
                TextColumn::make('error')->label(__('admin.f.error'))->limit(40)->placeholder(__('admin.common.none'))->toggleable(),
            ])
            ->filters([
                SelectFilter::make('feature')->label(__('admin.f.feature'))
                    ->options(fn () => AiUsage::query()->distinct()->pluck('feature', 'feature')->all()),
                Filter::make('failed')->label(__('admin.ai_usage.filters.failed'))->query(fn (Builder $query) => $query->where('success', false)),
                Filter::make('this_month')->label(__('admin.ai_usage.filters.this_month'))
                    ->query(fn (Builder $query) => $query->where('created_at', '>=', now()->startOfMonth()))->default(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAiUsage::route('/')];
    }
}
