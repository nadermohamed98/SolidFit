<?php

namespace App\Filament\Resources\LegalDocuments;

use App\Filament\Resources\LegalDocuments\Pages\CreateLegalDocument;
use App\Filament\Resources\LegalDocuments\Pages\EditLegalDocument;
use App\Filament\Resources\LegalDocuments\Pages\ListLegalDocuments;
use App\Filament\Resources\LegalDocuments\Pages\ViewLegalDocument;
use App\Filament\Support\Labels;
use App\Models\LegalDocument;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Versioned legal texts. A new version starts as a draft copied from the latest one; publishing makes
 * every member accept it again. Published versions are never edited, so what people accepted stays on record.
 */
class LegalDocumentResource extends Resource
{
    protected static ?string $model = LegalDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('admin.legal.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.legal.plural');
    }

    public static function getRecordTitle($record): string
    {
        return $record ? $record->title(app()->getLocale()).' v'.$record->version : '';
    }

    public static function canEdit(Model $record): bool
    {
        return $record->published_at === null;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function status(LegalDocument $doc): string
    {
        if ($doc->published_at === null || $doc->published_at->isFuture()) {
            return 'draft';
        }

        return LegalDocument::currentOfType($doc->type)?->is($doc) ? 'live' : 'old';
    }

    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label(__('admin.legal.publish'))
            ->icon(Heroicon::OutlinedMegaphone)
            ->color('primary')
            ->visible(fn (LegalDocument $record) => $record->published_at === null && auth()->user()?->isSuperAdmin())
            ->requiresConfirmation()
            ->modalDescription(__('admin.legal.publish_confirm'))
            ->action(function (LegalDocument $record) {
                $record->update(['published_at' => now()]);
                Notification::make()->title(__('admin.legal.published'))->success()->send();
            });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                Grid::make(3)->schema([
                    Select::make('type')
                        ->label(__('admin.f.type'))
                        ->options(Labels::options('legal_type', LegalDocument::TYPES))
                        ->required()
                        ->disabledOn('edit')
                        ->live()
                        ->helperText(fn (string $operation) => $operation === 'create' ? __('admin.legal.prefilled') : null)
                        // Start a new version from the latest text of that type.
                        ->afterStateUpdated(function ($set, $state, string $operation) {
                            if ($operation !== 'create' || ! $state) {
                                return;
                            }
                            $latest = LegalDocument::where('type', $state)->orderByDesc('version')->first();
                            foreach (['title_en', 'title_ar', 'body_en', 'body_ar', 'requires_acceptance'] as $field) {
                                $set($field, $latest?->{$field});
                            }
                        }),
                    TextInput::make('title_en')->label(__('admin.f.title_en'))->required()->maxLength(255),
                    TextInput::make('title_ar')->label(__('admin.f.title_ar'))->required()->maxLength(255),
                ]),
                Toggle::make('requires_acceptance')->label(__('admin.f.requires_acceptance'))->default(true),
                MarkdownEditor::make('body_en')->label(__('admin.f.body_en'))->required(),
                MarkdownEditor::make('body_ar')->label(__('admin.f.body_ar'))->required()->extraAttributes(['dir' => 'rtl']),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(4)->schema([
                TextEntry::make('type')->label(__('admin.f.type'))->formatStateUsing(fn ($state) => Labels::value('legal_type', $state)),
                TextEntry::make('version')->label(__('admin.f.version')),
                TextEntry::make('published_at')->label(__('admin.f.published_at'))->dateTime()->placeholder(__('admin.legal.draft')),
                IconEntry::make('requires_acceptance')->label(__('admin.f.requires_acceptance'))->boolean(),
            ]),
            Section::make('English')->columnSpanFull()->collapsible()->schema([
                TextEntry::make('title_en')->hiddenLabel()->weight('bold'),
                TextEntry::make('body_en')->hiddenLabel()->markdown()->prose(),
            ]),
            Section::make('العربية')->columnSpanFull()->collapsible()->schema([
                TextEntry::make('title_ar')->hiddenLabel()->weight('bold'),
                TextEntry::make('body_ar')->hiddenLabel()->markdown()->prose()->extraAttributes(['dir' => 'rtl']),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('version', 'desc')
            ->defaultGroup('type')
            ->columns([
                TextColumn::make('type')->label(__('admin.f.type'))->formatStateUsing(fn ($state) => Labels::value('legal_type', $state)),
                TextColumn::make('version')->label(__('admin.f.version'))->prefix('v')->sortable(),
                TextColumn::make('title_'.app()->getLocale())->label(__('admin.f.title_'.app()->getLocale()))->limit(50),
                TextColumn::make('status')->label(__('admin.f.status'))->badge()
                    ->state(fn (LegalDocument $doc) => self::status($doc))
                    ->formatStateUsing(fn ($state) => __("admin.legal.{$state}"))
                    ->color(fn ($state) => ['draft' => 'warning', 'live' => 'success', 'old' => 'gray'][$state]),
                TextColumn::make('published_at')->label(__('admin.f.published_at'))->dateTime()->placeholder(__('admin.common.none')),
            ])
            ->filters([
                SelectFilter::make('type')->label(__('admin.f.type'))->options(Labels::options('legal_type', LegalDocument::TYPES)),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), self::publishAction()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLegalDocuments::route('/'),
            'create' => CreateLegalDocument::route('/create'),
            'view' => ViewLegalDocument::route('/{record}'),
            'edit' => EditLegalDocument::route('/{record}/edit'),
        ];
    }
}
