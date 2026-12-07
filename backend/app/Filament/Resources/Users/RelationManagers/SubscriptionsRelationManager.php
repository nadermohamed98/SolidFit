<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Support\Labels;
use App\Models\Subscription;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.users.relations.subscriptions');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('ends_at', 'desc')
            ->columns([
                TextColumn::make('plan.name_'.app()->getLocale())->label(__('admin.f.plan'))->badge(),
                TextColumn::make('status')->label(__('admin.f.status'))->badge()
                    ->formatStateUsing(fn ($state) => Labels::value('subscription_status', $state))
                    ->color(fn ($state) => $state === Subscription::STATUS_ACTIVE ? 'success' : 'gray'),
                TextColumn::make('starts_at')->label(__('admin.f.starts_at'))->date(),
                TextColumn::make('ends_at')->label(__('admin.f.ends_at'))->date(),
                TextColumn::make('source')->label(__('admin.f.source'))->formatStateUsing(fn ($state) => Labels::value('source', $state)),
                TextColumn::make('grantedBy.name')->label(__('admin.f.granted_by'))->placeholder(__('admin.common.none')),
                TextColumn::make('notes')->label(__('admin.f.notes'))->limit(40)->placeholder(__('admin.common.none')),
            ]);
    }
}
