<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\MealFeedback;
use App\Models\MealPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pro members rate their plan (1–5 stars) and each meal (thumbs up / down). Gated by `entitled:plan_feedback`. */
class FeedbackController extends Controller
{
    public function plan(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $plan = $this->findPlan($request, $id);

        $f = MealFeedback::updateOrCreate(
            ['user_id' => $request->user()->id, 'meal_plan_id' => $plan->id, 'meal_id' => null],
            ['rating' => $data['rating'], 'reasons' => null, 'comment' => $data['comment'] ?? null],
        );

        return response()->json($this->present($f));
    }

    public function meal(Request $request, int $id, int $mealId): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', Rule::in([1, -1, 0])], // 0 = remove my rating
            'reasons' => ['nullable', 'array', 'max:6'],
            'reasons.*' => ['string', Rule::in([...MealFeedback::MEAL_REASONS_UP, ...MealFeedback::MEAL_REASONS_DOWN])],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $plan = $this->findPlan($request, $id);
        $meal = Meal::whereKey($mealId)->whereIn('meal_plan_day_id', $plan->planDays()->select('id'))->with('items.food')->firstOrFail();
        $keys = ['user_id' => $request->user()->id, 'meal_plan_id' => $plan->id, 'meal_id' => $meal->id];

        if ((int) $data['rating'] === 0) {
            MealFeedback::where($keys)->delete();

            return response()->json(null);
        }

        // Only reasons that match the thumb direction are kept.
        $allowed = $data['rating'] > 0 ? MealFeedback::MEAL_REASONS_UP : MealFeedback::MEAL_REASONS_DOWN;
        $f = MealFeedback::updateOrCreate($keys, [
            'rating' => (int) $data['rating'],
            'reasons' => array_values(array_intersect(array_unique($data['reasons'] ?? []), $allowed)) ?: null,
            'comment' => $data['comment'] ?? null,
            'meal_name' => mb_substr($meal->name_en, 0, 120),
            'foods' => mb_substr($meal->items->map(fn ($i) => $i->food?->name_en)->filter()->implode(', '), 0, 255),
        ]);

        return response()->json($this->present($f));
    }

    private function findPlan(Request $request, int $id): MealPlan
    {
        return $request->user()->mealPlans()->where('status', MealPlan::STATUS_READY)->findOrFail($id);
    }

    private function present(MealFeedback $f): array
    {
        return ['rating' => $f->rating, 'reasons' => $f->reasons ?? [], 'comment' => $f->comment];
    }
}
