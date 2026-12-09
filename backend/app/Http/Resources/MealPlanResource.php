<?php

namespace App\Http\Resources;

use App\Models\Meal;
use App\Models\MealItem;
use App\Models\MealPlan;
use App\Models\MealPlanDay;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MealPlan */
class MealPlanResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $ar = app()->getLocale() === 'ar';
        // Costs are a Pro feature: Free users get null and the UI shows a locked placeholder.
        $costs = $request->user() && app(EntitlementService::class)->can($request->user(), 'budget_insights');

        return [
            'id' => $this->id,
            'status' => $this->status,
            // Coach Bundle: a coach's suggestion for a player, hidden from the player until confirmed.
            'by_coach' => $this->isCoachSuggestion(),
            'awaiting_confirmation' => $this->awaitingConfirmation(),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'coach_name' => $this->isCoachSuggestion() ? $this->createdBy?->name : null,
            'error' => $this->error,
            'targets' => $this->targets,
            'costs_locked' => ! $costs,
            'est_weekly_cost_egp' => $costs ? $this->est_weekly_cost_egp : null,
            'model' => $this->model,
            'created_at' => $this->created_at,
            'completed_at' => $this->completed_at,
            // The member's own rating of this plan (Pro feature: plan_feedback).
            'feedback' => $this->whenLoaded('feedback', fn () => ($f = $this->feedback->first()) ? [
                'rating' => $f->rating, 'reasons' => $f->reasons ?? [], 'comment' => $f->comment,
            ] : null),
            'days' => $this->whenLoaded('planDays', fn () => $this->planDays->map(function (MealPlanDay $day) use ($ar, $costs) {
                $meals = $day->meals->map(function (Meal $meal) use ($ar, $costs) {
                    $items = $meal->items->map(fn (MealItem $i) => [
                        'id' => $i->id,
                        'food_id' => $i->food_id,
                        'name' => $i->food?->name($ar ? 'ar' : 'en'),
                        'category' => $i->food?->category,
                        'unit' => $i->food?->unit,
                        'grams' => $i->grams,
                        'kcal' => $i->kcal,
                        'protein_g' => $i->protein_g,
                        'carbs_g' => $i->carbs_g,
                        'fat_g' => $i->fat_g,
                        'cost_egp' => $costs ? $i->cost_egp : null,
                    ]);

                    return [
                        'id' => $meal->id,
                        'type' => $meal->type,
                        'name' => $ar ? $meal->name_ar : $meal->name_en,
                        'instructions' => $ar ? $meal->instructions_ar : $meal->instructions_en,
                        'items' => $items,
                        'totals' => $this->sum($items, $costs),
                        'swapped' => $meal->swapped_at !== null,
                        'feedback' => $meal->relationLoaded('feedback') && ($f = $meal->feedback->first())
                            ? ['rating' => $f->rating, 'reasons' => $f->reasons ?? [], 'comment' => $f->comment]
                            : null,
                    ];
                });

                return [
                    'day_index' => $day->day_index,
                    'meals' => $meals,
                    'totals' => $this->sum($meals->flatMap(fn ($m) => $m['items']), $costs),
                ];
            })),
        ];
    }

    private function sum($items, bool $costs): array
    {
        return [
            'kcal' => (int) round($items->sum('kcal')),
            'protein_g' => (int) round($items->sum('protein_g')),
            'carbs_g' => (int) round($items->sum('carbs_g')),
            'fat_g' => (int) round($items->sum('fat_g')),
            'cost_egp' => $costs ? round($items->sum('cost_egp'), 2) : null,
        ];
    }
}
