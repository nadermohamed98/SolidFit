<?php

namespace App\Services\Team;

use App\Models\Team;
use App\Models\TeamPlayer;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** The only way a coach reaches a player: through an active place in one of the coach's own teams. */
class CoachAccess
{
    public function __construct(private EntitlementService $entitlements) {}

    /** The coach's player, or 404 (players of other coaches, and removed players, look like they don't exist). */
    public function player(User $coach, int $playerId): User
    {
        $membership = TeamPlayer::query()
            ->whereNull('removed_at')
            ->where('player_id', $playerId)
            ->whereIn('team_id', $coach->coachedTeams()->select('id'))
            ->with('player')
            ->first();

        abort_unless($membership?->player, 404);

        return $membership->player;
    }

    public function team(User $coach, int $teamId): Team
    {
        return $coach->coachedTeams()->findOrFail($teamId);
    }

    /** Without a current coach plan the team is read-only: the list stays, players' pages and changes don't. */
    public function ensureActive(User $coach): void
    {
        if (! $this->entitlements->isActiveCoach($coach)) {
            throw new HttpException(403, __('team.expired'), null, [], 0);
        }
    }

    public function isActive(User $coach): bool
    {
        return $this->entitlements->isActiveCoach($coach);
    }
}
