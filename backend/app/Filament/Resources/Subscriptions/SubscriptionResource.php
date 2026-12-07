<?php

namespace App\Filament\Resources\Subscriptions;

use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Filament\Support\Labels;
use App\Filament\Support\Member;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Every period of paid access. Created by "Grant Pro" now and by approved InstaPay payments in milestone 6. */
class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.members');
    }

    public static function getModelLabel(): string
    {
        return __('admin.subscriptions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.subscriptions.plural');
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label(__('admin.f.user'))
                ->required()
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => User::where('role', User::ROLE_USER)
                    ->where(fn ($q) => $q->where('phone', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                    ->limit(20)->get()
                    ->mapWithKeys(fn (User $u) => [$u->id => Member::label($u)]))
                ->getOptionLabelUsing(fn ($value) => Member::label(User::find($value))),
            Select::make('plan_id')
                ->label(__('admin.f.plan'))
                ->required()
                ->options(fn () => Plan::where('key', '!=', Plan::FREE)->get()->mapWithKeys(fn (Plan $p) => [$p->id => $p->name()]))
                ->default(fn () => Plan::where('key', Plan::PRO)->value('id'))
                ->live()
                ->afterStateUpdated(fn ($set, $state) => $set('days', Plan::find($state)?->defaultPrice()?->duration_days ?? 30)),
            TextInput::make('days')
                ->label(__('admin.f.days'))
                ->helperText(__('admin.subscriptions.create_help'))
                ->numeric()->integer()->required()->minValue(1)->maxValue(366)
                ->default(fn () => Plan::pro()->defaultPrice()?->duration_days ?? 30),
            Textarea::make('notes')->label(__('admin.f.notes'))->rows(2)->maxLength(500)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'plan', 'grantedBy']))
            ->columns([
                Member::column(),
                TextColumn::make('plan.name_'.app()->getLocale())->label(__('admin.f.plan'))->badge(),
                TextColumn::make('status')->label(__('admin.f.status'))->badge()
                    ->state(fn (Subscription $s) => $s->status === Subscription::STATUS_ACTIVE && $s->ends_at->isPast() ? Subscription::STATUS_EXPIRED : $s->status)
                    ->formatStateUsing(fn ($state) => Labels::value('subscription_status', $state))
                    ->color(fn ($state) => $state === Subscription::STATUS_ACTIVE ? 'success' : 'gray'),
                TextColumn::make('starts_at')->label(__('admin.f.starts_at'))->date()->sortable(),
                TextColumn::make('ends_at')->label(__('admin.f.ends_at'))->date()->sortable()
                    ->description(fn (Subscription $s) => $s->ends_at->isFuture() ? $s->ends_at->diffForHumans() : null),
                TextColumn::make('source')->label(__('admin.f.source'))->formatStateUsing(fn ($state) => Labels::value('source', $state)),
                TextColumn::make('grantedBy.name')->label(__('admin.f.granted_by'))->placeholder(__('admin.common.none'))->toggleable(),
                TextColumn::make('notes')->label(__('admin.f.notes'))->limit(30)->placeholder(__('admin.common.none'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('current')->label(__('admin.subscriptions.filters.current'))->query(fn (Builder $query) => $query->current())->default(),
                Filter::make('expiring')->label(__('admin.subscriptions.filters.expiring'))
                    ->query(fn (Builder $query) => $query->current()->where('ends_at', '<=', now()->addDays(7))),
                SelectFilter::make('status')->label(__('admin.f.status'))->options(Labels::options('subscription_status')),
                SelectFilter::make('source')->label(__('admin.f.source'))->options(Labels::options('source')),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label(__('admin.subscriptions.cancel'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Subscription $s) => $s->status === Subscription::STATUS_ACTIVE && $s->ends_at->isFuture())
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.subscriptions.cancel_confirm'))
                    ->action(function (Subscription $s) {
                        $s->update(['status' => Subscription::STATUS_CANCELLED, 'ends_at' => now()->max($s->starts_at)]);
                        app(EntitlementService::class)->forget($s->user);
                        Notification::make()->title(__('admin.subscriptions.cancelled'))->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
            'create' => CreateSubscription::route('/create'),
        ];
    }
}
