<?php

namespace App\Services\Nutrition;

use App\Models\HealthScreening;
use App\Models\InbodyScan;
use App\Models\Profile;
use App\Models\User;
use App\Services\Team\Athlete;
use DomainException;

/**
 * Turns a user's profile, latest body scan and health screening into daily targets.
 * Pure arithmetic, so it is fully unit-tested and the numbers can be explained to the user.
 */
class NutritionCalculator
{
    public const ACTIVITY_FACTORS = [
        'sedentary' => 1.2,
        'light' => 1.375,
        'moderate' => 1.55,
        'active' => 1.725,
        'very_active' => 1.9,
    ];

    /** Extra activity factor per weekly training day. */
    public const TRAINING_FACTOR_PER_DAY = 0.03;

    public const MAX_ACTIVITY_FACTOR = 2.0;

    /** Calorie change by goal, as a share of TDEE. */
    public const GOAL_ADJUSTMENT = [
        'lose_fat' => -0.20,
        'recomp' => -0.10,
        'maintain' => 0.0,
        'build_muscle' => 0.10,
    ];

    /** Max weekly fat loss as a share of body weight (0.75%), converted with ~7700 kcal per kg. */
    public const MAX_WEEKLY_LOSS_SHARE = 0.0075;

    public const KCAL_PER_KG_FAT = 7700;

    /** With a flagged health condition: at most a 10% deficit and a 5% surplus. */
    public const CAUTION_MAX_DEFICIT = 0.10;

    public const CAUTION_MAX_SURPLUS = 0.05;

    public const MIN_CALORIES = ['female' => 1200, 'male' => 1500];

    /** Protein in g per kg of lean mass (when body fat is known) or per kg of reference weight. */
    public const PROTEIN_PER_KG_LEAN = ['lose_fat' => 2.4, 'recomp' => 2.4, 'build_muscle' => 2.2, 'maintain' => 2.0];

    public const PROTEIN_PER_KG_WEIGHT = ['lose_fat' => 2.0, 'recomp' => 2.0, 'build_muscle' => 1.8, 'maintain' => 1.6];

    public const KIDNEY_PROTEIN_PER_KG = 0.8;

    public const MIN_FAT_PER_KG = 0.6;

    public const FAT_SHARE = 0.27;

    public const MIN_CARBS_G = 50;

    /** Athletes in a coach's team: protein per kg of body weight, and the largest deficit while training hard. */
    public const ATHLETE_PROTEIN_PER_KG = ['lose_fat' => 2.0, 'recomp' => 2.0, 'build_muscle' => 1.8, 'maintain' => 1.6];

    public const YOUTH_PROTEIN_PER_KG = 1.4;

    public const ATHLETE_MAX_DEFICIT = 0.10;

    /** Meal types and calorie shares by number of meals per day. */
    public const MEAL_SPLITS = [
        2 => [['breakfast', 0.45], ['dinner', 0.55]],
        3 => [['breakfast', 0.30], ['lunch', 0.40], ['dinner', 0.30]],
        4 => [['breakfast', 0.25], ['lunch', 0.35], ['snack', 0.15], ['dinner', 0.25]],
        5 => [['breakfast', 0.25], ['snack', 0.10], ['lunch', 0.30], ['snack', 0.10], ['dinner', 0.25]],
        6 => [['breakfast', 0.20], ['snack', 0.10], ['lunch', 0.25], ['snack', 0.10], ['dinner', 0.25], ['snack', 0.10]],
    ];

    public function forUser(User $user): NutritionTargets
    {
        $user->loadMissing(['profile', 'latestInbodyScan', 'healthScreening']);

        if (! $user->profile || ! $user->latestInbodyScan) {
            throw new DomainException('Profile and a body measurement are required to calculate targets.');
        }

        return $this->calculate($user->profile, $user->latestInbodyScan, $user->healthScreening, Athlete::for($user));
    }

    public function calculate(Profile $profile, InbodyScan $scan, ?HealthScreening $health = null, ?Athlete $athlete = null): NutritionTargets
    {
        $notes = [];
        $weight = (float) $scan->weight_kg;
        $height = (float) $profile->height_cm;
        $age = (int) $profile->age();
        $sex = $profile->sex === 'female' ? 'female' : 'male';
        $goal = $profile->goal ?? 'maintain';
        // Children and teens never get a calorie deficit: they eat for growth and performance.
        if ($athlete?->isMinor() && in_array($goal, ['lose_fat', 'recomp'], true)) {
            $goal = 'maintain';
            $notes[] = 'youth_no_deficit';
        }
        $lean = $scan->leanMassKg();

        // 1. BMR: measured lean mass is the most accurate input, then the InBody figure, then Mifflin-St Jeor.
        if ($lean !== null) {
            $bmr = 370 + 21.6 * $lean;
            $method = 'katch_mcardle';
        } elseif ($scan->bmr_kcal) {
            $bmr = (float) $scan->bmr_kcal;
            $method = 'inbody';
        } else {
            $bmr = 10 * $weight + 6.25 * $height - 5 * $age + ($sex === 'male' ? 5 : -161);
            $method = 'mifflin_st_jeor';
        }
        $bmr = (int) round($bmr);

        // 2. TDEE: daily activity plus training days (a team athlete: from the sport and season phase).
        $factor = $athlete
            ? $athlete->activityFactor()
            : (self::ACTIVITY_FACTORS[$profile->activity_level] ?? 1.2)
                + min(7, (int) $profile->training_days_per_week) * self::TRAINING_FACTOR_PER_DAY;
        $tdee = (int) round($bmr * min($factor, self::MAX_ACTIVITY_FACTOR));

        // 3. Goal adjustment with safety limits.
        $adjustment = (self::GOAL_ADJUSTMENT[$goal] ?? 0.0) * $tdee;

        if ($adjustment < 0) {
            $maxDeficit = self::MAX_WEEKLY_LOSS_SHARE * $weight * self::KCAL_PER_KG_FAT / 7;
            if (-$adjustment > $maxDeficit) {
                $adjustment = -$maxDeficit;
                $notes[] = 'loss_rate_cap';
            }
        }

        // Athletes still training and competing keep at most a small deficit, so performance and recovery hold.
        if ($athlete && $adjustment < -self::ATHLETE_MAX_DEFICIT * $tdee) {
            $adjustment = -self::ATHLETE_MAX_DEFICIT * $tdee;
            $notes[] = 'athlete_deficit_cap';
        }

        if ($health?->needsCaution()) {
            $limited = max(-self::CAUTION_MAX_DEFICIT * $tdee, min($adjustment, self::CAUTION_MAX_SURPLUS * $tdee));
            if ($limited !== $adjustment) {
                $adjustment = $limited;
                $notes[] = 'caution_limits';
            }
        }

        if (($health?->eating_disorder_history || $health?->pregnant_or_breastfeeding) && $adjustment < 0) {
            $adjustment = 0;
            $notes[] = 'no_deficit';
        }

        $calories = $tdee + $adjustment;
        $floor = max($bmr, self::MIN_CALORIES[$sex]);
        if ($calories < $floor) {
            $calories = $floor;
            $notes[] = 'calorie_floor';
        }
        $calories = (int) (round($calories / 10) * 10);

        // 4. Protein: per kg of lean mass, or of a reference weight capped at BMI 25 so heavy users aren't over-prescribed.
        if ($athlete) {
            $protein = $weight * ($athlete->isMinor() ? self::YOUTH_PROTEIN_PER_KG : self::ATHLETE_PROTEIN_PER_KG[$goal]);
        } elseif ($lean !== null) {
            $protein = $lean * self::PROTEIN_PER_KG_LEAN[$goal];
        } else {
            $referenceWeight = $height > 0 ? min($weight, 25 * ($height / 100) ** 2) : $weight;
            $protein = $referenceWeight * self::PROTEIN_PER_KG_WEIGHT[$goal];
        }
        if ($health?->kidney_disease) {
            $protein = min($protein, self::KIDNEY_PROTEIN_PER_KG * $weight);
            $notes[] = 'kidney_protein_cap';
        }
        $protein = (int) round($protein);

        // 5. Fat, then carbs take the rest (fat is reduced toward its floor if carbs would drop too low).
        $minFat = self::MIN_FAT_PER_KG * $weight;
        $fat = max($minFat, self::FAT_SHARE * $calories / 9);
        $carbs = ($calories - $protein * 4 - $fat * 9) / 4;
        if ($carbs < self::MIN_CARBS_G) {
            $fat = max($minFat, ($calories - $protein * 4 - self::MIN_CARBS_G * 4) / 9);
            $carbs = max(0, ($calories - $protein * 4 - $fat * 9) / 4);
        }

        $mealsPerDay = max(2, min(6, (int) ($profile->meals_per_day ?: 3)));
        $meals = array_map(fn (array $m) => [
            'type' => $m[0],
            'share' => $m[1],
            'kcal' => (int) round($calories * $m[1]),
            'protein_g' => (int) round($protein * $m[1]),
        ], self::MEAL_SPLITS[$mealsPerDay]);

        return new NutritionTargets(
            bmr: $bmr,
            bmrMethod: $method,
            tdee: $tdee,
            calories: $calories,
            proteinG: $protein,
            carbsG: (int) round($carbs),
            fatG: (int) round($fat),
            fiberG: (int) round(14 * $calories / 1000),
            waterMl: (int) (round(35 * $weight / 50) * 50),
            dailyBudgetEgp: round(((int) $profile->monthly_food_budget_egp) / 30, 2),
            weightKg: $weight,
            goal: $goal,
            meals: $meals,
            notes: array_values(array_unique($notes)),
        );
    }
}
