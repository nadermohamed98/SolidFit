<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    public const FREE = 'free';

    public const PRO = 'pro';

    /** Coach Bundle tiers, by team size. */
    public const COACH_TIERS = ['coach_10', 'coach_25', 'coach_50'];

    protected $fillable = ['key', 'name_en', 'name_ar', 'description_en', 'description_ar', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    /** The lengths this plan can be bought for, cheapest-per-period first. Empty for Free. */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class)->orderBy('sort')->orderBy('duration_days');
    }

    /** The shortest active option, used as the default length when an admin grants the plan. */
    public function defaultPrice(): ?PlanPrice
    {
        return $this->prices()->active()->orderBy('duration_days')->first();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function free(): self
    {
        return static::where('key', self::FREE)->firstOrFail();
    }

    public static function pro(): self
    {
        return static::where('key', self::PRO)->firstOrFail();
    }

    public function isCoach(): bool
    {
        return in_array($this->key, self::COACH_TIERS, true);
    }

    public function scopeCoachTiers(Builder $query): Builder
    {
        return $query->whereIn('key', self::COACH_TIERS);
    }

    public function isFree(): bool
    {
        return $this->key === self::FREE;
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }

    public function description(?string $locale = null): ?string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->description_ar : $this->description_en;
    }

    public function feature(string $key): ?PlanFeature
    {
        return $this->features->firstWhere('feature_key', $key);
    }
}
