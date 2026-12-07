<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    public const SEXES = ['male', 'female'];

    public const ACTIVITY_LEVELS = ['sedentary', 'light', 'moderate', 'active', 'very_active'];

    public const GOALS = ['lose_fat', 'maintain', 'build_muscle', 'recomp'];

    public const TRAINING_LOCATIONS = ['home', 'gym'];

    /** Fields that must be filled before onboarding can be completed. */
    public const REQUIRED = ['sex', 'birthdate', 'height_cm', 'activity_level', 'goal', 'training_days_per_week', 'training_location', 'meals_per_day', 'monthly_food_budget_egp'];

    protected $fillable = [
        'sex', 'birthdate', 'height_cm', 'activity_level', 'goal', 'target_weight_kg',
        'training_days_per_week', 'training_location', 'meals_per_day', 'monthly_food_budget_egp',
        'onboarding_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date:Y-m-d',
            'height_cm' => 'float',
            'target_weight_kg' => 'float',
            'training_days_per_week' => 'integer',
            'meals_per_day' => 'integer',
            'monthly_food_budget_egp' => 'integer',
            'onboarding_completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function age(): ?int
    {
        return $this->birthdate?->age;
    }

    /** @return list<string> required fields that are still empty */
    public function missingFields(): array
    {
        return array_values(array_filter(self::REQUIRED, fn (string $f) => blank($this->{$f})));
    }
}
