<?php

namespace App\Http\Middleware;

use App\Services\Billing\EntitlementService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Route guard: `entitled:budget_insights` lets the request through only when the user's plan includes the feature. */
class EnsureEntitled
{
    public function __construct(private EntitlementService $entitlements) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $this->entitlements->check($request->user(), $feature);

        return $next($request);
    }
}
