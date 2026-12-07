<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meal extends Model
{
    public $timestamps = false;

    protected $fillable = ['type', 'position', 'name_en', 'name_ar', 'instructions_en', 'instructions_ar', 'swapped_at'];

    protected function casts(): array
    {
        return ['swapped_at' => 'datetime'];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(MealPlanDay::class, 'meal_plan_day_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealItem::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(MealFeedback::class);
    }
}
