<?php

namespace App\Http\Resources;

use App\Models\WorkoutDay;
use App\Models\WorkoutExercise;
use App\Models\WorkoutPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WorkoutPlan */
class WorkoutPlanResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $ar = app()->getLocale() === 'ar';

        return [
            'id' => $this->id,
            'status' => $this->status,
            // Coach Bundle: a coach's suggestion for a player, hidden from the player until confirmed.
            'by_coach' => $this->isCoachSuggestion(),
            'awaiting_confirmation' => $this->awaitingConfirmation(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'coach_name' => $this->isCoachSuggestion() ? $this->createdBy?->name : null,
            'error' => $this->error,
            'days_per_week' => $this->days_per_week,
            'location' => $this->location,
            'goal' => $this->goal,
            'created_at' => $this->created_at,
            'completed_at' => $this->completed_at,
            'days' => $this->whenLoaded('workoutDays', fn () => $this->workoutDays->map(fn (WorkoutDay $d) => [
                'day_index' => $d->day_index,
                'name' => $ar ? $d->name_ar : $d->name_en,
                'tip' => ($ar ? $d->tip_ar : $d->tip_en) ?: null,
                'exercises' => $d->exercises->map(fn (WorkoutExercise $x) => [
                    'id' => $x->id,
                    'exercise_id' => $x->exercise_id,
                    'name' => $x->exercise?->name($ar ? 'ar' : 'en'),
                    'muscle' => $x->exercise?->muscle,
                    'equipment' => $x->exercise?->equipment,
                    'pattern' => $x->exercise?->pattern,
                    'how' => $ar ? $x->exercise?->how_ar : $x->exercise?->how_en,
                    'sets' => $x->sets,
                    'reps_min' => $x->reps_min,
                    'reps_max' => $x->reps_max,
                    'seconds' => $x->seconds,
                    'rest_seconds' => $x->rest_seconds,
                ]),
            ])),
        ];
    }
}
