<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InbodyScan extends Model
{
    protected $fillable = [
        'measured_on', 'weight_kg', 'skeletal_muscle_mass_kg', 'body_fat_mass_kg', 'body_fat_percent',
        'visceral_fat_level', 'bmr_kcal', 'total_body_water_l', 'inbody_score', 'segmental', 'source',
    ];

    protected function casts(): array
    {
        return [
            'measured_on' => 'date:Y-m-d',
            'weight_kg' => 'float',
            'skeletal_muscle_mass_kg' => 'float',
            'body_fat_mass_kg' => 'float',
            'body_fat_percent' => 'float',
            'visceral_fat_level' => 'integer',
            'bmr_kcal' => 'integer',
            'total_body_water_l' => 'float',
            'inbody_score' => 'integer',
            'segmental' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Body fat % as measured, or derived from fat mass and weight. */
    public function bodyFatPercent(): ?float
    {
        if ($this->body_fat_percent !== null) {
            return $this->body_fat_percent;
        }

        return $this->body_fat_mass_kg !== null && $this->weight_kg > 0
            ? round($this->body_fat_mass_kg / $this->weight_kg * 100, 1)
            : null;
    }

    /** Lean body mass in kg when body fat is known (used by Katch-McArdle). */
    public function leanMassKg(): ?float
    {
        $pbf = $this->bodyFatPercent();

        return $pbf === null ? null : round($this->weight_kg * (1 - $pbf / 100), 1);
    }
}
