<?php

namespace App\Services\MealPlan;

use App\Models\Food;
use App\Models\MealPlan;
use App\Services\Ai\AiException;
use App\Services\Ai\AiService;
use App\Services\Nutrition\NutritionTargets;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs one meal-plan generation: prompt the global AI model, validate and correct the answer, retry with
 * feedback when it breaks a rule, then save the plan. Called from GeneratePlanJob.
 */
class PlanGenerator
{
    public const MAX_ATTEMPTS = 3;

    public function __construct(
        private AiService $ai,
        private PlanPrompt $prompt,
        private PlanAssembler $assembler,
    ) {}

    public function generate(MealPlan $plan): MealPlan
    {
        $user = $plan->user()->with(['healthScreening', 'foodPreferences'])->firstOrFail();
        $t = $this->targetsFrom($plan->targets);

        $foods = Food::active()->orderBy('id')->get()->keyBy('id');
        $prefs = $user->foodPreferences;
        $idsOf = fn (array $types) => $prefs->whereIn('type', $types)->pluck('food_id')->map(fn ($id) => (int) $id)->values()->all();
        $liked = $idsOf(['like']);
        // Allergies are never allowed; dislikes are excluded too, as promised in onboarding.
        $forbidden = $idsOf(['allergy', 'dislike']);

        $plan->update([
            'status' => MealPlan::STATUS_GENERATING,
            'started_at' => now(),
            'provider' => $this->ai->provider(),
            'model' => $this->ai->model(),
            'inputs' => ['liked' => $liked, 'forbidden' => $forbidden],
        ]);

        $system = $this->prompt->system($foods->values());
        $feedback = [];
        $overBudget = null; // a nutritionally valid plan that only misses the budget, kept as a last resort

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $plan->update(['attempts' => $attempt]);
            try {
                $raw = $this->ai->structured('meal_plan', $user, $system, $this->prompt->user($user, $t, $liked, $forbidden, $feedback), $this->prompt->schema());
                $result = $this->assembler->assemble($raw, $foods, $t, $forbidden);

                return $this->save($plan, $result);
            } catch (PlanValidationException $e) {
                // Keep the feedback short so retries stay cheap.
                $feedback = array_slice($e->problems, 0, 12);
                if ($e->result && (! $overBudget || $e->result['weekly_cost'] < $overBudget['weekly_cost'])) {
                    $overBudget = $e->result;
                }
                Log::info('Meal plan attempt rejected', ['plan' => $plan->id, 'attempt' => $attempt, 'problems' => $feedback]);
            } catch (AiException $e) {
                Log::warning('Meal plan AI call failed', ['plan' => $plan->id, 'attempt' => $attempt, 'error' => $e->getMessage()]);

                return $this->fail($plan, 'ai_error');
            }
        }

        // The budget is too tight for any plan the model found: deliver the cheapest valid one with a warning.
        if ($overBudget) {
            return $this->save($plan, $overBudget, 'over_budget');
        }

        return $this->fail($plan, 'validation_failed');
    }

    public function fail(MealPlan $plan, string $reason): MealPlan
    {
        $plan->update(['status' => MealPlan::STATUS_FAILED, 'error' => $reason, 'completed_at' => now()]);

        return $plan;
    }

    public function save(MealPlan $plan, array $result, ?string $warning = null): MealPlan
    {
        try {
            DB::transaction(function () use ($plan, $result, $warning) {
                foreach ($result['days'] as $day) {
                    $planDay = $plan->planDays()->create(['day_index' => $day['day_index']]);
                    foreach ($day['meals'] as $position => $meal) {
                        $mealModel = $planDay->meals()->create([
                            'type' => $meal['type'],
                            'position' => $position,
                            'name_en' => $meal['name_en'],
                            'name_ar' => $meal['name_ar'],
                            'instructions_en' => $meal['instructions_en'] ?: null,
                            'instructions_ar' => $meal['instructions_ar'] ?: null,
                        ]);
                        $mealModel->items()->createMany(array_map(fn (array $i) => [
                            'food_id' => $i['food']->id,
                            'grams' => (int) $i['grams'],
                            'kcal' => $i['kcal'],
                            'protein_g' => $i['protein_g'],
                            'carbs_g' => $i['carbs_g'],
                            'fat_g' => $i['fat_g'],
                            'cost_egp' => $i['cost_egp'],
                        ], $meal['items']));
                    }
                }

                $plan->update([
                    'status' => MealPlan::STATUS_READY,
                    'est_weekly_cost_egp' => $result['weekly_cost'],
                    'error' => $warning,
                    'completed_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            report($e);

            return $this->fail($plan, 'save_failed');
        }

        return $plan;
    }

    private function targetsFrom(array $a): NutritionTargets
    {
        return new NutritionTargets(
            bmr: $a['bmr'], bmrMethod: $a['bmr_method'], tdee: $a['tdee'], calories: $a['calories'],
            proteinG: $a['protein_g'], carbsG: $a['carbs_g'], fatG: $a['fat_g'], fiberG: $a['fiber_g'],
            waterMl: $a['water_ml'], dailyBudgetEgp: (float) $a['daily_budget_egp'], weightKg: (float) $a['weight_kg'],
            goal: $a['goal'], meals: $a['meals'], notes: $a['notes'],
        );
    }
}
