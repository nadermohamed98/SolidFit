<?php

namespace App\Filament\Resources\PaymentRequests;

use App\Filament\Resources\PaymentRequests\Pages\ListPaymentRequests;
use App\Filament\Resources\PaymentRequests\Pages\ViewPaymentRequest;
use App\Filament\Support\Member;
use App\Models\PaymentRequest;
use App\Settings\PaymentSettings;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** InstaPay receipts sent by members. An admin checks the bank app, then approves (Pro starts) or rejects. */
class PaymentRequestResource extends Resource
{
    protected static ?string $model = PaymentRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $slug = 'payments';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.members');
    }

    public static function getModelLabel(): string
    {
        return __('admin.payments.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.payments.plural');
    }

    /** Number of payments waiting, so nobody misses one. */
    public static function getNavigationBadge(): ?string
    {
        $count = PaymentRequest::pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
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

    public static function statusColor(string $status): string
    {
        return match ($status) {
            PaymentRequest::STATUS_PENDING => 'warning',
            PaymentRequest::STATUS_APPROVED => 'success',
            PaymentRequest::STATUS_REJECTED => 'danger',
            default => 'gray',
        };
    }

    public static function infolist(Schema $schema): Schema
    {
        $none = __('admin.common.none');

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 5])->columnSpanFull()->schema([
                Section::make(__('admin.payments.sections.check'))
                    ->columnSpan(['lg' => 3])
                    ->description(fn (PaymentRequest $record) => __('admin.payments.check_help', [
                        'amount' => (float) $record->amount_egp, 'reference' => $record->reference,
                    ]))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('duplicate')->hiddenLabel()->columnSpanFull()->color('danger')->weight('bold')
                            ->icon(Heroicon::OutlinedExclamationTriangle)
                            ->state(fn (PaymentRequest $record) => ($ids = $record->duplicates()->pluck('id'))->isNotEmpty()
                                ? __('admin.payments.duplicate', ['ids' => $ids->implode(', #')]) : null)
                            ->visible(fn (PaymentRequest $record) => $record->duplicates()->exists()),
                        TextEntry::make('amount_egp')->label(__('admin.payments.f.amount'))->money('EGP')->size('lg')->weight('bold'),
                        TextEntry::make('reference')->label(__('admin.payments.f.reference'))->copyable()->fontFamily('mono'),
                        TextEntry::make('sender_name')->label(__('admin.payments.f.sender_name'))->copyable(),
                        TextEntry::make('sender_account')->label(__('admin.payments.f.sender_account'))->copyable()->placeholder($none),
                        Member::entry(),
                        TextEntry::make('plan.name_'.app()->getLocale())->label(__('admin.payments.f.plan'))->badge()
                            ->suffix(fn (PaymentRequest $record) => ' · '.($record->price?->name() ?? $record->days.' '.__('admin.payments.f.days'))),
                        TextEntry::make('created_at')->label(__('admin.payments.f.submitted'))->dateTime()
                            ->helperText(fn (PaymentRequest $record) => $record->created_at->diffForHumans()),
                    ]),
                Section::make(__('admin.payments.f.screenshot'))
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        ImageEntry::make('screenshot')->hiddenLabel()
                            ->state(fn (PaymentRequest $record) => route('admin.payment-screenshot', $record))
                            ->imageHeight(520)
                            ->extraImgAttributes(['class' => 'rounded-lg object-contain', 'loading' => 'lazy'])
                            ->url(fn (PaymentRequest $record) => route('admin.payment-screenshot', $record), shouldOpenInNewTab: true),
                    ]),
            ]),
            Section::make(__('admin.payments.sections.review'))
                ->columnSpanFull()
                ->columns(4)
                ->hidden(fn (PaymentRequest $record) => $record->isPending())
                ->schema([
                    TextEntry::make('status')->label(__('admin.f.status'))->badge()
                        ->formatStateUsing(fn ($state) => __("admin.payments.status.{$state}"))
                        ->color(fn ($state) => self::statusColor($state)),
                    TextEntry::make('reviewer.name')->label(__('admin.payments.f.reviewed_by'))->placeholder($none),
                    TextEntry::make('reviewed_at')->label(__('admin.payments.f.reviewed_at'))->dateTime()->placeholder($none),
                    TextEntry::make('subscription.ends_at')->label(__('admin.payments.f.subscription'))->date()->placeholder($none),
                    TextEntry::make('rejection_reason')->label(__('admin.payments.f.reason'))->columnSpanFull()
                        ->visible(fn (PaymentRequest $record) => filled($record->rejection_reason)),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $hours = app(PaymentSettings::class)->review_hours;

        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'plan', 'price', 'reviewer']))
            ->recordUrl(fn (PaymentRequest $record) => self::getUrl('view', ['record' => $record]))
            ->poll('30s')
            ->columns([
                Member::column(),
                TextColumn::make('reference')->label(__('admin.payments.f.reference'))->fontFamily('mono')->searchable(),
                TextColumn::make('sender_name')->label(__('admin.payments.f.sender_name'))->searchable()
                    ->description(fn (PaymentRequest $r) => $r->sender_account),
                TextColumn::make('amount_egp')->label(__('admin.payments.f.amount'))->money('EGP')->sortable()
                    ->description(fn (PaymentRequest $r) => $r->price?->name()),
                TextColumn::make('status')->label(__('admin.f.status'))->badge()
                    ->formatStateUsing(fn ($state) => __("admin.payments.status.{$state}"))
                    ->color(fn ($state) => self::statusColor($state)),
                TextColumn::make('created_at')->label(__('admin.payments.f.submitted'))->since()->sortable()
                    ->color(fn (PaymentRequest $r) => $r->isOverdue($hours) ? 'danger' : null)
                    ->description(fn (PaymentRequest $r) => $r->isOverdue($hours) ? __('admin.payments.overdue', ['hours' => $hours]) : null),
                TextColumn::make('reviewer.name')->label(__('admin.payments.f.reviewed_by'))->placeholder(__('admin.common.none'))->toggleable(),
            ])
            ->filters([
                Filter::make('pending')->label(__('admin.payments.filters.pending'))->query(fn (Builder $query) => $query->pending())->default(),
                Filter::make('overdue')->label(__('admin.payments.filters.overdue'))
                    ->query(fn (Builder $query) => $query->pending()->where('created_at', '<', now()->subHours($hours))),
                SelectFilter::make('status')->label(__('admin.f.status'))
                    ->options(collect(__('admin.payments.status'))->all()),
            ])
            ->recordActions([ViewAction::make(), ...PaymentRequestActions::all()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentRequests::route('/'),
            'view' => ViewPaymentRequest::route('/{record}'),
        ];
    }
}
