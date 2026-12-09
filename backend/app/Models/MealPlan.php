<?php

namespace App\Models;

use App\Models\Concerns\SuggestedByCoach;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealPlan extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_GENERATING = 'generating';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    use SuggestedByCoach;

    protected $fillable = [
        'created_by_id', 'confirmed_at', 'status', 'targets', 'inputs', 'provider', 'model', 'days', 'est_weekly_cost_egp', 'attempts', 'error',
        'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'targets' => 'array',
            'inputs' => 'array',
            'est_weekly_cost_egp' => 'float',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function planDays(): HasMany
    {
        return $this->hasMany(MealPlanDay::class)->orderBy('day_index');
    }

    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_QUEUED, self::STATUS_GENERATING], true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_QUEUED, self::STATUS_GENERATING]);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(MealFeedback::class);
    }
}
