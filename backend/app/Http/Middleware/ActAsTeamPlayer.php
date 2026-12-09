<?php

namespace App\Http\Middleware;

use App\Services\Team\CoachAccess;
use App\Services\Team\TeamContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For /team/players/{player}/… routes: checks the player is in one of the coach's teams and that the coach plan is
 * current, then lets the shared controllers act on the player (see Controller::subject()).
 */
class ActAsTeamPlayer
{
    public function __construct(private CoachAccess $access, private TeamContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $coach = $request->user();
        $player = $this->access->player($coach, (int) $request->route('player'));

        if (! $this->access->isActive($coach)) {
            return response()->json(['message' => __('team.expired'), 'code' => 'team_expired'], 403);
        }

        $this->context->actFor($coach, $player);
        // Controllers take their own route parameters; the player is read from the context instead.
        $request->route()->forgetParameter('player');

        try {
            return $next($request);
        } finally {
            // Never let the next request (same worker, or tests) act on this player by accident.
            $this->context->clear();
        }
    }
}
