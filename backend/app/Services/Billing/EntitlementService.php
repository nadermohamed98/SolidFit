<?php

namespace App\Services\Billing;

use App\Exceptions\FeatureLockedException;
use App\Exceptions\QuotaExceededException;
use App\Models\AiUsage;
use App\Models\MealPlan;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\TeamPlayer;
use App\Models\User;
use App\Models\WorkoutPlan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Decides what a user may use: their plan (Pro while a subscription is current, otherwise Free),
 * each feature's on/off switch and, for quota features, how much is left this period.
 *
 * Registered as scoped, so plans are loaded once per request or job.
 */
class EntitlementService
{
    /** @var array<int, Plan> */
    private array $plans = [];

    /** @var array<int, Subscription|null> */
    private array $subscriptions = [];

    private ?Plan $free = null;

    public function subscriptionFor(User $user): ?Subscription
    {
        if (! array_key_exists($user->id, $this->subscriptions)) {
            $this->subscriptions[$user->id] = $user->subscriptions()->current()->with('plan.features')->latest('ends_at')->first();
        }

        return $this->subscriptions[$user->id];
    }

    public function planFor(User $user): Plan
    {
        return $this->plans[$user->id] ??= $this->subscriptionFor($user)?->plan ?? $this->freePlan();
    }

    public function can(User $user, string $feature): bool
    {
        $this->definition($feature);

        return (bool) $this->planFor($user)->feature($feature)?->enabled;
    }

    /** The plan's limit for a quota feature; null means unlimited (the safety cap still applies). */
    public function limit(User $user, string $feature): ?int
    {
        return $this->planFor($user)->feature($feature)?->limit;
    }

    /** The limit that is actually enforced: the plan limit, never above the safety cap. */
    public function enforcedLimit(User $user, string $feature): ?int
    {
        $cap = $this->definition($feature)['safety_cap'] ?? null;
        $limit = $this->limit($user, $feature);

        return $limit === null ? $cap : ($cap === null ? $limit : min($limit, $cap));
    }

    public function used(User $user, string $feature): int
    {
        $since = $this->periodStart($feature);

        return match ($feature) {
            // Failed plans don't use up the quota.
            'meal_plan_generation' => $user->mealPlans()
                ->where('created_at', '>=', $since)
                ->where('status', '!=', MealPlan::STATUS_FAILED)
                ->count(),
            // One "meal_swap" usage row per swap (retries are logged as "meal_swap_retry").
            // The user's own use, plus what they used on behalf of their players (Coach Bundle).
            'coach_chat', 'meal_swap' => AiUsage::query()
                ->where(fn ($q) => $q->where('user_id', $user->id)->whereNull('billed_to_user_id')->orWhere('billed_to_user_id', $user->id))
                ->where('feature', $feature)
                ->where('success', true)
                ->where('created_at', '>=', $since)
                ->count(),
            // Coach Bundle: active players across all of the coach's teams.
            'team_players' => $this->activePlayers($user),
            default => 0,
        };
    }

    /** How many different players are currently in the coach's teams. */
    public function activePlayers(User $coach): int
    {
        return TeamPlayer::query()
            ->whereNull('removed_at')
            ->whereIn('team_id', $coach->coachedTeams()->select('id'))
            ->distinct()
            ->count('player_id');
    }

    /** What a coach has used of a per-player feature for this player in the current period. */
    public function usedForPlayer(User $player, string $feature): int
    {
        $since = $this->periodStart($feature);

        return match ($feature) {
            // Plans made by a coach for the player; failed ones don't count.
            'player_meal_plans' => $player->mealPlans()
                ->whereNotNull('created_by_id')->whereColumn('created_by_id', '!=', 'user_id')
                ->where('created_at', '>=', $since)
                ->where('status', '!=', MealPlan::STATUS_FAILED)
                ->count(),
            'player_workouts' => $player->workoutPlans()
                ->whereNotNull('created_by_id')->whereColumn('created_by_id', '!=', 'user_id')
                ->where('created_at', '>=', $since)
                ->where('status', '!=', WorkoutPlan::STATUS_FAILED)
                ->count(),
            'player_inbody' => $player->inbodyScans()->where('created_at', '>=', $since)->count(),
            default => 0,
        };
    }

    public function remainingForPlayer(User $coach, User $player, string $feature): ?int
    {
        $limit = $this->enforcedLimit($coach, $feature);

        return $limit === null ? null : max(0, $limit - $this->usedForPlayer($player, $feature));
    }

    /**
     * Throws when the coach may not use a per-player feature (player_meal_plans, player_inbody, player_workouts)
     * for this player now.
     *
     * @throws FeatureLockedException|QuotaExceededException
     */
    public function checkForPlayer(User $coach, string $feature, User $player): void
    {
        if (! $this->can($coach, $feature)) {
            throw new FeatureLockedException($feature);
        }

        if ($this->remainingForPlayer($coach, $player, $feature) === 0) {
            throw new QuotaExceededException($feature, $this->limit($coach, $feature), $this->periodEnd($feature), false);
        }
    }

    /** The user is on a current Coach Bundle plan. */
    public function isActiveCoach(User $user): bool
    {
        return $this->planFor($user)->isCoach();
    }

    public function remaining(User $user, string $feature): ?int
    {
        $limit = $this->enforcedLimit($user, $feature);

        return $limit === null ? null : max(0, $limit - $this->used($user, $feature));
    }

    /**
     * Throws when the user may not use the feature now.
     *
     * @throws FeatureLockedException|QuotaExceededException
     */
    public function check(User $user, string $feature): void
    {
        if (! $this->can($user, $feature)) {
            throw new FeatureLockedException($feature);
        }

        if (($this->definition($feature)['type'] ?? 'switch') === 'quota' && $this->remaining($user, $feature) === 0) {
            throw new QuotaExceededException(
                $feature,
                $this->limit($user, $feature),
                $this->periodEnd($feature),
                $this->planFor($user)->isFree(),
            );
        }
    }

    /** Every feature with its state for this user, for the frontend. */
    public function summary(User $user): array
    {
        $out = [];
        foreach (config('features') as $key => $def) {
            $enabled = $this->can($user, $key);
            $entry = ['enabled' => $enabled];

            if (($def['scope'] ?? null) === 'player') {
                // A limit per player: usage is shown per player on the team pages, not here.
                $entry += ['limit' => $this->limit($user, $key), 'period' => $def['period'], 'per_player' => true];
            } elseif ($def['type'] === 'quota') {
                $limit = $this->limit($user, $key);
                $entry += [
                    'limit' => $limit, // null = unlimited (the hidden safety cap is not shown)
                    'used' => $enabled ? $this->used($user, $key) : 0,
                    'remaining' => $enabled ? ($limit === null ? null : $this->remaining($user, $key)) : 0,
                    'period' => $def['period'],
                    'resets_at' => $def['period'] === 'total' ? null : $this->periodEnd($key)->toIso8601String(),
                ];
            }

            $out[$key] = $entry;
        }

        return $out;
    }

    /**
     * Give a user a plan for a number of days. If they already have a current subscription to it,
     * the new period starts when the current one ends, so no paid days are lost.
     */
    public function grant(User $user, Plan $plan, int $days, ?User $by = null, ?string $notes = null, string $source = Subscription::SOURCE_ADMIN, ?int $paymentRequestId = null): Subscription
    {
        $subscription = DB::transaction(function () use ($user, $plan, &$days, $by, &$notes, $source, $paymentRequestId) {
            // Switching plans (e.g. Pro to a coach tier): the new plan starts now, and the unused value of the
            // other plan is turned into extra days of the new one.
            $credit = $this->endOtherPlans($user, $plan);
            if ($credit > 0) {
                $days += $credit;
                $notes = trim(($notes ?? '')." (+{$credit} days carried over from the previous plan)");
            }

            // Includes periods that start later because of an earlier extension.
            $latestEnd = $user->subscriptions()
                ->where('plan_id', $plan->id)
                ->where('status', Subscription::STATUS_ACTIVE)
                ->where('ends_at', '>', now())
                ->lockForUpdate()
                ->max('ends_at');
            $start = $latestEnd ? CarbonImmutable::parse($latestEnd) : CarbonImmutable::now();

            return $user->subscriptions()->create([
                'plan_id' => $plan->id,
                'status' => Subscription::STATUS_ACTIVE,
                'starts_at' => $start->isFuture() ? $start : now(),
                'ends_at' => $start->addDays($days),
                'source' => $source,
                'granted_by' => $by?->id,
                'payment_request_id' => $paymentRequestId,
                'notes' => $notes,
            ]);
        });

        $this->forget($user);

        return $subscription;
    }

    /**
     * Ends the user's current and upcoming subscriptions to plans other than $plan, and returns how many days of
     * $plan their unused time is worth (by each plan's shortest price per day).
     */
    private function endOtherPlans(User $user, Plan $plan): int
    {
        $others = $user->subscriptions()
            ->with('plan')
            ->where('plan_id', '!=', $plan->id)
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where('ends_at', '>', now())
            ->lockForUpdate()
            ->get();
        if ($others->isEmpty()) {
            return 0;
        }

        $daily = fn (Plan $p) => ($price = $p->defaultPrice()) ? (float) $price->price_egp / max(1, $price->duration_days) : 0.0;
        $newDaily = $daily($plan);
        $value = 0.0;
        foreach ($others as $sub) {
            $from = $sub->starts_at->isFuture() ? $sub->starts_at : now();
            $value += $from->diffInSeconds($sub->ends_at) / 86400 * $daily($sub->plan);
            $sub->update(['status' => Subscription::STATUS_CANCELLED, 'ends_at' => now(), 'notes' => trim(($sub->notes ?? '').' (switched to '.$plan->key.')')]);
        }

        return $newDaily > 0 ? (int) round($value / $newDaily) : 0;
    }

    /** End every current and upcoming subscription of the user now. */
    public function revoke(User $user, ?string $notes = null): int
    {
        $count = $user->subscriptions()
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where('ends_at', '>', now())
            ->update([
                'status' => Subscription::STATUS_CANCELLED,
                'ends_at' => now(),
                'notes' => $notes,
            ]);

        $this->forget($user);

        return $count;
    }

    /** When the user's paid access ends, counting periods that start later because of an extension. */
    public function activeUntil(User $user): ?CarbonImmutable
    {
        $end = $user->subscriptions()->where('status', Subscription::STATUS_ACTIVE)->where('ends_at', '>', now())->max('ends_at');

        return $end ? CarbonImmutable::parse($end) : null;
    }

    public function forget(User $user): void
    {
        unset($this->plans[$user->id], $this->subscriptions[$user->id]);
    }

    public function periodStart(string $feature): CarbonImmutable
    {
        if (($this->definition($feature)['period'] ?? 'month') === 'total') {
            return CarbonImmutable::createFromTimestamp(0);
        }

        return ($this->definition($feature)['period'] ?? 'month') === 'day'
            ? CarbonImmutable::now()->startOfDay()
            : CarbonImmutable::now()->startOfMonth();
    }

    public function periodEnd(string $feature): CarbonImmutable
    {
        return ($this->definition($feature)['period'] ?? 'month') === 'day'
            ? CarbonImmutable::now()->addDay()->startOfDay()
            : CarbonImmutable::now()->addMonthNoOverflow()->startOfMonth();
    }

    public function definition(string $feature): array
    {
        return config("features.{$feature}") ?? throw new InvalidArgumentException("Unknown feature [{$feature}]");
    }

    private function freePlan(): Plan
    {
        return $this->free ??= Plan::with('features')->where('key', Plan::FREE)->firstOrFail();
    }
}
