<?php

namespace App\Services\Team;

use App\Models\User;

/**
 * Who a request (or queued job) is acting for. On /team/players/{player}/… routes the logged-in coach acts on one
 * of their players: controllers work on the player, and AI used on the way is billed to the coach.
 * Registered as scoped, so it is empty again for every request and job.
 */
class TeamContext
{
    public ?User $coach = null;

    public ?User $player = null;

    public function actFor(User $coach, ?User $player = null): void
    {
        $this->coach = $coach;
        $this->player = $player;
    }

    public function clear(): void
    {
        $this->coach = null;
        $this->player = null;
    }

    public function active(): bool
    {
        return $this->coach !== null && $this->player !== null;
    }

    /** The user who pays for AI calls right now, when it isn't the user the call is about. */
    public function billTo(): ?User
    {
        return $this->coach;
    }
}
