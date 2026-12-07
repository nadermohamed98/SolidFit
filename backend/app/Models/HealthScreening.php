<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthScreening extends Model
{
    /** Conditions that make the plan conservative and require the user to confirm they'll consult a professional. */
    public const FLAGS = [
        'pregnant_or_breastfeeding', 'diabetes', 'kidney_disease', 'liver_disease',
        'heart_condition', 'hypertension', 'eating_disorder_history', 'recent_surgery_or_injury',
    ];

    protected $fillable = [
        ...self::FLAGS, 'medications', 'other_allergies', 'notes', 'consult_acknowledged_at',
    ];

    protected function casts(): array
    {
        return array_fill_keys(self::FLAGS, 'boolean') + ['consult_acknowledged_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return list<string> */
    public function activeFlags(): array
    {
        return array_values(array_filter(self::FLAGS, fn (string $f) => (bool) $this->{$f}));
    }

    /** True when the plan must be conservative and the "consult a professional" banner shown. */
    public function needsCaution(): bool
    {
        return $this->activeFlags() !== [] || filled($this->medications);
    }
}
