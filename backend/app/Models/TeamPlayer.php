<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A player's place in a team. Removing a player sets removed_at; their account and data stay. */
class TeamPlayer extends Model
{
    public $timestamps = false;

    protected $fillable = ['team_id', 'player_id', 'position', 'added_at', 'removed_at'];

    protected function casts(): array
    {
        return ['added_at' => 'datetime', 'removed_at' => 'datetime'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player_id');
    }
}
