<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** One way to buy a paid plan: a length and its price (e.g. Pro for 6 months, 3000 EGP). */
class PlanPrice extends Model
{
    protected $fillable = ['plan_id', 'key', 'name_en', 'name_ar', 'price_egp', 'duration_days', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['price_egp' => 'float', 'duration_days' => 'integer', 'is_active' => 'boolean'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }

    /** What one month costs on this option, to compare lengths. */
    public function monthlyPrice(): float
    {
        return $this->duration_days > 0 ? round($this->price_egp / ($this->duration_days / 30), 2) : $this->price_egp;
    }

    /** Percent saved per month compared with the most expensive per-month option of the same plan (0 = none). */
    public function savingsPercent(float $highestMonthly): int
    {
        return $highestMonthly > 0 ? max(0, (int) round((1 - $this->monthlyPrice() / $highestMonthly) * 100)) : 0;
    }

    /**
     * Options as the website shows them, with the per-month price and the saving against the priciest option.
     *
     * @param  Collection<int, PlanPrice>  $prices
     */
    public static function forDisplay(Collection $prices, ?string $locale = null): array
    {
        $highest = (float) $prices->max(fn (PlanPrice $p) => $p->monthlyPrice());

        return $prices->values()->map(fn (PlanPrice $p) => [
            'key' => $p->key,
            'name' => $p->name($locale),
            'price_egp' => $p->price_egp,
            'duration_days' => $p->duration_days,
            'monthly_egp' => $p->monthlyPrice(),
            'savings_percent' => $p->savingsPercent($highest),
        ])->all();
    }
}
