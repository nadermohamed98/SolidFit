<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Features that need the user's profile (targets, plans) are only available after onboarding. */
class EnsureOnboarded
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isOnboarded()) {
            return response()->json(['message' => __('profile.onboarding_required'), 'code' => 'onboarding_required'], 403);
        }

        return $next($request);
    }
}
