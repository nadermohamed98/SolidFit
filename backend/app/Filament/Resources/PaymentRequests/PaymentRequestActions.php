<?php

namespace App\Filament\Resources\PaymentRequests;

use App\Models\PaymentRequest;
use App\Services\Billing\PaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Approve / reject, shared by the table rows and the view page. */
class PaymentRequestActions
{
    public static function all(): array
    {
        return [self::approve(), self::reject()];
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label(__('admin.payments.approve'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (PaymentRequest $record) => $record->isPending())
            ->requiresConfirmation()
            ->modalDescription(fn (PaymentRequest $record) => __('admin.payments.approve_confirm', [
                'plan' => $record->plan?->name(), 'days' => $record->days, 'amount' => (float) $record->amount_egp,
            ]))
            ->schema([Textarea::make('note')->label(__('admin.payments.f.note'))->rows(2)->maxLength(300)])
            ->action(function (PaymentRequest $record, array $data) {
                app(PaymentService::class)->approve($record, auth()->user(), $data['note'] ?? null);
                Notification::make()->title(__('admin.payments.approved'))->success()->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label(__('admin.payments.reject'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (PaymentRequest $record) => $record->isPending())
            ->schema([
                Textarea::make('reason')->label(__('admin.payments.f.reason'))->helperText(__('admin.payments.reason_help'))
                    ->required()->rows(3)->maxLength(500),
            ])
            ->action(function (PaymentRequest $record, array $data) {
                app(PaymentService::class)->reject($record, auth()->user(), $data['reason']);
                Notification::make()->title(__('admin.payments.rejected'))->success()->send();
            });
    }
}
