<?php

namespace Tests\Unit;

use App\Models\HealthScreening;
use App\Models\InbodyScan;
use App\Models\Profile;
use App\Services\Nutrition\NutritionCalculator;
use Tests\TestCase;

class NutritionCalculatorTest extends TestCase
{
    private function profile(array $overrides = []): Profile
    {
        return new Profile(array_merge([
            'sex' => 'male',
            'birthdate' => now()->subYears(30)->subDays(10)->toDateString(),
            'height_cm' => 180,
            'activity_level' => 'sedentary',
            'goal' => 'maintain',
            'training_days_per_week' => 0,
            'meals_per_day' => 4,
            'monthly_food_budget_egp' => 6000,
        ], $overrides));
    }

    private function scan(array $overrides = []): InbodyScan
    {
        return new InbodyScan(array_merge(['measured_on' => now()->toDateString(), 'weight_kg' => 80], $overrides));
    }

    private function calc(): NutritionCalculator
    {
        return new NutritionCalculator;
    }

    public function test_mifflin_st_jeor_without_body_fat(): void
    {
        $t = $this->calc()->calculate($this->profile(), $this->scan());

        // 10*80 + 6.25*180 - 5*30 + 5
        $this->assertSame(1780, $t->bmr);
        $this->assertSame('mifflin_st_jeor', $t->bmrMethod);
        $this->assertSame(2136, $t->tdee); // 1780 * 1.2
        $this->assertSame(2140, $t->calories);
        $this->assertSame(200.0, $t->dailyBudgetEgp);
    }

    public function test_katch_mcardle_with_body_fat(): void
    {
        $t = $this->calc()->calculate($this->profile(), $this->scan(['body_fat_percent' => 20]));

        // lean = 64 kg, 370 + 21.6*64 = 1752.4
        $this->assertSame(1752, $t->bmr);
        $this->assertSame('katch_mcardle', $t->bmrMethod);
        $this->assertSame(128, $t->proteinG); // 64 kg * 2.0 (maintain)
    }

    public function test_training_days_raise_tdee_and_goal_adjusts_calories(): void
    {
        $t = $this->calc()->calculate(
            $this->profile(['activity_level' => 'moderate', 'training_days_per_week' => 4, 'goal' => 'build_muscle']),
            $this->scan(),
        );

        $this->assertSame((int) round(1780 * (1.55 + 0.12)), $t->tdee);
        $this->assertSame((int) (round($t->tdee * 1.10 / 10) * 10), $t->calories);
    }

    public function test_macros_add_up_to_calories(): void
    {
        $t = $this->calc()->calculate($this->profile(['goal' => 'lose_fat']), $this->scan(['body_fat_percent' => 25]));
        $fromMacros = $t->proteinG * 4 + $t->carbsG * 4 + $t->fatG * 9;

        $this->assertEqualsWithDelta($t->calories, $fromMacros, 15);
        $this->assertGreaterThanOrEqual(48, $t->fatG); // >= 0.6 g/kg
        $this->assertCount(4, $t->meals);
        $this->assertEqualsWithDelta(1.0, array_sum(array_column($t->meals, 'share')), 0.001);
    }

    public function test_calorie_floor_protects_small_users(): void
    {
        $t = $this->calc()->calculate(
            $this->profile(['sex' => 'female', 'height_cm' => 150, 'goal' => 'lose_fat', 'birthdate' => now()->subYears(60)->toDateString()]),
            $this->scan(['weight_kg' => 45]),
        );

        $this->assertGreaterThanOrEqual(1200, $t->calories);
        $this->assertGreaterThanOrEqual($t->bmr, $t->calories);
        $this->assertContains('calorie_floor', $t->notes);
    }

    public function test_weekly_loss_rate_is_capped(): void
    {
        $t = $this->calc()->calculate(
            $this->profile(['goal' => 'lose_fat', 'activity_level' => 'very_active', 'training_days_per_week' => 6]),
            $this->scan(['weight_kg' => 60]),
        );

        // Max deficit = 0.0075 * 60 * 7700 / 7 = 495 kcal per day
        $this->assertLessThanOrEqual(500, $t->tdee - $t->calories);
        $this->assertContains('loss_rate_cap', $t->notes);
    }

    public function test_kidney_disease_caps_protein(): void
    {
        $health = new HealthScreening(['kidney_disease' => true]);
        $t = $this->calc()->calculate($this->profile(['goal' => 'build_muscle']), $this->scan(), $health);

        $this->assertSame(64, $t->proteinG); // 0.8 * 80
        $this->assertContains('kidney_protein_cap', $t->notes);
    }

    public function test_eating_disorder_history_means_no_deficit(): void
    {
        $health = new HealthScreening(['eating_disorder_history' => true]);
        $t = $this->calc()->calculate($this->profile(['goal' => 'lose_fat']), $this->scan(), $health);

        $this->assertGreaterThanOrEqual($t->tdee - 5, $t->calories);
        $this->assertContains('no_deficit', $t->notes);
    }

    public function test_caution_limits_deficit_to_ten_percent(): void
    {
        $health = new HealthScreening(['hypertension' => true]);
        $t = $this->calc()->calculate($this->profile(['goal' => 'lose_fat', 'activity_level' => 'active']), $this->scan(['weight_kg' => 110]), $health);

        $this->assertGreaterThanOrEqual($t->tdee * 0.9 - 5, $t->calories);
        $this->assertContains('caution_limits', $t->notes);
    }
}
