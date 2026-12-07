<?php

namespace App\Services\Billing;

use App\Exceptions\FeatureLockedException;
use App\Exceptions\QuotaExceededException;
use App\Models\AiUsage;
use App\Models\MealPlan;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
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
            'coach_chat', 'meal_swap' => AiUsage::where('user_id', $user->id)
                ->where('feature', $feature)
                ->where('success', true)
                ->where('created_at', '>=', $since)
                ->count(),
            default => 0,
        };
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

            if ($def['type'] === 'quota') {
                $limit = $this->limit($user, $key);
                $entry += [
                    'limit' => $limit, // null = unlimited (the hidden safety cap is not shown)
                    'used' => $enabled ? $this->used($user, $key) : 0,
                    'remaining' => $enabled ? ($limit === null ? null : $this->remaining($user, $key)) : 0,
                    'period' => $def['period'],
                    'resets_at' => $this->periodEnd($key)->toIso8601String(),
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
        $subscription = DB::transaction(function () use ($user, $plan, $days, $by, $notes, $source, $paymentRequestId) {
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
