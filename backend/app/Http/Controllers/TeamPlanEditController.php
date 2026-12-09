<?php

namespace App\Http\Controllers;

use App\Http\Resources\MealPlanResource;
use App\Http\Resources\WorkoutPlanResource;
use App\Models\Exercise;
use App\Models\Food;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\MealPlan;
use App\Models\WorkoutExercise;
use App\Models\WorkoutPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Coach Bundle: the coach adjusts the AI's suggestion before confirming it (team.player routes only).
 * Every change recalculates the item from the food catalog and the plan's weekly cost.
 */
class TeamPlanEditController extends Controller
{
    public function updateItem(Request $request, int $id, int $itemId): MealPlanResource
    {
        $plan = $this->mealPlan($request, $id);
        $item = $this->item($plan, $itemId);
        $data = $request->validate([
            'food_id' => ['sometimes', 'integer', 'exists:foods,id'],
            'grams' => ['sometimes', 'integer', 'between:5,1500'],
        ]);
        $food = isset($data['food_id']) ? Food::active()->findOrFail($data['food_id']) : $item->food;

        $this->saved($plan, fn () => $item->update($this->values($food, $data['grams'] ?? $item->grams)));

        return $this->mealResource($plan);
    }

    public function storeItem(Request $request, int $id, int $mealId): MealPlanResource
    {
        $plan = $this->mealPlan($request, $id);
        $meal = $this->meal($plan, $mealId);
        $data = $request->validate([
            'food_id' => ['required', 'integer', 'exists:foods,id'],
            'grams' => ['required', 'integer', 'between:5,1500'],
        ]);
        $food = Food::active()->findOrFail($data['food_id']);

        $this->saved($plan, fn () => $meal->items()->create($this->values($food, $data['grams'])));

        return $this->mealResource($plan);
    }

    public function destroyItem(Request $request, int $id, int $itemId): MealPlanResource
    {
        $plan = $this->mealPlan($request, $id);
        $item = $this->item($plan, $itemId);
        abort_if(MealItem::where('meal_id', $item->meal_id)->count() <= 1, 422, __('team.last_item'));

        $this->saved($plan, fn () => $item->delete());

        return $this->mealResource($plan);
    }

    /** Rename a meal after changing what's in it. */
    public function updateMeal(Request $request, int $id, int $mealId): MealPlanResource
    {
        $plan = $this->mealPlan($request, $id);
        $meal = $this->meal($plan, $mealId);
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:120']]);
        $meal->update(['name_en' => $data['name'], 'name_ar' => $data['name']]);

        return $this->mealResource($plan);
    }

    public function updateExercise(Request $request, int $id, int $exerciseId): WorkoutPlanResource
    {
        $plan = $this->workout($request, $id);
        $row = $this->exercise($plan, $exerciseId);
        $data = $request->validate([
            'exercise_id' => ['sometimes', 'integer', 'exists:exercises,id'],
            'sets' => ['sometimes', 'integer', 'between:1,10'],
            'reps_min' => ['sometimes', 'integer', 'between:0,50'],
            'reps_max' => ['sometimes', 'integer', 'between:0,50', 'gte:reps_min'],
            'seconds' => ['sometimes', 'integer', 'between:0,600'],
            'rest_seconds' => ['sometimes', 'integer', 'between:0,600'],
        ]);
        if (isset($data['exercise_id'])) {
            // Only exercises that suit where the player trains.
            Exercise::whereKey($data['exercise_id'])->where('is_active', true)->firstOrFail();
        }
        $row->update($data);

        return $this->workoutResource($plan);
    }

    public function destroyExercise(Request $request, int $id, int $exerciseId): WorkoutPlanResource
    {
        $plan = $this->workout($request, $id);
        $row = $this->exercise($plan, $exerciseId);
        abort_if(WorkoutExercise::where('workout_day_id', $row->workout_day_id)->count() <= 1, 422, __('team.last_exercise'));
        $row->delete();

        return $this->workoutResource($plan);
    }

    private function mealPlan(Request $request, int $id): MealPlan
    {
        return $this->subject($request)->mealPlans()->where('status', MealPlan::STATUS_READY)->findOrFail($id);
    }

    private function meal(MealPlan $plan, int $mealId): Meal
    {
        return Meal::whereKey($mealId)->whereIn('meal_plan_day_id', $plan->planDays()->select('id'))->firstOrFail();
    }

    private function item(MealPlan $plan, int $itemId): MealItem
    {
        return MealItem::whereKey($itemId)
            ->whereIn('meal_id', Meal::whereIn('meal_plan_day_id', $plan->planDays()->select('id'))->select('id'))
            ->with('food')
            ->firstOrFail();
    }

    private function workout(Request $request, int $id): WorkoutPlan
    {
        return $this->subject($request)->workoutPlans()->where('status', WorkoutPlan::STATUS_READY)->findOrFail($id);
    }

    private function exercise(WorkoutPlan $plan, int $rowId): WorkoutExercise
    {
        return WorkoutExercise::whereKey($rowId)->whereIn('workout_day_id', $plan->workoutDays()->select('id'))->firstOrFail();
    }

    /** An item's nutrition and cost from the catalog (same maths as PlanAssembler). */
    private function values(Food $food, int $grams): array
    {
        return [
            'food_id' => $food->id,
            'grams' => $grams,
            'kcal' => round($food->kcal * $grams / 100, 1),
            'protein_g' => round($food->protein_g * $grams / 100, 1),
            'carbs_g' => round($food->carbs_g * $grams / 100, 1),
            'fat_g' => round($food->fat_g * $grams / 100, 1),
            'cost_egp' => round(($food->price_per_kg_egp ?? 0) * $grams / 1000, 2),
        ];
    }

    /** Apply a change and refresh the plan's weekly cost in one transaction. */
    private function saved(MealPlan $plan, callable $change): void
    {
        DB::transaction(function () use ($plan, $change) {
            $change();
            $weekly = MealItem::whereIn('meal_id', Meal::whereIn('meal_plan_day_id', $plan->planDays()->select('id'))->select('id'))->sum('cost_egp');
            $plan->update(['est_weekly_cost_egp' => round((float) $weekly, 2)]);
        });
    }

    private function mealResource(MealPlan $plan): MealPlanResource
    {
        return new MealPlanResource($plan->fresh()->load(['planDays.meals.items.food']));
    }

    private function workoutResource(WorkoutPlan $plan): WorkoutPlanResource
    {
        return new WorkoutPlanResource($plan->fresh()->load('workoutDays.exercises.exercise'));
    }
}
