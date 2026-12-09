<?php

namespace App\Services\Workout;

use App\Models\Exercise;
use App\Models\Profile;
use App\Models\User;
use App\Models\WorkoutPlan;
use App\Services\Ai\AiException;
use App\Services\Ai\AiService;
use App\Services\MealPlan\PlanValidationException;
use App\Services\Team\Athlete;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Builds a weekly workout: prompt the AI, check every exercise against the catalog, the member's equipment and
 * health, clamp sets and reps to safe ranges, retry with the problems when a rule is broken, then save.
 */
class WorkoutGenerator
{
    public const MAX_ATTEMPTS = 3;

    public const REQUIRED_MUSCLES = ['chest', 'back', 'legs', 'core'];

    public function __construct(private AiService $ai, private WorkoutPrompt $prompt) {}

    /** Days per week the plan should have, from the profile (at least 2, at most 6). */
    public static function daysFor(?Profile $profile): int
    {
        return max(2, min(6, (int) ($profile?->training_days_per_week ?: 3)));
    }

    /** @return Collection<int, Exercise> keyed by id: what this member may do */
    public function allowedFor(User $user, string $location): Collection
    {
        $flags = $user->healthScreening?->activeFlags() ?? [];
        $lowImpact = array_intersect($flags, Exercise::LOW_IMPACT_FLAGS) !== [];

        return Exercise::active()->orderBy('id')->get()
            ->filter(fn (Exercise $e) => $e->allowedAt($location) && ! ($lowImpact && $e->high_impact))
            ->keyBy('id');
    }

    public function generate(WorkoutPlan $plan): WorkoutPlan
    {
        $user = $plan->user()->with(['profile', 'healthScreening'])->firstOrFail();
        $allowed = $this->allowedFor($user, $plan->location);
        $flags = $user->healthScreening?->activeFlags() ?? [];

        $plan->update([
            'status' => WorkoutPlan::STATUS_GENERATING,
            'started_at' => now(),
            'provider' => $this->ai->provider(),
            'model' => $this->ai->model(),
            'inputs' => ['allowed' => $allowed->keys()->all(), 'health' => $flags],
        ]);

        $system = $this->prompt->system(Exercise::active()->orderBy('id')->get());
        $feedback = [];

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $plan->update(['attempts' => $attempt]);
            try {
                $raw = $this->ai->structured('personal_workouts', $user, $system,
                    $this->prompt->user($plan, $user->profile?->sex, $user->profile?->age(), $user->profile?->activity_level ?? 'moderate', $allowed->keys()->all(), $flags, $feedback, Athlete::for($user)),
                    $this->prompt->schema());

                return $this->save($plan, $this->assemble($raw, $allowed, $plan->days_per_week));
            } catch (PlanValidationException $e) {
                $feedback = array_slice($e->problems, 0, 10);
            } catch (AiException) {
                return $this->fail($plan, 'ai_unavailable');
            }
        }

        return $this->fail($plan, 'invalid_output');
    }

    /**
     * @param  Collection<int, Exercise>  $allowed
     * @return list<array{day_index: int, name_en: string, name_ar: string, tip_en: string, tip_ar: string, exercises: list<array>}>
     *
     * @throws PlanValidationException
     */
    public function assemble(array $raw, Collection $allowed, int $daysPerWeek): array
    {
        $problems = [];
        $rawDays = array_values(is_array($raw['days'] ?? null) ? $raw['days'] : []);
        if (count($rawDays) !== $daysPerWeek) {
            $problems[] = "The plan must have exactly {$daysPerWeek} days, it had ".count($rawDays).'.';
        }

        $days = [];
        $muscles = [];
        foreach (array_slice($rawDays, 0, $daysPerWeek) as $d => $rawDay) {
            $exercises = [];
            $seen = [];
            foreach ($rawDay['exercises'] ?? [] as $rawEx) {
                $id = (int) ($rawEx['exercise_id'] ?? 0);
                $ex = $allowed->get($id);
                if (! $ex) {
                    $problems[] = "Exercise id {$id} is not in the allowed list for this member.";

                    continue;
                }
                if (isset($seen[$id])) {
                    $problems[] = "Day {$d} repeats exercise {$id} ({$ex->name_en}).";

                    continue;
                }
                $seen[$id] = true;
                $muscles[$ex->muscle] = true;
                $exercises[] = $this->clamp($ex, $rawEx) + ['exercise' => $ex];
            }

            if (count($exercises) < 4 || count($exercises) > 8) {
                $problems[] = "Day {$d} must have 4 to 7 exercises, it had ".count($exercises).'.';
            }
            $days[] = [
                'day_index' => $d,
                'name_en' => mb_substr(trim((string) ($rawDay['name_en'] ?? '')) ?: 'Day '.($d + 1), 0, 120),
                'name_ar' => mb_substr(trim((string) ($rawDay['name_ar'] ?? '')) ?: 'اليوم '.($d + 1), 0, 120),
                'tip_en' => mb_substr(trim((string) ($rawDay['tip_en'] ?? '')), 0, 400),
                'tip_ar' => mb_substr(trim((string) ($rawDay['tip_ar'] ?? '')), 0, 400),
                'exercises' => $exercises,
            ];
        }

        $missing = array_diff(self::REQUIRED_MUSCLES, array_keys($muscles));
        // Only ask for the missing groups when they can actually be trained with the allowed exercises.
        $missing = array_filter($missing, fn ($m) => $allowed->contains('muscle', $m));
        if ($missing && $rawDays) {
            $problems[] = 'Over the week, also train: '.implode(', ', $missing).'.';
        }

        if ($problems) {
            throw new PlanValidationException(array_values(array_unique($problems)));
        }

        return $days;
    }

    /** Keeps sets, reps, time and rest in safe ranges instead of rejecting small slips. */
    private function clamp(Exercise $ex, array $raw): array
    {
        $int = fn (string $k) => (int) round((float) ($raw[$k] ?? 0));
        $sets = max(1, min(6, $int('sets') ?: 3));
        $rest = max(20, min(240, $int('rest_seconds') ?: 60));

        if ($ex->timed) {
            $maxSeconds = $ex->muscle === 'cardio' ? 1800 : 120;

            return ['sets' => $sets, 'reps_min' => null, 'reps_max' => null, 'seconds' => max(15, min($maxSeconds, $int('seconds') ?: 30)), 'rest_seconds' => $rest];
        }

        $min = max(3, min(30, $int('reps_min') ?: 8));
        $max = max($min, min(30, $int('reps_max') ?: $min));

        return ['sets' => $sets, 'reps_min' => $min, 'reps_max' => $max, 'seconds' => null, 'rest_seconds' => $rest];
    }

    public function save(WorkoutPlan $plan, array $days): WorkoutPlan
    {
        try {
            DB::transaction(function () use ($plan, $days) {
                foreach ($days as $day) {
                    $model = $plan->workoutDays()->create(collect($day)->only(['day_index', 'name_en', 'name_ar', 'tip_en', 'tip_ar'])->all());
                    foreach ($day['exercises'] as $position => $ex) {
                        $model->exercises()->create([
                            'exercise_id' => $ex['exercise']->id,
                            'position' => $position,
                            ...collect($ex)->only(['sets', 'reps_min', 'reps_max', 'seconds', 'rest_seconds'])->all(),
                        ]);
                    }
                }
                $plan->update(['status' => WorkoutPlan::STATUS_READY, 'error' => null, 'completed_at' => now()]);
            });
        } catch (Throwable $e) {
            report($e);

            return $this->fail($plan, 'save_failed');
        }

        return $plan;
    }

    public function fail(WorkoutPlan $plan, string $reason): WorkoutPlan
    {
        $plan->update(['status' => WorkoutPlan::STATUS_FAILED, 'error' => $reason, 'completed_at' => now()]);

        return $plan;
    }
}
