<?php

namespace App\Services\Nutrition;

/** Daily nutrition targets for one user. Calculated deterministically, never by the AI. */
final class NutritionTargets
{
    /**
     * @param  list<array{type: string, share: float, kcal: int, protein_g: int}>  $meals
     * @param  list<string>  $notes  codes of the safety rules that changed the numbers
     */
    public function __construct(
        public readonly int $bmr,
        public readonly string $bmrMethod,
        public readonly int $tdee,
        public readonly int $calories,
        public readonly int $proteinG,
        public readonly int $carbsG,
        public readonly int $fatG,
        public readonly int $fiberG,
        public readonly int $waterMl,
        public readonly float $dailyBudgetEgp,
        public readonly float $weightKg,
        public readonly string $goal,
        public readonly array $meals,
        public readonly array $notes,
    ) {}

    public function toArray(): array
    {
        return [
            'bmr' => $this->bmr,
            'bmr_method' => $this->bmrMethod,
            'tdee' => $this->tdee,
            'calories' => $this->calories,
            'protein_g' => $this->proteinG,
            'carbs_g' => $this->carbsG,
            'fat_g' => $this->fatG,
            'fiber_g' => $this->fiberG,
            'water_ml' => $this->waterMl,
            'daily_budget_egp' => $this->dailyBudgetEgp,
            'weight_kg' => $this->weightKg,
            'goal' => $this->goal,
            'meals' => $this->meals,
            'notes' => $this->notes,
        ];
    }
}
