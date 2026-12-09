<?php

namespace App\Services\Workout;

use App\Models\Exercise;
use App\Models\WorkoutPlan;
use App\Services\Team\Athlete;
use Illuminate\Support\Collection;
use Prism\Prism\Schema\ArraySchema;
use Prism\Prism\Schema\NumberSchema;
use Prism\Prism\Schema\ObjectSchema;
use Prism\Prism\Schema\StringSchema;

/** Builds the workout request. The system part (rules and catalog) is the same for everyone so it can be cached. */
class WorkoutPrompt
{
    /** @param  Collection<int, Exercise>  $exercises */
    public function system(Collection $exercises): string
    {
        $catalog = $exercises->map(fn (Exercise $e) => implode('|', [
            $e->id, $e->name_en, $e->muscle, $e->equipment, $e->level, $e->timed ? 'timed' : 'reps', $e->high_impact ? 'high_impact' : '',
        ]))->implode("\n");

        return <<<PROMPT
        You are SolidFit's strength coach. You write safe, effective weekly workout plans for people in Egypt, using a fixed exercise catalog.

        Rules:
        - Use ONLY exercises from the catalog below, by numeric id. Never invent exercises.
        - Use only the exercise ids listed as allowed for this member (they match their equipment and health).
        - Exactly the requested number of training days. Each day has 4 to 7 exercises, no exercise twice on the same day.
        - Over the week, train chest, back, legs and core at least once each; spread muscle groups so the same group isn't hammered on consecutive days.
        - Start each day with bigger multi-joint moves (squats, presses, rows), finish with smaller ones and core.
        - Reps exercises: 2–5 sets, reps_min/reps_max between 5 and 20 (e.g. 8–12), seconds 0.
        - Timed exercises: 2–4 sets, seconds between 20 and 60 (cardio up to 1200), reps_min and reps_max 0.
        - Rest 30–180 seconds (longer for heavy compound lifts).
        - Match the goal: fat loss → moderate weights, shorter rest, some cardio; muscle gain → more sets, 6–12 reps, longer rest; maintain → balanced.
        - Day names: short, in English (name_en) and Egyptian Arabic (name_ar), e.g. "Upper body" / "الجزء العلوي". A one-sentence tip per day in both languages. No medical claims.
        - Return only JSON matching the schema.

        Catalog: id|name|muscle|equipment|level|reps or timed|impact
        {$catalog}
        PROMPT;
    }

    /**
     * @param  list<int>  $allowed  exercise ids this member may use
     * @param  list<string>  $healthFlags
     * @param  list<string>  $feedback  problems with the previous attempt
     */
    public function user(WorkoutPlan $plan, ?string $sex, ?int $age, string $activity, array $allowed, array $healthFlags, array $feedback = [], ?Athlete $athlete = null): string
    {
        $lines = [];
        if ($athlete) {
            $lines[] = $athlete->promptBlock()."\nThis plan comes ON TOP of team practice: strength, power, injury prevention and mobility for this sport, not extra conditioning. Keep sessions short (30–45 min).";
        }
        $lines = [...$lines,
            "Write a weekly plan with exactly {$plan->days_per_week} training days (day_index 0 to ".($plan->days_per_week - 1).').',
            "Goal: {$plan->goal}. Trains at: {$plan->location}. Activity level: {$activity}.".($sex ? " Sex: {$sex}." : '').($age ? " Age: {$age}." : ''),
            'Allowed exercise ids: '.implode(', ', $allowed),
        ];
        if ($healthFlags) {
            $lines[] = 'Health conditions reported: '.implode(', ', $healthFlags).'. Keep intensity moderate, avoid maximal efforts and breath-holding, and suggest checking with a doctor in the tips.';
        }
        if (in_array($activity, ['sedentary', 'light'], true)) {
            $lines[] = 'This member is new to training: prefer beginner exercises and fewer sets.';
        }
        if ($feedback) {
            $lines[] = "Your previous plan was rejected. Fix these problems:\n- ".implode("\n- ", $feedback);
        }

        return implode("\n\n", $lines);
    }

    public function schema(): ObjectSchema
    {
        $exercise = new ObjectSchema('exercise', 'One exercise of the day', [
            new NumberSchema('exercise_id', 'Catalog id'),
            new NumberSchema('sets', 'Number of sets'),
            new NumberSchema('reps_min', 'Lowest reps per set (0 for timed exercises)'),
            new NumberSchema('reps_max', 'Highest reps per set (0 for timed exercises)'),
            new NumberSchema('seconds', 'Seconds per set for timed exercises (0 otherwise)'),
            new NumberSchema('rest_seconds', 'Rest between sets in seconds'),
        ], ['exercise_id', 'sets', 'reps_min', 'reps_max', 'seconds', 'rest_seconds']);

        $day = new ObjectSchema('day', 'One training day', [
            new NumberSchema('day_index', 'Starts at 0'),
            new StringSchema('name_en', 'Short day name, English'),
            new StringSchema('name_ar', 'Short day name, Arabic'),
            new StringSchema('tip_en', 'One-sentence tip, English'),
            new StringSchema('tip_ar', 'One-sentence tip, Arabic'),
            new ArraySchema('exercises', 'Exercises in order', $exercise),
        ], ['day_index', 'name_en', 'name_ar', 'tip_en', 'tip_ar', 'exercises']);

        return new ObjectSchema('workout_plan', 'A weekly workout plan', [
            new ArraySchema('days', 'Training days', $day),
        ], ['days']);
    }
}
