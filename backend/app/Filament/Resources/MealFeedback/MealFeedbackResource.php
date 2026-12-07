<?php

namespace App\Filament\Resources\MealFeedback;

use App\Filament\Resources\MealFeedback\Pages\ListMealFeedback;
use App\Filament\Support\Member;
use App\Models\MealFeedback;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** What Pro members think of their meals and plans. Read-only: the AI already uses it for their next plans. */
class MealFeedbackResource extends Resource
{
    protected static ?string $model = MealFeedback::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?string $slug = 'feedback';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.members');
    }

    public static function getModelLabel(): string
    {
        return __('admin.feedback.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.feedback.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /** @return array<string, string> */
    public static function reasonOptions(): array
    {
        return collect([...MealFeedback::MEAL_REASONS_UP, ...MealFeedback::MEAL_REASONS_DOWN])
            ->mapWithKeys(fn (string $r) => [$r => __("admin.feedback.reasons.{$r}")])
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('updated_at')->label(__('admin.feedback.f.when'))->since()->sortable(),
                Member::column(),
                TextColumn::make('target')->label(__('admin.feedback.f.about'))
                    ->state(fn (MealFeedback $r) => $r->isPlanRating() ? __('admin.feedback.whole_plan', ['id' => $r->meal_plan_id]) : $r->meal_name)
                    ->description(fn (MealFeedback $r) => $r->isPlanRating() ? null : $r->foods)
                    ->wrap(),
                TextColumn::make('rating')->label(__('admin.feedback.f.rating'))->badge()
                    ->formatStateUsing(fn (MealFeedback $r) => $r->isPlanRating() ? str_repeat('★', $r->rating).str_repeat('☆', 5 - $r->rating) : ($r->rating > 0 ? '👍' : '👎'))
                    ->color(fn (MealFeedback $r) => match (true) {
                        $r->isPlanRating() => $r->rating >= 4 ? 'success' : ($r->rating <= 2 ? 'danger' : 'warning'),
                        default => $r->rating > 0 ? 'success' : 'danger',
                    }),
                TextColumn::make('reasons')->label(__('admin.feedback.f.reasons'))->badge()
                    ->formatStateUsing(fn (string $state) => __("admin.feedback.reasons.{$state}")),
                TextColumn::make('comment')->label(__('admin.feedback.f.comment'))->wrap()->limit(120)->placeholder('—'),
            ])
            ->filters([
                TernaryFilter::make('whole_plan')->label(__('admin.feedback.f.type'))
                    ->trueLabel(__('admin.feedback.plans_only'))->falseLabel(__('admin.feedback.meals_only'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNull('meal_id'),
                        false: fn (Builder $query) => $query->whereNotNull('meal_id'),
                    ),
                SelectFilter::make('mood')->label(__('admin.feedback.f.rating'))
                    ->options(['good' => __('admin.feedback.good'), 'bad' => __('admin.feedback.bad')])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'good' => $query->where(fn ($q) => $q->where(fn ($q) => $q->whereNotNull('meal_id')->where('rating', 1))->orWhere(fn ($q) => $q->whereNull('meal_id')->where('rating', '>=', 4))),
                        'bad' => $query->where(fn ($q) => $q->where(fn ($q) => $q->whereNotNull('meal_id')->where('rating', -1))->orWhere(fn ($q) => $q->whereNull('meal_id')->where('rating', '<=', 2))),
                        default => $query,
                    }),
                SelectFilter::make('reason')->label(__('admin.feedback.f.reasons'))
                    ->options(self::reasonOptions())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereJsonContains('reasons', $data['value']) : $query),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListMealFeedback::route('/')];
    }
}
