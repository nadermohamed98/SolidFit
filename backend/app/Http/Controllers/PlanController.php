<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanPrice;
use Illuminate\Http\JsonResponse;

/** Public price list: active plans with what each one includes, for the upgrade dialog and pricing page. */
class PlanController extends Controller
{
    public function index(): JsonResponse
    {
        $locale = app()->getLocale();

        // Coach-only features (scope team/player) are listed with the coach plans, not on the member plans.
        $memberFeatures = collect(config('features'))->filter(fn (array $def) => ! isset($def['scope']));
        $all = Plan::active()->with(['features', 'prices' => fn ($q) => $q->active()])->orderBy('sort')->get();
        [$coachPlans, $memberPlans] = $all->partition(fn (Plan $plan) => $plan->isCoach());

        $plans = $memberPlans->values()->map(fn (Plan $plan) => [
            'key' => $plan->key,
            'name' => $plan->name($locale),
            'description' => $plan->description($locale),
            // Free has none; paid plans list each length (monthly, 6 months, yearly) with its price.
            'prices' => PlanPrice::forDisplay($plan->prices, $locale),
            'features' => $memberFeatures->map(function (array $def, string $key) use ($plan) {
                /** @var PlanFeature|null $f */
                $f = $plan->feature($key);

                return [
                    'enabled' => (bool) $f?->enabled,
                    'limit' => $def['type'] === 'quota' ? $f?->limit : null,
                    'period' => $def['period'] ?? null,
                ];
            }),
        ]);

        return response()->json([
            'plans' => $plans,
            // Coach Bundle tiers ("Are you a coach?"): team size, monthly price and the per-player allowance.
            'coach_plans' => $coachPlans->values()->map(fn (Plan $plan) => [
                'key' => $plan->key,
                'name' => $plan->name($locale),
                'description' => $plan->description($locale),
                'prices' => PlanPrice::forDisplay($plan->prices, $locale),
                'players' => $plan->feature('team_players')?->limit,
                'per_player' => [
                    'meal_plans' => $plan->feature('player_meal_plans')?->enabled ? $plan->feature('player_meal_plans')->limit : 0,
                    'inbody' => $plan->feature('player_inbody')?->enabled ? $plan->feature('player_inbody')->limit : 0,
                    'workouts' => $plan->feature('player_workouts')?->enabled ? $plan->feature('player_workouts')->limit : 0,
                ],
            ]),
            // Labels for every feature, so the frontend can list them without its own copy.
            'features' => $memberFeatures->map(fn (array $def) => [
                'type' => $def['type'],
                'label' => $def['label'][$locale],
                'description' => $def['description'][$locale],
            ]),
        ]);
    }
}
