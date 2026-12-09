<?php

namespace App\Http\Controllers;

use App\Http\Resources\MealPlanResource;
use App\Jobs\GeneratePlanJob;
use App\Models\Food;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\MealPlan;
use App\Services\Billing\EntitlementService;
use App\Services\MealPlan\MealSwapService;
use App\Services\MealPlan\PlanPrompt;
use App\Services\Nutrition\NutritionCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class MealPlanController extends Controller
{
    /** Start generating a new plan. The work happens on the queue; the client polls the plan's status. */
    public function store(Request $request, NutritionCalculator $calculator, EntitlementService $entitlements): JsonResponse
    {
        $user = $this->subject($request);
        $coach = $this->actingCoach();

        // A lock stops double clicks from starting two generations at once.
        return Cache::lock("meal-plan:create:{$user->id}", 10)->get(function () use ($user, $coach, $calculator, $entitlements) {
            if ($user->mealPlans()->active()->exists()) {
                return response()->json(['message' => __('plan.already_generating'), 'code' => 'already_generating'], 409);
            }

            // Throws 429 quota_exceeded (Free: 2 a month, Pro: unlimited up to a safety cap;
            // a coach: player_meal_plans per player per month).
            $coach
                ? $entitlements->checkForPlayer($coach, 'player_meal_plans', $user)
                : $entitlements->check($user, 'meal_plan_generation');

            if ($coach && ! $this->hasMainData($user)) {
                return response()->json(['message' => __('team.missing_data'), 'code' => 'missing_data'], 422);
            }

            $plan = $user->mealPlans()->create([
                // A coach's plan is a suggestion until the coach confirms it.
                'created_by_id' => ($coach ?? $user)->id,
                'status' => MealPlan::STATUS_QUEUED,
                'targets' => $calculator->forUser($user)->toArray(),
                'days' => 7,
            ]);
            GeneratePlanJob::dispatch($plan->id);

            return (new MealPlanResource($plan))->response()->setStatusCode(202);
        }) ?? response()->json(['message' => __('plan.already_generating'), 'code' => 'already_generating'], 409);
    }

    public function latest(Request $request): JsonResponse
    {
        $plan = $this->plans($request)->latest('id')->first();

        return $plan
            ? (new MealPlanResource($this->withContent($plan)))->response()
            : response()->json(null);
    }

    public function show(Request $request, int $id): MealPlanResource
    {
        return new MealPlanResource($this->withContent($this->plans($request)->findOrFail($id)));
    }

    /** Everything to buy for the week: grams per food summed over the 7 days, rounded up to amounts a shop sells. Pro only. */
    public function groceryList(Request $request, int $id): JsonResponse
    {
        $plan = $this->plans($request)->where('status', MealPlan::STATUS_READY)->findOrFail($id);
        $items = MealItem::query()
            ->join('meals', 'meals.id', '=', 'meal_items.meal_id')
            ->join('meal_plan_days', 'meal_plan_days.id', '=', 'meals.meal_plan_day_id')
            ->where('meal_plan_days.meal_plan_id', $plan->id)
            ->selectRaw('meal_items.food_id, SUM(meal_items.grams) as grams')
            ->groupBy('meal_items.food_id')
            ->get();
        $foods = Food::whereIn('id', $items->pluck('food_id'))->get()->keyBy('id');
        $locale = app()->getLocale();

        $rows = $items->map(function ($row) use ($foods, $locale) {
            $food = $foods[$row->food_id];
            $amount = self::buyable((float) $row->grams);

            return [
                'food_id' => $food->id,
                'name' => $food->name($locale),
                'category' => $food->category,
                'unit' => $food->unit,
                'needed' => (int) round($row->grams),
                'amount' => $amount,
                'cost_egp' => round($amount / 1000 * ($food->price_per_kg_egp ?? 0), 2),
                'price_estimated' => $food->price_estimated,
            ];
        });

        return response()->json([
            'plan_id' => $plan->id,
            'total_cost_egp' => round($rows->sum('cost_egp'), 2),
            'categories' => collect(Food::CATEGORIES)
                ->map(fn ($category) => [
                    'category' => $category,
                    'items' => $rows->where('category', $category)->sortByDesc('amount')->values(),
                ])
                ->filter(fn ($group) => $group['items']->isNotEmpty())
                ->values(),
        ]);
    }

    /** Round up to an amount a shop sells: 10 g steps under 100 g, 50 g steps under 1 kg, then 100 g steps. */
    public static function buyable(float $grams): int
    {
        $step = $grams < 100 ? 10 : ($grams < 1000 ? 50 : 100);

        return (int) (ceil(round($grams, 3) / $step) * $step);
    }

    /** Replace one meal with an AI suggestion (Pro: meal_swap). Returns the whole updated plan. */
    public function swapMeal(Request $request, int $id, int $mealId, MealSwapService $swaps): MealPlanResource
    {
        $data = $request->validate(['hint' => ['nullable', Rule::in(PlanPrompt::SWAP_HINTS)]]);
        $plan = $this->plans($request)->where('status', MealPlan::STATUS_READY)->findOrFail($id);
        $meal = Meal::whereKey($mealId)->whereIn('meal_plan_day_id', $plan->planDays()->select('id'))->firstOrFail();

        // One swap at a time per member, so a double tap can't run two AI calls on the same meal.
        $lock = Cache::lock("meal-swap:{$this->subject($request)->id}", 120);
        abort_unless($lock->get(), 409, __('plan.swap_busy'));
        try {
            $swaps->swap($this->subject($request), $plan, $meal, $data['hint'] ?? 'any');
        } finally {
            $lock->release();
        }

        return new MealPlanResource($this->withContent($plan->fresh()));
    }

    /** The member sees their own plans and their coach's confirmed ones; the coach sees all of the player's plans. */
    private function plans(Request $request)
    {
        $query = $this->subject($request)->mealPlans();

        return $this->actingCoach() ? $query : $query->visibleToOwner();
    }

    /** What a meal plan needs: the player's profile basics and at least one body measurement. */
    private function hasMainData($user): bool
    {
        $user->loadMissing(['profile', 'latestInbodyScan']);

        return $user->profile && $user->latestInbodyScan && $user->profile->missingFields() === [];
    }

    private function withContent(MealPlan $plan): MealPlan
    {
        $userId = $plan->user_id;

        return $plan->status === MealPlan::STATUS_READY
            ? $plan->load([
                'planDays.meals.items.food',
                'planDays.meals.feedback' => fn ($q) => $q->where('user_id', $userId),
                'feedback' => fn ($q) => $q->whereNull('meal_id')->where('user_id', $userId),
            ])
            : $plan;
    }
}
