<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealFeedback extends Model
{
    protected $table = 'meal_feedback';

    public const MEAL_REASONS_UP = ['tasty', 'filling', 'easy', 'good_value'];

    public const MEAL_REASONS_DOWN = ['not_tasty', 'too_much', 'too_little', 'hard_to_cook', 'too_expensive', 'not_available'];

    protected $fillable = ['user_id', 'meal_plan_id', 'meal_id', 'rating', 'reasons', 'comment', 'meal_name', 'foods'];

    protected function casts(): array
    {
        return ['reasons' => 'array', 'rating' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function mealPlan(): BelongsTo
    {
        return $this->belongsTo(MealPlan::class);
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }

    public function isPlanRating(): bool
    {
        return $this->meal_id === null;
    }
}
