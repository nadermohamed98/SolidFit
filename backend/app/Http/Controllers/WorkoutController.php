<?php

namespace App\Http\Controllers;

use App\Http\Resources\WorkoutPlanResource;
use App\Jobs\GenerateWorkoutJob;
use App\Models\Profile;
use App\Models\WorkoutPlan;
use App\Services\Billing\EntitlementService;
use App\Services\Workout\WorkoutGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/** Personal workouts (Pro: personal_workouts). Built on the queue; the client polls the latest plan. */
class WorkoutController extends Controller
{
    public function store(Request $request, EntitlementService $entitlements): JsonResponse
    {
        $user = $this->subject($request)->load('profile');
        $coach = $this->actingCoach();
        $data = $request->validate([
            'days_per_week' => ['nullable', 'integer', 'between:2,6'],
            'location' => ['nullable', Rule::in(Profile::TRAINING_LOCATIONS)],
        ]);

        return Cache::lock("workout:create:{$user->id}", 10)->get(function () use ($user, $data, $coach, $entitlements) {
            if ($user->workoutPlans()->active()->exists()) {
                return response()->json(['message' => __('plan.already_generating'), 'code' => 'already_generating'], 409);
            }

            // A coach: player_workouts per player per month. (Members are checked by the route's entitled: middleware.)
            if ($coach) {
                $entitlements->checkForPlayer($coach, 'player_workouts', $user);
                if (! $user->profile) {
                    return response()->json(['message' => __('team.missing_data'), 'code' => 'missing_data'], 422);
                }
            }

            $plan = $user->workoutPlans()->create([
                'created_by_id' => ($coach ?? $user)->id,
                'status' => WorkoutPlan::STATUS_QUEUED,
                'days_per_week' => $data['days_per_week'] ?? WorkoutGenerator::daysFor($user->profile),
                'location' => $data['location'] ?? $user->profile?->training_location ?? 'home',
                'goal' => $user->profile?->goal ?? 'maintain',
            ]);
            GenerateWorkoutJob::dispatch($plan->id);

            return (new WorkoutPlanResource($plan))->response()->setStatusCode(202);
        }) ?? response()->json(['message' => __('plan.already_generating'), 'code' => 'already_generating'], 409);
    }

    public function latest(Request $request): JsonResponse
    {
        $query = $this->subject($request)->workoutPlans();
        $plan = ($this->actingCoach() ? $query : $query->visibleToOwner())->latest('id')->first();
        if ($plan?->status === WorkoutPlan::STATUS_READY) {
            $plan->load('workoutDays.exercises.exercise');
        }

        return $plan ? (new WorkoutPlanResource($plan))->response() : response()->json(null);
    }
}
