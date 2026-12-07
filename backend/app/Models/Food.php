<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Food extends Model
{
    protected $table = 'foods';

    public const CATEGORIES = ['protein', 'carbs', 'vegetables', 'fruits', 'dairy', 'healthyFats'];

    protected $fillable = [
        'code', 'slug', 'category', 'name_en', 'name_ar', 'kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g',
        'unit', 'meal_types', 'budget_tier', 'price_per_kg_egp', 'price_estimated', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'kcal' => 'float',
            'protein_g' => 'float',
            'carbs_g' => 'float',
            'fat_g' => 'float',
            'fiber_g' => 'float',
            'meal_types' => 'array',
            'price_per_kg_egp' => 'float',
            'price_estimated' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }
}
