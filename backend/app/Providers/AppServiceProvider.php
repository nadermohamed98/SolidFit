<?php

namespace App\Providers;

use App\Services\Billing\EntitlementService;
use App\Services\Team\TeamContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request or queued job, so plan lookups are cached but never go stale.
        $this->app->scoped(EntitlementService::class);
        $this->app->scoped(TeamContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
