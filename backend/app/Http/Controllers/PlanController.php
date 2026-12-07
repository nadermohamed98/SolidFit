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

        $plans = Plan::active()->with(['features', 'prices' => fn ($q) => $q->active()])->orderBy('sort')->get()->map(fn (Plan $plan) => [
            'key' => $plan->key,
            'name' => $plan->name($locale),
            'description' => $plan->description($locale),
            // Free has none; paid plans list each length (monthly, 6 months, yearly) with its price.
            'prices' => PlanPrice::forDisplay($plan->prices, $locale),
            'features' => collect(config('features'))->map(function (array $def, string $key) use ($plan) {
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
            // Labels for every feature, so the frontend can list them without its own copy.
            'features' => collect(config('features'))->map(fn (array $def) => [
                'type' => $def['type'],
                'label' => $def['label'][$locale],
                'description' => $def['description'][$locale],
            ]),
        ]);
    }
}
