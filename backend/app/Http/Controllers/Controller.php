<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Team\TeamContext;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * The user the request is about: the logged-in member, or on /team/players/{player}/… routes the coach's player.
     */
    protected function subject(Request $request): User
    {
        return app(TeamContext::class)->player ?? $request->user();
    }

    /** The coach, when a coach is acting on one of their players. */
    protected function actingCoach(): ?User
    {
        $context = app(TeamContext::class);

        return $context->active() ? $context->coach : null;
    }
}
