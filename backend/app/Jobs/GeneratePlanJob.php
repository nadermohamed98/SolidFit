<?php

namespace App\Jobs;

use App\Models\MealPlan;
use App\Services\MealPlan\PlanGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GeneratePlanJob implements ShouldQueue
{
    use Queueable;

    /** Retries happen inside PlanGenerator (with feedback to the model), not by re-running the job. */
    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public int $mealPlanId) {}

    public function handle(PlanGenerator $generator): void
    {
        $plan = MealPlan::find($this->mealPlanId);
        if ($plan && $plan->isActive()) {
            $generator->generate($plan);
        }
    }

    public function failed(?Throwable $e): void
    {
        $plan = MealPlan::find($this->mealPlanId);
        if ($plan && $plan->isActive()) {
            app(PlanGenerator::class)->fail($plan, 'job_failed');
        }
    }
}
