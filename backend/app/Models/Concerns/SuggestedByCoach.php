<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Meal and workout plans a coach generates for a player are suggestions: the player only sees them after the coach
 * confirms them. Plans members make for themselves (or made before teams existed) are always visible.
 */
trait SuggestedByCoach
{
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /** Made by someone other than the plan's owner, i.e. by their coach. */
    public function isCoachSuggestion(): bool
    {
        return $this->created_by_id !== null && $this->created_by_id !== $this->user_id;
    }

    public function awaitingConfirmation(): bool
    {
        return $this->isCoachSuggestion() && $this->confirmed_at === null;
    }

    /** Plans the owner may see: their own, and their coach's confirmed ones. */
    public function scopeVisibleToOwner(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereNull('created_by_id')
            ->orWhereColumn('created_by_id', 'user_id')
            ->orWhereNotNull('confirmed_at'));
    }
}
