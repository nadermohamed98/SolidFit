<?php

namespace App\Services\MealPlan;

use App\Models\Food;
use App\Services\Nutrition\NutritionTargets;
use Illuminate\Support\Collection;

/**
 * Checks the AI's raw plan against the rules, recomputes every number from the food database
 * (the AI's arithmetic is never trusted) and fine-tunes portions so each day hits its targets.
 */
class PlanAssembler
{
    public const KCAL_TOLERANCE = 0.05;

    public const PROTEIN_TOLERANCE = 0.10;

    public const BUDGET_TOLERANCE = 1.10;

    /**
     * @param  array<string, mixed>  $raw  the model's JSON
     * @param  Collection<int, Food>  $foods  keyed by id
     * @param  list<int>  $forbidden
     * @return array{days: list<array{day_index: int, meals: list<array>, totals: array}>, weekly_cost: float}
     *
     * @throws PlanValidationException
     */
    public function assemble(array $raw, Collection $foods, NutritionTargets $t, array $forbidden): array
    {
        $problems = [];
        $forbiddenSet = array_flip($forbidden);
        $rawDays = array_values(is_array($raw['days'] ?? null) ? $raw['days'] : []);
        $mealTargets = array_values($t->meals);

        if (count($rawDays) !== PlanPrompt::DAYS) {
            $problems[] = 'The plan must have exactly '.PlanPrompt::DAYS.' days, it had '.count($rawDays).'.';
        }

        $days = [];
        foreach (array_slice($rawDays, 0, PlanPrompt::DAYS) as $d => $rawDay) {
            $rawMeals = array_values($rawDay['meals'] ?? []);
            if (count($rawMeals) !== count($mealTargets)) {
                $problems[] = "Day {$d} must have exactly ".count($mealTargets).' meals, it had '.count($rawMeals).'.';

                continue;
            }

            $meals = [];
            foreach ($rawMeals as $m => $rawMeal) {
                $items = [];
                foreach ($rawMeal['items'] ?? [] as $rawItem) {
                    $id = (int) ($rawItem['food_id'] ?? 0);
                    $food = $foods->get($id);
                    if (! $food) {
                        $problems[] = "Food id {$id} does not exist in the catalog.";

                        continue;
                    }
                    if (isset($forbiddenSet[$id])) {
                        $problems[] = "Food id {$id} ({$food->name_en}) is forbidden for this user.";

                        continue;
                    }
                    $items[] = ['food' => $food, 'grams' => $this->clampGrams($food, (float) ($rawItem['grams'] ?? 0))];
                }
                if ($items === []) {
                    $problems[] = "Day {$d}, meal ".($m + 1).' has no valid foods.';

                    continue;
                }

                $target = $mealTargets[$m];
                $meals[] = [
                    'type' => $target['type'],
                    'name_en' => mb_substr(trim((string) ($rawMeal['name_en'] ?? '')) ?: ucfirst($target['type']), 0, 120),
                    'name_ar' => mb_substr(trim((string) ($rawMeal['name_ar'] ?? '')) ?: ucfirst($target['type']), 0, 120),
                    'instructions_en' => mb_substr(trim((string) ($rawMeal['instructions_en'] ?? '')), 0, 600),
                    'instructions_ar' => mb_substr(trim((string) ($rawMeal['instructions_ar'] ?? '')), 0, 600),
                    'items' => $this->balanceMeal($items, $target['kcal'], $target['protein_g']),
                ];
            }

            $meals = $this->scaleDay($meals, $t->calories);
            $days[] = ['day_index' => $d, 'meals' => $meals, 'totals' => $this->totals($meals)];
        }

        if ($problems) {
            throw new PlanValidationException(array_values(array_unique($problems)));
        }

        foreach ($days as $day) {
            $tot = $day['totals'];
            if (abs($tot['kcal'] - $t->calories) > $t->calories * self::KCAL_TOLERANCE) {
                $problems[] = "Day {$day['day_index']} has {$tot['kcal']} kcal but needs about {$t->calories}; choose foods that fit better.";
            }
            if ($t->proteinG > 0 && abs($tot['protein_g'] - $t->proteinG) > $t->proteinG * self::PROTEIN_TOLERANCE) {
                $problems[] = "Day {$day['day_index']} has {$tot['protein_g']} g protein but needs about {$t->proteinG} g; adjust protein sources.";
            }
        }

        if ($problems) {
            throw new PlanValidationException($problems);
        }

        $result = ['days' => $days, 'weekly_cost' => round(array_sum(array_map(fn ($d) => $d['totals']['cost_egp'], $days)), 2)];
        $weeklyBudget = $t->dailyBudgetEgp * PlanPrompt::DAYS;
        if ($weeklyBudget > 0 && $result['weekly_cost'] > $weeklyBudget * self::BUDGET_TOLERANCE) {
            throw new PlanValidationException(
                ['The week costs '.round($result['weekly_cost']).' EGP but the budget is '.round($weeklyBudget).' EGP; use cheaper foods (low budget tier) more often.'],
                $result,
            );
        }

        return $result;
    }

    /**
     * One replacement meal (meal swap): checks the foods, balances portions to the targets and rounds to 5 g.
     *
     * @param  Collection<int, Food>  $foods  keyed by id
     * @param  list<int>  $forbidden
     *
     * @throws PlanValidationException
     */
    public function assembleMeal(array $raw, Collection $foods, string $type, int $kcalTarget, int $proteinTarget, array $forbidden): array
    {
        $problems = [];
        $forbiddenSet = array_flip($forbidden);
        $items = [];
        foreach ($raw['items'] ?? [] as $rawItem) {
            $id = (int) ($rawItem['food_id'] ?? 0);
            $food = $foods->get($id);
            if (! $food) {
                $problems[] = "Food id {$id} does not exist in the catalog.";
            } elseif (isset($forbiddenSet[$id])) {
                $problems[] = "Food id {$id} ({$food->name_en}) is forbidden for this user.";
            } else {
                $items[] = ['food' => $food, 'grams' => $this->clampGrams($food, (float) ($rawItem['grams'] ?? 0))];
            }
        }
        if ($items === []) {
            $problems[] = 'The meal has no valid foods.';
        }
        if ($problems) {
            throw new PlanValidationException(array_values(array_unique($problems)));
        }

        $balanced = $this->balanceMeal($items, $kcalTarget, $proteinTarget);
        $rounded = $this->compute(array_map(fn ($i) => ['food' => $i['food'], 'grams' => max(5, round($i['grams'] / 5) * 5)], $balanced));

        return [
            'type' => $type,
            'name_en' => mb_substr(trim((string) ($raw['name_en'] ?? '')) ?: ucfirst($type), 0, 120),
            'name_ar' => mb_substr(trim((string) ($raw['name_ar'] ?? '')) ?: ucfirst($type), 0, 120),
            'instructions_en' => mb_substr(trim((string) ($raw['instructions_en'] ?? '')), 0, 600),
            'instructions_ar' => mb_substr(trim((string) ($raw['instructions_ar'] ?? '')), 0, 600),
            'items' => $rounded,
            'totals' => $this->totals([['items' => $rounded]]),
        ];
    }

    /** Per-food portion limits keep the balancing realistic (no 800 g of chicken or 100 g of oil). */
    private function clampGrams(Food $food, float $grams): float
    {
        $max = match (true) {
            $food->kcal >= 500 => 60,          // oils, nuts, seeds, nut butters
            $food->category === 'vegetables' => 500,
            $food->unit === 'ml' => 500,
            default => 400,
        };

        return max(5, min($max, $grams));
    }

    /**
     * Moves the main protein source toward the meal's protein target, then the main energy source toward the
     * calorie target.
     *
     * @param  list<array{food: Food, grams: float}>  $items
     */
    private function balanceMeal(array $items, int $kcalTarget, int $proteinTarget): array
    {
        $proteinIdx = $this->bestBy($items, fn (Food $f) => $this->proteinDensity($f));
        $energyIdx = $this->bestBy($items, fn (Food $f) => $f->carbs_g + $f->fat_g, exclude: $proteinIdx);

        // A few passes, because each correction slightly moves the other number.
        for ($pass = 0; $pass < 3; $pass++) {
            $item = $items[$proteinIdx];
            if ($item['food']->protein_g > 0) {
                $gap = $proteinTarget - $this->sum($items, 'protein_g');
                $items[$proteinIdx]['grams'] = $this->clampGrams($item['food'], $item['grams'] + $gap / ($item['food']->protein_g / 100));
            }

            if ($energyIdx !== null && $items[$energyIdx]['food']->kcal > 0) {
                $item = $items[$energyIdx];
                $gap = $kcalTarget - $this->sum($items, 'kcal');
                $items[$energyIdx]['grams'] = $this->clampGrams($item['food'], $item['grams'] + $gap / ($item['food']->kcal / 100));
            }
        }

        return $this->compute($items);
    }

    /**
     * Final nudge so the day's calories land on target. Only energy foods (carbs, fats) are scaled, so the
     * protein already balanced per meal stays put. Portions are then rounded to 5 g.
     */
    private function scaleDay(array $meals, int $kcalTarget): array
    {
        $isEnergy = fn (Food $f) => $this->proteinDensity($f) < 0.06;
        $all = array_merge(...array_map(fn ($m) => $this->compute($m['items']), $meals));
        $energyKcal = array_sum(array_map(fn ($i) => $isEnergy($i['food']) ? $i['kcal'] : 0, $all));
        $fixedKcal = $this->sum($all, 'kcal') - $energyKcal;
        $factor = $energyKcal > 0 ? max(0.5, min(2.0, ($kcalTarget - $fixedKcal) / $energyKcal)) : 1.0;

        foreach ($meals as &$meal) {
            $meal['items'] = $this->compute(array_map(fn ($i) => [
                'food' => $i['food'],
                'grams' => max(5, round($this->clampGrams($i['food'], $i['grams'] * ($isEnergy($i['food']) ? $factor : 1)) / 5) * 5),
            ], $meal['items']));
        }

        return $meals;
    }

    /** Grams of protein per kcal: high for lean proteins, low for carbs and fats. */
    private function proteinDensity(Food $f): float
    {
        return $f->kcal > 0 ? $f->protein_g / $f->kcal : 0;
    }

    /** Recompute nutrition and cost for each item from the food database. */
    private function compute(array $items): array
    {
        return array_map(function (array $i) {
            /** @var Food $f */
            $f = $i['food'];
            $g = (float) $i['grams'];

            return [
                'food' => $f,
                'grams' => $g,
                'kcal' => round($f->kcal * $g / 100, 1),
                'protein_g' => round($f->protein_g * $g / 100, 1),
                'carbs_g' => round($f->carbs_g * $g / 100, 1),
                'fat_g' => round($f->fat_g * $g / 100, 1),
                'cost_egp' => round(($f->price_per_kg_egp ?? 0) * $g / 1000, 2),
            ];
        }, $items);
    }

    private function totals(array $meals): array
    {
        $items = array_merge(...array_map(fn ($m) => $m['items'], $meals));

        return [
            'kcal' => (int) round($this->sum($items, 'kcal')),
            'protein_g' => (int) round($this->sum($items, 'protein_g')),
            'carbs_g' => (int) round($this->sum($items, 'carbs_g')),
            'fat_g' => (int) round($this->sum($items, 'fat_g')),
            'cost_egp' => round($this->sum($items, 'cost_egp'), 2),
        ];
    }

    private function sum(array $items, string $key): float
    {
        if ($items !== [] && ! isset($items[0][$key])) {
            $items = $this->compute($items);
        }

        return (float) array_sum(array_column($items, $key));
    }

    private function bestBy(array $items, callable $score, ?int $exclude = null): ?int
    {
        $best = null;
        $bestScore = -INF;
        foreach ($items as $i => $item) {
            if ($i === $exclude) {
                continue;
            }
            $s = $score($item['food']);
            if ($s > $bestScore) {
                [$best, $bestScore] = [$i, $s];
            }
        }

        return $best;
    }
}
