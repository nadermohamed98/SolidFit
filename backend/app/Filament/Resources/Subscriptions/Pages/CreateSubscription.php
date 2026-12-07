<?php

namespace App\Filament\Resources\Subscriptions\Pages;

use App\Filament\Resources\Subscriptions\SubscriptionResource;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Goes through the same grant logic as "Grant Pro", so a new period is added after any current one. */
class CreateSubscription extends CreateRecord
{
    protected static string $resource = SubscriptionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(EntitlementService::class)->grant(
            User::findOrFail($data['user_id']),
            Plan::findOrFail($data['plan_id']),
            (int) $data['days'],
            auth()->user(),
            $data['notes'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return SubscriptionResource::getUrl('index');
    }
}
