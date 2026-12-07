<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Filament\Support\Labels;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Free and Pro: Pro's price options (monthly, 6 months, yearly…) and what each plan includes. The plan keys are fixed; there is no create or delete. */
class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.members');
    }

    public static function getModelLabel(): string
    {
        return __('admin.plans.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.plans.plural');
    }

    public static function getRecordTitle($record): string
    {
        return $record?->name() ?? '';
    }

    public static function form(Schema $schema): Schema
    {
        $isFree = fn (?Plan $record) => $record?->isFree() ?? false;

        return $schema->components([
            Section::make(__('admin.plans.sections.plan'))
                ->columnSpanFull()
                ->description(fn (?Plan $record) => $isFree($record) ? __('admin.plans.free_help') : null)
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name_en')->label(__('admin.f.name_en'))->required()->maxLength(60),
                        TextInput::make('name_ar')->label(__('admin.f.name_ar'))->required()->maxLength(60),
                        TextInput::make('description_en')->label(__('admin.f.description_en'))->maxLength(255),
                        TextInput::make('description_ar')->label(__('admin.f.description_ar'))->maxLength(255),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('sort')->label(__('admin.f.sort'))->numeric()->integer()->default(0),
                        Toggle::make('is_active')->label(__('admin.f.is_active'))->inline(false)
                            ->disabled($isFree)->dehydrated(fn (?Plan $record) => ! $isFree($record)),
                    ]),
                ]),
            Section::make(__('admin.plans.sections.prices'))
                ->columnSpanFull()
                ->description(__('admin.plans.prices_help'))
                ->hidden($isFree)
                ->schema([
                    Repeater::make('prices')
                        ->hiddenLabel()
                        ->relationship('prices')
                        ->orderColumn('sort')
                        ->addActionLabel(__('admin.plans.add_price'))
                        ->minItems(1)
                        ->itemLabel(fn (array $state) => trim(($state['name_'.app()->getLocale()] ?? '').' · '.($state['price_egp'] ?? '').' EGP', ' ·'))
                        ->columns(6)
                        ->schema([
                            TextInput::make('key')->label(__('admin.f.key'))->required()->maxLength(30)->alphaDash()
                                ->unique('plan_prices', 'key', ignoreRecord: true)
                                ->helperText(__('admin.plans.key_help')),
                            TextInput::make('name_en')->label(__('admin.f.name_en'))->required()->maxLength(60),
                            TextInput::make('name_ar')->label(__('admin.f.name_ar'))->required()->maxLength(60),
                            TextInput::make('price_egp')->label(__('admin.f.price_egp'))->numeric()->required()->minValue(1),
                            TextInput::make('duration_days')->label(__('admin.f.duration_days'))->numeric()->integer()->required()->minValue(1)->maxValue(366),
                            Toggle::make('is_active')->label(__('admin.f.is_active'))->inline(false)->default(true),
                        ]),
                ]),
            Section::make(__('admin.plans.sections.features'))
                ->columnSpanFull()
                ->description(__('admin.plans.features_help'))
                ->schema([
                    Repeater::make('features')
                        ->hiddenLabel()
                        ->relationship('features', fn ($query) => $query->whereIn('feature_key', array_keys(config('features'))))
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false)
                        ->itemLabel(fn (array $state) => Labels::feature($state['feature_key'] ?? ''))
                        ->columns(2)
                        ->schema([
                            Hidden::make('feature_key'),
                            Toggle::make('enabled')->label(__('admin.f.enabled'))->inline(false),
                            TextInput::make('limit')
                                ->label(fn ($get) => __('admin.f.limit').' · '.Labels::value('period', config('features.'.$get('feature_key').'.period')))
                                ->numeric()->integer()->minValue(0)
                                ->visible(fn ($get) => config('features.'.$get('feature_key').'.type') === 'quota'),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')->label(__('admin.f.name'))->state(fn (Plan $plan) => $plan->name())->weight('bold'),
                TextColumn::make('prices')->label(__('admin.plans.sections.prices'))
                    ->state(fn (Plan $plan) => $plan->isFree() ? ['0 EGP'] : $plan->prices->where('is_active', true)
                        ->map(fn ($p) => $p->name().': '.number_format($p->price_egp).' EGP')->values()->all())
                    ->badge()->color(fn (Plan $plan) => $plan->isFree() ? 'gray' : 'primary'),
                TextColumn::make('features_count')->label(__('admin.f.features'))
                    ->state(fn (Plan $plan) => $plan->features->where('enabled', true)->count().' / '.count(config('features'))),
                IconColumn::make('is_active')->label(__('admin.f.is_active'))->boolean(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with(['features', 'prices']))
            ->recordActions([EditAction::make()])
            ->paginated(false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlans::route('/'),
            'edit' => EditPlan::route('/{record}/edit'),
        ];
    }
}
