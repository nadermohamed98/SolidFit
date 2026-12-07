<?php

namespace App\Filament\Resources\Exercises;

use App\Filament\Resources\Exercises\Pages\CreateExercise;
use App\Filament\Resources\Exercises\Pages\EditExercise;
use App\Filament\Resources\Exercises\Pages\ListExercises;
use App\Models\Exercise;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** The exercise catalog personal workouts are built from. The AI can only pick active exercises. */
class ExerciseResource extends Resource
{
    protected static ?string $model = Exercise::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?string $slug = 'exercises';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('admin.exercises.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.exercises.plural');
    }

    public static function getRecordTitle($record): string
    {
        return $record?->name() ?? '';
    }

    /** @param  list<string>  $values */
    private static function options(string $group, array $values): array
    {
        return collect($values)->mapWithKeys(fn ($v) => [$v => __("admin.exercises.{$group}.{$v}")])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admin.exercises.sections.names'))->columnSpanFull()->schema([
                Grid::make(3)->schema([
                    TextInput::make('name_en')->label(__('admin.f.name_en'))->required()->maxLength(120),
                    TextInput::make('name_ar')->label(__('admin.f.name_ar'))->required()->maxLength(120),
                    TextInput::make('slug')->label(__('admin.f.slug'))->required()->alphaDash()->unique(ignoreRecord: true),
                ]),
            ]),
            Section::make(__('admin.exercises.sections.details'))->columnSpanFull()->schema([
                Grid::make(4)->schema([
                    Select::make('muscle')->label(__('admin.exercises.f.muscle'))->options(self::options('muscles', Exercise::MUSCLES))->required(),
                    Select::make('equipment')->label(__('admin.exercises.f.equipment'))->options(self::options('equipment', Exercise::EQUIPMENT))->required()
                        ->helperText(__('admin.exercises.home_help')),
                    Select::make('level')->label(__('admin.exercises.f.level'))->options(self::options('levels', Exercise::LEVELS))->default('beginner')->required(),
                    Select::make('pattern')->label(__('admin.exercises.f.pattern'))->options(self::options('patterns', Exercise::PATTERNS))
                        ->default('squat')->required()->searchable()->helperText(__('admin.exercises.pattern_help')),
                ]),
                Grid::make(3)->schema([
                    Toggle::make('timed')->label(__('admin.exercises.f.timed'))->helperText(__('admin.exercises.timed_help'))->inline(false),
                    Toggle::make('high_impact')->label(__('admin.exercises.f.high_impact'))->helperText(__('admin.exercises.impact_help'))->inline(false),
                    Toggle::make('is_active')->label(__('admin.f.is_active'))->default(true)->inline(false),
                ]),
            ]),
            Section::make(__('admin.exercises.sections.how'))->columnSpanFull()->schema([
                Grid::make(2)->schema([
                    Textarea::make('how_en')->label(__('admin.exercises.f.how_en'))->rows(3)->maxLength(500),
                    Textarea::make('how_ar')->label(__('admin.exercises.f.how_ar'))->rows(3)->maxLength(500),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $locale = app()->getLocale();

        return $table
            ->defaultSort('muscle')
            ->columns([
                TextColumn::make("name_{$locale}")->label(__('admin.f.name'))
                    ->description(fn (Exercise $e) => $locale === 'ar' ? $e->name_en : $e->name_ar)
                    ->searchable(['name_en', 'name_ar', 'slug'])->sortable(),
                TextColumn::make('muscle')->label(__('admin.exercises.f.muscle'))->badge()
                    ->formatStateUsing(fn ($state) => __("admin.exercises.muscles.{$state}"))->sortable(),
                TextColumn::make('equipment')->label(__('admin.exercises.f.equipment'))
                    ->formatStateUsing(fn ($state) => __("admin.exercises.equipment.{$state}"))
                    ->description(fn (Exercise $e) => $e->allowedAt('home') ? __('admin.exercises.home_ok') : __('admin.exercises.gym_only')),
                TextColumn::make('pattern')->label(__('admin.exercises.f.pattern'))->formatStateUsing(fn ($state) => __("admin.exercises.patterns.{$state}"))->toggleable(),
                TextColumn::make('level')->label(__('admin.exercises.f.level'))->formatStateUsing(fn ($state) => __("admin.exercises.levels.{$state}"))->toggleable(),
                IconColumn::make('high_impact')->label(__('admin.exercises.f.high_impact'))->boolean()->toggleable(),
                ToggleColumn::make('is_active')->label(__('admin.f.is_active')),
            ])
            ->filters([
                SelectFilter::make('muscle')->label(__('admin.exercises.f.muscle'))->options(self::options('muscles', Exercise::MUSCLES)),
                SelectFilter::make('equipment')->label(__('admin.exercises.f.equipment'))->options(self::options('equipment', Exercise::EQUIPMENT)),
                TernaryFilter::make('is_active')->label(__('admin.f.is_active')),
            ])
            ->recordActions([EditAction::make()])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExercises::route('/'),
            'create' => CreateExercise::route('/create'),
            'edit' => EditExercise::route('/{record}/edit'),
        ];
    }
}
