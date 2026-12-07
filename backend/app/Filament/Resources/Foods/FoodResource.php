<?php

namespace App\Filament\Resources\Foods;

use App\Filament\Resources\Foods\Pages\CreateFood;
use App\Filament\Resources\Foods\Pages\EditFood;
use App\Filament\Resources\Foods\Pages\ListFoods;
use App\Filament\Support\Labels;
use App\Models\Food;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** The food catalog the AI builds plans from. Prices drive meal costs and the budget check. */
class FoodResource extends Resource
{
    protected static ?string $model = Food::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $slug = 'foods';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('admin.foods.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.foods.plural');
    }

    public static function getRecordTitle($record): string
    {
        return $record?->name() ?? '';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.foods.sections.names'))->columnSpanFull()->schema([
                Grid::make(2)->schema([
                    TextInput::make('name_en')->label(__('admin.f.name_en'))->required()->maxLength(120),
                    TextInput::make('name_ar')->label(__('admin.f.name_ar'))->required()->maxLength(120),
                    TextInput::make('slug')->label(__('admin.f.slug'))->required()->alphaDash()->unique(ignoreRecord: true),
                    TextInput::make('code')->label(__('admin.f.code'))->required()->unique(ignoreRecord: true),
                ]),
            ]),
            Section::make(__('admin.foods.sections.nutrition'))->columnSpanFull()->schema([
                Grid::make(5)->schema([
                    TextInput::make('kcal')->label(__('admin.f.kcal'))->numeric()->required()->minValue(0)->maxValue(900),
                    TextInput::make('protein_g')->label(__('admin.f.protein_g'))->numeric()->required()->minValue(0)->maxValue(100),
                    TextInput::make('carbs_g')->label(__('admin.f.carbs_g'))->numeric()->required()->minValue(0)->maxValue(100),
                    TextInput::make('fat_g')->label(__('admin.f.fat_g'))->numeric()->required()->minValue(0)->maxValue(100),
                    TextInput::make('fiber_g')->label(__('admin.f.fiber_g'))->numeric()->default(0)->minValue(0)->maxValue(100),
                ]),
            ]),
            Section::make(__('admin.foods.sections.pricing'))->columnSpanFull()->schema([
                Grid::make(3)->schema([
                    Select::make('category')->label(__('admin.f.category'))->options(Labels::options('category', Food::CATEGORIES))->required(),
                    Select::make('unit')->label(__('admin.f.unit'))->options(Labels::options('unit'))->default('g')->required(),
                    Select::make('budget_tier')->label(__('admin.f.budget_tier'))->options(Labels::options('budget_tier'))->default('medium')->required(),
                ]),
                CheckboxList::make('meal_types')->label(__('admin.f.meal_types'))->options(Labels::options('meal_types'))->columns(4)->required(),
                Grid::make(3)->schema([
                    TextInput::make('price_per_kg_egp')
                        ->label(__('admin.f.price_per_kg'))
                        ->numeric()->minValue(0)
                        ->helperText(__('admin.foods.price_help'))
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($set, $state) => filled($state) ? $set('price_estimated', false) : null),
                    Toggle::make('price_estimated')->label(__('admin.f.price_estimated'))->inline(false),
                    Toggle::make('is_active')->label(__('admin.f.is_active'))->default(true)->inline(false),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->defaultSort('category')
            ->columns([
                TextColumn::make("name_{$locale}")
                    ->label(__('admin.f.name'))
                    ->description(fn (Food $food) => $locale === 'ar' ? $food->name_en : $food->name_ar)
                    ->searchable(['name_en', 'name_ar', 'slug'])
                    ->sortable(),
                TextColumn::make('category')->label(__('admin.f.category'))->badge()
                    ->formatStateUsing(fn ($state) => Labels::value('category', $state))->sortable(),
                TextColumn::make('kcal')->label(__('admin.f.kcal'))->numeric()->sortable(),
                TextColumn::make('protein_g')->label(__('admin.f.protein_g'))->numeric(1)->sortable()->toggleable(),
                TextColumn::make('carbs_g')->label(__('admin.f.carbs_g'))->numeric(1)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('fat_g')->label(__('admin.f.fat_g'))->numeric(1)->toggleable(isToggledHiddenByDefault: true),
                TextInputColumn::make('price_per_kg_egp')
                    ->label(__('admin.f.price_per_kg'))
                    ->type('number')
                    ->rules(['nullable', 'numeric', 'min:0', 'max:100000'])
                    // A price typed by the admin is a checked price.
                    ->updateStateUsing(function (Food $food, $state) {
                        $food->update(['price_per_kg_egp' => filled($state) ? (float) $state : null, 'price_estimated' => blank($state)]);

                        return $state;
                    })
                    ->sortable(),
                IconColumn::make('price_estimated')->label(__('admin.f.price_estimated'))->boolean()
                    ->trueIcon(Heroicon::OutlinedQuestionMarkCircle)->trueColor('warning')
                    ->falseIcon(Heroicon::OutlinedCheckCircle)->falseColor('success'),
                ToggleColumn::make('is_active')->label(__('admin.f.is_active')),
            ])
            ->filters([
                SelectFilter::make('category')->label(__('admin.f.category'))->options(Labels::options('category', Food::CATEGORIES)),
                SelectFilter::make('budget_tier')->label(__('admin.f.budget_tier'))->options(Labels::options('budget_tier')),
                TernaryFilter::make('price_estimated')->label(__('admin.foods.filters.estimated')),
                TernaryFilter::make('is_active')->label(__('admin.f.is_active')),
            ])
            ->recordActions([EditAction::make()])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFoods::route('/'),
            'create' => CreateFood::route('/create'),
            'edit' => EditFood::route('/{record}/edit'),
        ];
    }
}
