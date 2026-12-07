<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['food_id', 'grams', 'kcal', 'protein_g', 'carbs_g', 'fat_g', 'cost_egp'];

    protected function casts(): array
    {
        return [
            'grams' => 'integer',
            'kcal' => 'float',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'fat_g' => 'float',
            'cost_egp' => 'float',
        ];
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
