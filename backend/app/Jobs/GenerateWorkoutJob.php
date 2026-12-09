<?php

namespace App\Jobs;

use App\Models\WorkoutPlan;
use App\Services\Team\TeamContext;
use App\Services\Workout\WorkoutGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateWorkoutJob implements ShouldQueue
{
    use Queueable;

    /** Retries happen inside WorkoutGenerator (with feedback to the model). */
    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $workoutPlanId) {}

    public function handle(WorkoutGenerator $generator): void
    {
        $plan = WorkoutPlan::find($this->workoutPlanId);
        if ($plan && $plan->isActive()) {
            // A coach's suggestion for a player: AI cost goes to the coach.
            if ($plan->isCoachSuggestion() && $plan->createdBy) {
                app(TeamContext::class)->actFor($plan->createdBy, $plan->user);
            }
            $generator->generate($plan);
        }
    }

    public function failed(?Throwable $e): void
    {
        $plan = WorkoutPlan::find($this->workoutPlanId);
        if ($plan && $plan->isActive()) {
            app(WorkoutGenerator::class)->fail($plan, 'job_failed');
        }
    }
}
