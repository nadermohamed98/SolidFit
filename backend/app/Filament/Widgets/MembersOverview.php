<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PaymentRequests\PaymentRequestResource;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MembersOverview extends StatsOverviewWidget
{
    protected function getColumns(): int|array|null
    {
        return 4;
    }

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $members = User::where('role', User::ROLE_USER);
        $total = (clone $members)->count();
        $newThisWeek = (clone $members)->where('created_at', '>=', now()->subWeek())->count();
        $onboarded = (clone $members)->whereHas('profile', fn ($q) => $q->whereNotNull('onboarding_completed_at'))->count();

        $pro = Subscription::current()->whereHas('plan', fn ($q) => $q->where('key', '!=', Plan::FREE));
        $proMembers = (clone $pro)->distinct('user_id')->count('user_id');
        // Ending soon = no later subscription continues it.
        $expiring = (clone $pro)
            ->where('ends_at', '<=', now()->addDays(7))
            ->whereNotExists(fn ($q) => $q->selectRaw(1)->from('subscriptions as next')
                ->whereColumn('next.user_id', 'subscriptions.user_id')
                ->where('next.status', Subscription::STATUS_ACTIVE)
                ->whereColumn('next.ends_at', '>', 'subscriptions.ends_at'))
            ->count();

        return [
            Stat::make(__('admin.stats.members'), number_format($total))
                ->description(__('admin.stats.new_this_week', ['count' => $newThisWeek]))
                ->icon('heroicon-o-users')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('primary'),
            Stat::make(__('admin.stats.onboarded'), number_format($onboarded))
                ->icon('heroicon-o-clipboard-document-check')
                ->description(__('admin.stats.onboarded_rate', ['percent' => $total ? round($onboarded / $total * 100) : 0])),
            Stat::make(__('admin.stats.pro'), number_format($proMembers))
                ->icon('heroicon-o-star')
                ->description($expiring ? __('admin.stats.expiring', ['count' => $expiring]) : __('admin.stats.no_expiring'))
                ->color($expiring ? 'warning' : 'success'),
            Stat::make(__('admin.stats.payments'), number_format($waiting = PaymentRequest::pending()->count()))
                ->icon('heroicon-o-banknotes')
                ->description($waiting ? __('admin.stats.payments_waiting') : __('admin.stats.payments_none'))
                ->color($waiting ? 'warning' : 'success')
                ->url(PaymentRequestResource::getUrl('index')),
        ];
    }
}
