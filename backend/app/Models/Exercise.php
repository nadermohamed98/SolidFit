<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    public const MUSCLES = ['chest', 'back', 'shoulders', 'legs', 'glutes', 'arms', 'core', 'cardio'];

    public const EQUIPMENT = ['none', 'dumbbells', 'bands', 'bench', 'barbell', 'machine', 'cable', 'pullup_bar'];

    /** What members are expected to have at home; everything else needs a gym. */
    public const HOME_EQUIPMENT = ['none', 'dumbbells', 'bands'];

    /** Animated figures the app can draw; each exercise shows one of them. */
    public const PATTERNS = [
        'squat', 'wall_sit', 'lunge', 'hinge', 'pushup', 'bench_press', 'row', 'pullup', 'overhead_press', 'lateral_raise',
        'curl', 'triceps', 'plank', 'superman', 'all_fours', 'donkey_kick', 'climber', 'crunch', 'leg_raise', 'bridge',
        'leg_extension', 'calf_raise', 'jumping_jack', 'high_knees', 'walk', 'bike',
    ];

    public const LEVELS = ['beginner', 'intermediate', 'advanced'];

    /** Health flags that rule out jumping and other high-impact moves. */
    public const LOW_IMPACT_FLAGS = ['pregnant_or_breastfeeding', 'heart_condition', 'hypertension', 'recent_surgery_or_injury'];

    protected $fillable = ['slug', 'name_en', 'name_ar', 'muscle', 'equipment', 'pattern', 'level', 'timed', 'high_impact', 'how_en', 'how_ar', 'is_active'];

    protected function casts(): array
    {
        return ['timed' => 'boolean', 'high_impact' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function allowedAt(string $location): bool
    {
        return $location === 'gym' || in_array($this->equipment, self::HOME_EQUIPMENT, true);
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }
}
