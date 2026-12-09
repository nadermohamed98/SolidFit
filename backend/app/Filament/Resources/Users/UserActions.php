<?php

namespace App\Filament\Resources\Users;

use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/** Member actions shared by the members table and the member page. */
class UserActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::grantPro(), self::revokePro(), self::suspend(), self::reactivate()];
    }

    public static function grantPro(): Action
    {
        return Action::make('grantPro')
            ->label(__('admin.users.grant_pro'))
            ->icon(Heroicon::OutlinedSparkles)
            ->color('primary')
            ->visible(fn (User $record) => ! $record->isAdmin())
            ->modalDescription(__('admin.users.grant_help'))
            ->schema([
                // Pro, or a Coach Bundle tier.
                Select::make('plan')
                    ->label(__('admin.users.plan'))
                    ->options(fn () => Plan::active()->where('key', '!=', Plan::FREE)->orderBy('sort')->get()->mapWithKeys(fn (Plan $p) => [$p->key => $p->name()])->all())
                    ->default(Plan::PRO)
                    ->required()
                    ->native(false),
                TextInput::make('days')
                    ->label(__('admin.f.days'))
                    ->numeric()->integer()->required()->minValue(1)->maxValue(366)
                    ->default(fn () => Plan::pro()->defaultPrice()?->duration_days ?? 30),
                Textarea::make('notes')->label(__('admin.f.notes'))->rows(2)->maxLength(500),
            ])
            ->action(function (User $record, array $data, EntitlementService $entitlements) {
                $plan = Plan::where('key', $data['plan'] ?? Plan::PRO)->firstOrFail();
                $entitlements->grant($record, $plan, (int) $data['days'], auth()->user(), $data['notes'] ?? null);

                Notification::make()
                    ->title(__('admin.users.granted', [
                        'plan' => $plan->name(),
                        'name' => $record->name ?: Phone::display($record->phone),
                        'date' => $entitlements->activeUntil($record)?->locale(app()->getLocale())->translatedFormat('j F Y'),
                    ]))
                    ->success()
                    ->send();
            });
    }

    public static function revokePro(): Action
    {
        return Action::make('revokePro')
            ->label(__('admin.users.revoke_pro'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (User $record) => app(EntitlementService::class)->activeUntil($record) !== null)
            ->requiresConfirmation()
            ->modalDescription(__('admin.users.revoke_confirm'))
            ->action(function (User $record, EntitlementService $entitlements) {
                $entitlements->revoke($record, 'Removed by '.(auth()->user()?->email ?? 'admin'));
                Notification::make()->title(__('admin.users.revoked'))->success()->send();
            });
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label(__('admin.users.suspend'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (User $record) => $record->is_active && self::canModerate($record))
            ->requiresConfirmation()
            ->modalDescription(__('admin.users.suspend_confirm'))
            ->action(function (User $record) {
                $record->update(['is_active' => false]);
                // End their open sessions right away (the API also rejects suspended accounts).
                DB::table(config('session.table', 'sessions'))->where('user_id', $record->id)->delete();
                Notification::make()->title(__('admin.users.suspended'))->success()->send();
            });
    }

    public static function reactivate(): Action
    {
        return Action::make('reactivate')
            ->label(__('admin.users.reactivate'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (User $record) => ! $record->is_active && self::canModerate($record))
            ->action(function (User $record) {
                $record->update(['is_active' => true]);
                Notification::make()->title(__('admin.users.reactivated'))->success()->send();
            });
    }

    /** No one can suspend themselves, and only a super-admin can suspend staff. */
    public static function canModerate(User $record): bool
    {
        $me = auth()->user();

        return $me && $me->id !== $record->id && (! $record->isAdmin() || $me->isSuperAdmin());
    }
}
