<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class LegalDocument extends Model
{
    public const TYPES = ['terms', 'privacy', 'disclaimer', 'refund'];

    protected $fillable = ['type', 'version', 'title_en', 'title_ar', 'body_en', 'body_ar', 'requires_acceptance', 'published_at'];

    protected function casts(): array
    {
        return [
            'requires_acceptance' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(LegalAcceptance::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** The newest published version of each document type. */
    public static function current(): Collection
    {
        return static::published()
            ->orderByDesc('version')
            ->get()
            ->unique('type')
            ->values();
    }

    public static function currentOfType(string $type): ?self
    {
        return static::published()->where('type', $type)->orderByDesc('version')->first();
    }

    public function title(string $locale): string
    {
        return $locale === 'ar' ? $this->title_ar : $this->title_en;
    }

    public function body(string $locale): string
    {
        return $locale === 'ar' ? $this->body_ar : $this->body_en;
    }
}
