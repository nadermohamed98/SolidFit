<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A coach's team (Coach Bundle). Its players are ordinary users linked through team_players. */
class Team extends Model
{
    public const PHASES = ['off', 'pre', 'in'];

    protected $fillable = ['name', 'sport', 'season_phase'];

    public static function sports(): array
    {
        return array_keys(config('sports.sports'));
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamPlayer::class);
    }

    /** Current players (removed ones are kept in team_players with removed_at set). */
    public function players(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_players', 'team_id', 'player_id')
            ->withPivot(['id', 'position', 'added_at'])
            ->wherePivotNull('removed_at');
    }

    public function sportLabel(?string $locale = null): string
    {
        return config("sports.sports.{$this->sport}.label.".($locale ?? app()->getLocale())) ?? $this->sport;
    }

    public function phaseLabel(?string $locale = null): string
    {
        return config("sports.phases.{$this->season_phase}.label.".($locale ?? app()->getLocale())) ?? $this->season_phase;
    }
}
