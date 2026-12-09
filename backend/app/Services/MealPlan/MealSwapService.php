<?php

namespace App\Services\MealPlan;

use App\Models\Food;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\MealPlan;
use App\Models\User;
use App\Services\Ai\AiException;
use App\Services\Ai\AiService;
use App\Services\Billing\EntitlementService;
use App\Services\Feedback\FeedbackSummary;
use App\Services\Team\TeamContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Replaces one meal of a ready plan with an AI suggestion that keeps about the same calories, protein and cost.
 * The suggestion is checked like a plan: catalog foods only, no forbidden foods, portions balanced by code.
 */
class MealSwapService
{
    public const ATTEMPTS = 3;

    public const KCAL_TOLERANCE = 0.10;

    public const MIN_PROTEIN = 0.90;

    public const MAX_COST = 1.20;

    public function __construct(
        private AiService $ai,
        private PlanPrompt $prompt,
        private PlanAssembler $assembler,
        private EntitlementService $entitlements,
        private FeedbackSummary $feedback,
    ) {}

    public function swap(User $user, MealPlan $plan, Meal $meal, string $hint = 'any'): Meal
    {
        // A coach swapping a player's meal uses the coach's plan.
        $this->entitlements->check(app(TeamContext::class)->billTo() ?? $user, 'meal_swap');

        $meal->load('items.food');
        $kcal = (int) round($meal->items->sum('kcal'));
        $protein = (int) round($meal->items->sum('protein_g'));
        $cost = (float) $meal->items->sum('cost_egp');
        $currentIds = $meal->items->pluck('food_id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        $foods = Food::active()->orderBy('id')->get()->keyBy('id');
        $inputs = $plan->inputs ?? [];
        $liked = $inputs['liked'] ?? [];
        $forbidden = $inputs['forbidden'] ?? [];
        $system = $this->prompt->system($foods->values());
        $problems = [];

        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            $request = $this->prompt->swap(
                $meal->type, $kcal, $protein, $cost,
                $meal->items->map(fn (MealItem $i) => $i->food?->name_en)->filter()->values()->all(),
                $hint, $liked, $forbidden, $this->feedback->forPrompt($user), $problems,
            );

            try {
                // Only the first call counts toward the daily swap allowance.
                $raw = $this->ai->structured($attempt === 1 ? 'meal_swap' : 'meal_swap_retry', $user, $system, $request, $this->prompt->mealSchema());
                $new = $this->assembler->assembleMeal($raw, $foods, $meal->type, $kcal, $protein, $forbidden);
            } catch (PlanValidationException $e) {
                $problems = array_slice($e->problems, 0, 8);

                continue;
            } catch (AiException) {
                break;
            }

            $problems = $this->check($new, $kcal, $protein, $cost, $currentIds, $hint);
            if ($problems === []) {
                return $this->replace($plan, $meal, $new);
            }
        }

        throw ValidationException::withMessages(['meal' => __('plan.swap_failed')]);
    }

    /** @return list<string> */
    private function check(array $new, int $kcal, int $protein, float $cost, array $currentIds, string $hint): array
    {
        $t = $new['totals'];
        $problems = [];
        if ($kcal > 0 && abs($t['kcal'] - $kcal) > $kcal * self::KCAL_TOLERANCE) {
            $problems[] = "The meal has {$t['kcal']} kcal but needs about {$kcal}.";
        }
        if ($protein > 0 && $t['protein_g'] < $protein * self::MIN_PROTEIN) {
            $problems[] = "The meal has {$t['protein_g']} g protein but needs at least ".(int) round($protein * self::MIN_PROTEIN).' g.';
        }
        $maxCost = $hint === 'cheaper' ? $cost : $cost * self::MAX_COST;
        if ($cost > 0 && $t['cost_egp'] > $maxCost + 0.5) {
            $problems[] = 'The meal costs '.round($t['cost_egp']).' EGP; keep it under '.round($maxCost).' EGP.';
        }
        $ids = collect($new['items'])->map(fn ($i) => $i['food']->id)->sort()->values()->all();
        if ($ids === $currentIds) {
            $problems[] = 'Use different foods than the current meal.';
        }

        return $problems;
    }

    private function replace(MealPlan $plan, Meal $meal, array $new): Meal
    {
        DB::transaction(function () use ($plan, $meal, $new) {
            $meal->items()->delete();
            $meal->items()->createMany(array_map(fn (array $i) => [
                'food_id' => $i['food']->id,
                'grams' => (int) $i['grams'],
                'kcal' => $i['kcal'],
                'protein_g' => $i['protein_g'],
                'carbs_g' => $i['carbs_g'],
                'fat_g' => $i['fat_g'],
                'cost_egp' => $i['cost_egp'],
            ], $new['items']));
            $meal->update([
                'name_en' => $new['name_en'],
                'name_ar' => $new['name_ar'],
                'instructions_en' => $new['instructions_en'] ?: null,
                'instructions_ar' => $new['instructions_ar'] ?: null,
                'swapped_at' => now(),
            ]);
            // Old ratings were about the previous meal.
            $meal->feedback()->delete();

            $weekly = MealItem::whereIn('meal_id', Meal::whereIn('meal_plan_day_id', $plan->planDays()->select('id'))->select('id'))->sum('cost_egp');
            $plan->update(['est_weekly_cost_egp' => round((float) $weekly, 2)]);
        });
        $this->entitlements->forget($plan->user);

        return $meal->fresh('items.food');
    }
}
