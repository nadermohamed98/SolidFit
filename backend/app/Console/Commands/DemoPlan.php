<?php

namespace App\Console\Commands;

use App\Models\Food;
use App\Models\MealPlan;
use App\Models\User;
use App\Services\MealPlan\PlanAssembler;
use App\Services\MealPlan\PlanGenerator;
use App\Services\MealPlan\PlanValidationException;
use App\Services\Nutrition\NutritionCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Local development only: builds a 7-day plan from the food catalog without calling the AI,
 * so the plan screens can be tried before an API key is set. Uses the same checks and
 * portion balancing as real plans.
 */
class DemoPlan extends Command
{
    protected $signature = 'solidfit:demo-plan {phone : The member\'s mobile number, e.g. 01012345678}';

    protected $description = 'Build a demo meal plan for a member without the AI (local development only)';

    private const ROLES = [
        'main' => ['protein', 'dairy'],
        'energy' => ['carbs', 'fruits'],
        'side' => ['vegetables', 'fruits', 'healthyFats'],
    ];

    public function handle(NutritionCalculator $calculator, PlanAssembler $assembler, PlanGenerator $generator): int
    {
        if (app()->isProduction()) {
            $this->error('Not available in production.');

            return self::FAILURE;
        }

        $phone = preg_replace('/\D/', '', $this->argument('phone'));
        $user = User::where('phone', '+2'.ltrim($phone, '2'))->orWhere('phone', '+'.$phone)->first();
        if (! $user?->isOnboarded()) {
            $this->error('No onboarded member with that number.');

            return self::FAILURE;
        }

        $targets = $calculator->forUser($user);
        $foods = Food::active()->orderBy('id')->get()->keyBy('id');
        $forbidden = $user->foodPreferences()->whereIn('type', ['allergy', 'dislike'])->pluck('food_id')->map(fn ($id) => (int) $id)->all();
        $liked = $user->foodPreferences()->where('type', 'like')->pluck('food_id')->map(fn ($id) => (int) $id)->all();
        $allowed = $foods->reject(fn (Food $f) => in_array($f->id, $forbidden, true));

        // Try food combinations one at a time (a whole week of the same day) and keep the ones that pass.
        $good = [];
        for ($k = 0; $k < 24 && count($good) < 7; $k++) {
            try {
                $assembler->assemble($this->rawPlan($targets->meals, $allowed, $liked, array_fill(0, 7, $k)), $foods, $targets, $forbidden);
                $good[] = $k;
            } catch (PlanValidationException $e) {
                if ($this->output->isVerbose()) {
                    $this->warn("Combination {$k}: ".($e->problems[0] ?? ''));
                }
                if ($e->result) {
                    $good[] = $k; // only the budget is missed
                }
            }
        }

        $result = null;
        $warning = null;
        if ($good) {
            $week = array_map(fn ($day) => $good[$day % count($good)], range(0, 6));
            try {
                $result = $assembler->assemble($this->rawPlan($targets->meals, $allowed, $liked, $week), $foods, $targets, $forbidden);
            } catch (PlanValidationException $e) {
                [$result, $warning] = [$e->result, $e->result ? 'over_budget' : null];
            }
        }

        if (! $result) {
            $this->error('Could not build a plan that passes the checks from this catalog.');

            return self::FAILURE;
        }

        $plan = $user->mealPlans()->create([
            'status' => MealPlan::STATUS_GENERATING,
            'targets' => $targets->toArray(),
            'days' => 7,
            'provider' => 'demo',
            'model' => 'demo (no AI)',
            'attempts' => 1,
            'started_at' => now(),
        ]);
        $generator->save($plan, $result, $warning);

        $this->info("Demo plan #{$plan->id} saved for {$user->phone}".($warning ? " (warning: {$warning})" : '').'.');

        return self::SUCCESS;
    }

    /** A plan in the same shape the AI returns: one main, one energy and one side food per meal. */
    /** @param  list<int>  $combos  one food combination number per day */
    private function rawPlan(array $meals, Collection $foods, array $liked, array $combos): array
    {
        $days = [];
        foreach ($combos as $day => $combo) {
            $dayMeals = [];
            foreach ($meals as $position => $meal) {
                $pick = fn (string $role) => $this->pick($foods, self::ROLES[$role], $meal['type'], $liked, $combo + $position);
                $items = collect([$pick('main'), $pick('energy'), $pick('side')])->filter()->unique('id')->values();

                $dayMeals[] = [
                    'type' => $meal['type'],
                    'name_en' => $items->take(2)->map->name_en->join(' with '),
                    'name_ar' => $items->take(2)->map->name_ar->join(' مع '),
                    'instructions_en' => null,
                    'instructions_ar' => null,
                    'items' => $items->map(fn (Food $f) => ['food_id' => $f->id, 'grams' => 100])->all(),
                ];
            }
            $days[] = ['day_index' => $day, 'meals' => $dayMeals];
        }

        return ['days' => $days];
    }

    private function pick(Collection $foods, array $categories, string $mealType, array $liked, int $index): ?Food
    {
        $candidates = $foods->filter(fn (Food $f) => in_array($f->category, $categories, true) && in_array($mealType, $f->meal_types ?? [], true));
        if ($candidates->isEmpty()) {
            $candidates = $foods->filter(fn (Food $f) => in_array($f->category, $categories, true));
        }
        // Liked foods first, then the cheapest, so demo plans look like the member's own.
        $sorted = $candidates->sortBy(fn (Food $f) => [in_array($f->id, $liked, true) ? 0 : 1, $f->price_per_kg_egp ?? 0])->values();

        return $sorted->isEmpty() ? null : $sorted[$index % min($sorted->count(), 6)];
    }
}
